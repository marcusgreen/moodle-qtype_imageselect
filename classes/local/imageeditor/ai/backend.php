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
 * An AI system that can generate images for the image editor.
 *
 * The admin picks one in the setting imageeditor::SETTING_BACKEND, as in
 * qtype_aitext and assignfeedback_aif. All code for a back end lives in its
 * subclass, so adding one means adding a class and a choice in BACKENDS.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class backend {
    /** The back ends, by setting value. tool_aiconnect is left out: it cannot generate images. */
    const BACKENDS = [
        'core_ai_subsystem' => core_ai::class,
        'local_ai_manager' => local_ai_manager::class,
    ];

    /** The back end used when none is set. */
    const DEFAULT = 'core_ai_subsystem';

    /**
     * The back end chosen in the settings.
     *
     * @return backend
     */
    public static function get(): backend {
        $name = get_config(imageeditor::COMPONENT, imageeditor::SETTING_BACKEND) ?: self::DEFAULT;
        $class = self::BACKENDS[$name] ?? self::BACKENDS[self::DEFAULT];
        return new $class();
    }

    /**
     * The setting value for this back end.
     *
     * @return string
     */
    public function get_name(): string {
        return array_search(static::class, self::BACKENDS);
    }

    /**
     * Whether the back end is installed on this site.
     *
     * @return bool
     */
    abstract public static function is_installed(): bool;

    /**
     * Whether the current user can generate images here with this back end.
     * Only settings are checked; nothing is sent to the AI system.
     *
     * @param \context $context the context the images are for.
     * @return \stdClass with available (bool), reason (an imageeditor::AI_* code or null),
     *     message (why it is not available, for admins, or null) and disabled
     *     (why the Generate button is disabled, such as a quota reached, or null).
     */
    abstract public function get_status(\context $context): \stdClass;

    /**
     * Anything the user must do before generating, such as accepting a policy.
     *
     * @param \context $context
     * @return string|null why the user cannot generate yet, or null.
     */
    public function get_precondition_error(\context $context): ?string {
        return null;
    }

    /**
     * Generate an image and put it, as the only file, in the user's draft area.
     *
     * @param \context $context the context the image is for.
     * @param string $prompt what the image should show.
     * @param int $draftitemid the draft area to put it in.
     * @return string|null null on success, otherwise why it failed.
     */
    abstract public function generate(\context $context, string $prompt, int $draftitemid): ?string;

    /**
     * A status, with the given values.
     *
     * @param bool $available
     * @param string|null $reason
     * @param string|null $message
     * @param string|null $disabled
     * @return \stdClass
     */
    protected static function status(
        bool $available,
        ?string $reason = null,
        ?string $message = null,
        ?string $disabled = null
    ): \stdClass {
        return (object) ['available' => $available, 'reason' => $reason, 'message' => $message, 'disabled' => $disabled];
    }

    /**
     * Scale the image in a draft area down to imageeditor::MAX_SIZE, as for an
     * uploaded image, keeping it as the only file.
     *
     * @param int $draftitemid
     * @return \stored_file|null the image, or null if the draft area has none.
     */
    protected static function finish_draft_image(int $draftitemid): ?\stored_file {
        global $USER;
        $fs = get_file_storage();
        $usercontextid = \context_user::instance($USER->id)->id;
        $files = $fs->get_area_files($usercontextid, 'user', 'draft', $draftitemid, 'id DESC', false);
        $file = reset($files);
        if (!$file) {
            return null;
        }
        $resized = $file->resize_image(imageeditor::MAX_SIZE, imageeditor::MAX_SIZE);
        $content = $resized !== false ? $resized : $file->get_content();
        $fs->delete_area_files($usercontextid, 'user', 'draft', $draftitemid);
        return $fs->create_file_from_string([
            'contextid' => $usercontextid,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => $resized !== false ? 'aiimage.png' : $file->get_filename(),
        ], $content);
    }
}
