<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace qtype_imageselect\local\imageeditor\ai;

use qtype_imageselect\local\imageeditor\imageeditor;

/**
 * Image generation with Moodle's AI subsystem (core_ai, Moodle 4.5 and later):
 * the site's AI providers, logging, rate limits and AI policy.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_ai extends backend {
    #[\Override]
    public static function is_installed(): bool {
        return class_exists(\core_ai\manager::class);
    }

    #[\Override]
    public function get_status(\context $context): \stdClass {
        global $USER;
        $manager = \core\di::get(\core_ai\manager::class);
        $action = \core_ai\aiactions\generate_image::class;
        $providers = self::get_image_providers();
        if (!$providers) {
            $reason = $manager->is_action_available($action) ? imageeditor::AI_NO_MODEL : imageeditor::AI_NO_PROVIDER;
            return self::status(false, $reason);
        }

        // Check the course, which has the "AI tools" switch. An activity's own
        // list of AI actions (for example a question bank's) only covers course
        // assistance, so image generation is never in it.
        $coursecontext = $context->get_course_context(false) ?: $context;
        if (!$manager->is_action_enabled_in_context($coursecontext, $action)) {
            return self::status(false, imageeditor::AI_COURSE_OFF);
        }

        // Disabled only when every usable provider has reached a limit.
        $limits = array_filter(array_map(fn($provider) => self::get_rate_limit_message($provider, $USER->id), $providers));
        return self::status(true, null, null, count($limits) === count($providers) ? reset($limits) : null);
    }

    #[\Override]
    public function get_precondition_error(\context $context): ?string {
        global $USER;
        if (!\core_ai\manager::get_user_policy_status($USER->id)) {
            return get_string('imageeditor_aipolicynotaccepted', imageeditor::COMPONENT);
        }
        return null;
    }

    #[\Override]
    public function generate(\context $context, string $prompt, int $draftitemid): ?string {
        global $USER;
        $action = new \core_ai\aiactions\generate_image(
            contextid: $context->id,
            userid: $USER->id,
            prompttext: $prompt,
            quality: 'standard',
            aspectratio: 'square',
            numimages: 1,
            style: '',
        );
        $response = \core\di::get(\core_ai\manager::class)->process_action($action);
        $generated = $response->get_success() ? ($response->get_response_data()['draftfile'] ?? null) : null;
        if (!$generated) {
            return $response->get_errormessage() ?: $response->get_error() ?: '';
        }

        // Copy it into the editor's draft area, then scale it down.
        $fs = get_file_storage();
        $usercontextid = \context_user::instance($USER->id)->id;
        $fs->delete_area_files($usercontextid, 'user', 'draft', $draftitemid);
        $fs->create_file_from_storedfile([
            'contextid' => $usercontextid,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'aiimage.png',
        ], $generated);
        return self::finish_draft_image($draftitemid) ? null : '';
    }

    /**
     * The enabled, configured providers that can generate images and have a
     * model set for it.
     *
     * @return \core_ai\provider[]
     */
    protected static function get_image_providers(): array {
        $manager = \core\di::get(\core_ai\manager::class);
        $action = \core_ai\aiactions\generate_image::class;
        $usable = [];
        foreach ($manager->get_providers_for_actions([$action], true)[$action] ?? [] as $provider) {
            $plugin = \core\component::get_component_from_classname(get_class($provider));
            if (!$manager->is_action_enabled($plugin, $action)) {
                continue;
            }
            // Providers that need a model for this action keep it in the action settings.
            $settings = $provider->actionconfig[$action]['settings'] ?? [];
            if (array_key_exists('model', $settings) && trim((string) $settings['model']) === '') {
                continue;
            }
            $usable[] = $provider;
        }
        return $usable;
    }

    /**
     * A message if a provider's user or site request limit has been reached.
     *
     * Reads core_ai's rate limit counters without adding to them, unlike
     * provider::is_request_allowed(), which counts the check as a request.
     *
     * @param \core_ai\provider $provider
     * @param int $userid
     * @return string|null the message, or null if requests are allowed.
     */
    protected static function get_rate_limit_message(\core_ai\provider $provider, int $userid): ?string {
        $config = $provider->config;
        $component = \core\component::get_component_from_classname(get_class($provider));
        $cache = \cache::make('core', 'ai_ratelimit');
        $now = \core\di::get(\core\clock::class)->time();
        $reached = function (string $key, int $limit) use ($cache, $now): bool {
            $data = $cache->get($key);
            return $data && $now - $data['start_time'] <= \core_ai\rate_limiter::TIME_WINDOW && $data['count'] >= $limit;
        };
        if (!empty($config['enableuserratelimit']) && $reached("user_{$component}_{$userid}", (int) $config['userratelimit'])) {
            return get_string('error:429:internaluser', 'core_ai');
        }
        if (!empty($config['enableglobalratelimit']) && $reached("global_{$component}", (int) $config['globalratelimit'])) {
            return get_string('error:429:internalsitewide', 'core_ai');
        }
        return null;
    }
}
