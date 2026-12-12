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
 * Image generation with local_ai_manager (https://github.com/mebis-lp/moodle-local_ai_manager),
 * using its "imggen" purpose. Its tenants, roles, quotas and user
 * confirmation apply. Availability follows assignfeedback_aif: "hidden"
 * hides the AI row, "disabled" shows it with Generate disabled and the reason.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_ai_manager extends backend {
    /** The local_ai_manager purpose for image generation. */
    const PURPOSE = 'imggen';

    #[\Override]
    public static function is_installed(): bool {
        return class_exists(\local_ai_manager\manager::class) && class_exists(\local_ai_manager\ai_manager_utils::class);
    }

    #[\Override]
    public function get_status(\context $context): \stdClass {
        global $USER;
        if (!self::is_installed()) {
            return self::status(false, imageeditor::AI_BACKEND_MISSING);
        }
        $utils = \local_ai_manager\ai_manager_utils::class;
        $config = $utils::get_ai_config($USER, $context->id, null, [self::PURPOSE]);

        $states = [$config['availability'] ?? []];
        foreach ($config['purposes'] ?? [] as $purpose) {
            if (($purpose['purpose'] ?? '') === self::PURPOSE) {
                $states[] = $purpose;
            }
        }
        if (count($states) < 2) {
            return self::status(false, imageeditor::AI_BACKEND_UNAVAILABLE, self::fallback_message());
        }
        foreach ($states as $state) {
            if (($state['available'] ?? '') === $utils::AVAILABILITY_HIDDEN) {
                $message = ($state['errormessage'] ?? '') ?: self::fallback_message();
                return self::status(false, imageeditor::AI_BACKEND_UNAVAILABLE, $message);
            }
        }
        foreach ($states as $state) {
            if (($state['available'] ?? '') !== $utils::AVAILABILITY_AVAILABLE) {
                return self::status(true, null, null, ($state['errormessage'] ?? '') ?: self::fallback_message());
            }
        }
        return self::status(true);
    }

    #[\Override]
    public function generate(\context $context, string $prompt, int $draftitemid): ?string {
        global $USER;
        // The connector writes the image straight into this draft area.
        get_file_storage()->delete_area_files(\context_user::instance($USER->id)->id, 'user', 'draft', $draftitemid);
        $manager = new \local_ai_manager\manager(self::PURPOSE);
        $response = $manager->perform_request($prompt, imageeditor::COMPONENT, $context->id, [
            'itemid' => $draftitemid,
            'filename' => 'aiimage.png',
        ]);
        if ($response->get_code() !== 200) {
            return $response->get_errormessage() ?: '';
        }
        return self::finish_draft_image($draftitemid) ? null : '';
    }

    /**
     * Tell local_ai_manager where this plugin uses image generation, for its
     * information pages. Called through the hook in db/hooks.php.
     *
     * @param \local_ai_manager\hook\purpose_usage $hook
     */
    public static function purpose_usage(\local_ai_manager\hook\purpose_usage $hook): void {
        $hook->set_component_displayname(imageeditor::COMPONENT, get_string('pluginname', imageeditor::COMPONENT));
        $hook->add_purpose_usage_description(
            self::PURPOSE,
            imageeditor::COMPONENT,
            get_string('imageeditor_aipurposeplace', imageeditor::COMPONENT)
        );
    }

    /**
     * The message when local_ai_manager gives no reason.
     *
     * @return string
     */
    protected static function fallback_message(): string {
        return get_string('imageeditor_aistatus_backendunavailable', imageeditor::COMPONENT);
    }
}
