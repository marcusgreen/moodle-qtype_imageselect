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

namespace qtype_imageselect\local\imageeditor;

/**
 * An image upload form element with crop, rotate, flip, undo and redo.
 *
 * Self-contained so it can be used in other forms, and later moved into its
 * own plugin. Everything that belongs to it:
 *
 * - classes/local/imageeditor/ (this namespace): the form element, the
 *   renderable, the web services and ai/ (the AI systems for generating images).
 * - templates/imageeditor/editor.mustache
 * - amd/src/imageeditor/ (editor.js, cropper.js, cropper.css)
 * - strings starting with "imageeditor_" in lang/
 * - the "Image editor" section of styles.css
 * - the functions in db/services.php named by WS_FUNCTION and WS_GENERATE
 * - the capability CAP_GENERATE in db/access.php, the settings SETTING_AI and
 *   SETTING_BACKEND, and the local_ai_manager hook in db/hooks.php
 * - the cropper.js entry in thirdpartylibs.xml
 * - tests: tests/behat/image_editor.feature and the image slot steps in
 *   tests/behat/behat_qtype_imageselect.php
 *
 * To move it, copy those, then change COMPONENT here and the COMPONENT
 * constant in amd/src/imageeditor/editor.js, the namespace, and the
 * component name in the template and string keys.
 *
 * Images are only ever written to the current user's draft area, like the
 * core file picker. The form that uses the element saves the draft area
 * into its own file area with file_save_draft_area_files().
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class imageeditor {
    /** The component that holds the editor's templates, strings and JavaScript. */
    const COMPONENT = 'qtype_imageselect';

    /** The QuickForm element type name. */
    const ELEMENT_TYPE = 'imageeditor';

    /** The web service the JavaScript calls to save an edited image. */
    const WS_FUNCTION = self::COMPONENT . '_imageeditor_update_image';

    /** Longest side, in pixels, that saved images are scaled down to. */
    const MAX_SIZE = 563;

    /** The web service that generates an image with AI into an editor. */
    const WS_GENERATE = self::COMPONENT . '_imageeditor_generate_image';

    /** The admin setting (in COMPONENT) that turns AI image generation on. */
    const SETTING_AI = 'aigenerateimage';

    /** The capability needed to generate images with AI. */
    const CAP_GENERATE = 'qtype/imageselect:generateimage';

    /**
     * Register the form element, so forms can add it by ELEMENT_TYPE.
     */
    public static function register_form_element(): void {
        \MoodleQuickForm::registerElementType(self::ELEMENT_TYPE, __DIR__ . '/form_element.php', form_element::class);
    }

    /** The admin setting (in COMPONENT) that picks the AI system, see ai\backend::BACKENDS. */
    const SETTING_BACKEND = 'aibackend';

    /** Reason codes from get_ai_status(), each with an imageeditor_aistatus_* string. */
    const AI_SETTING_OFF = 'settingoff';
    /** The user lacks CAP_GENERATE. */
    const AI_NO_CAPABILITY = 'nocapability';
    /** Core AI: no enabled provider has image generation turned on and configured. */
    const AI_NO_PROVIDER = 'noprovider';
    /** Core AI: providers have image generation turned on, but none has a model set. */
    const AI_NO_MODEL = 'nomodel';
    /** Core AI: AI tools are turned off for the course. */
    const AI_COURSE_OFF = 'courseoff';
    /** The chosen AI system is not installed. */
    const AI_BACKEND_MISSING = 'backendmissing';
    /** The chosen AI system says image generation is not available; see the status message. */
    const AI_BACKEND_UNAVAILABLE = 'backendunavailable';

    /**
     * Whether the current user can generate images with AI in this context.
     *
     * @param \context $context the context the images are for.
     * @return bool
     */
    public static function can_generate_images(\context $context): bool {
        return self::get_ai_status($context)->available;
    }

    /**
     * Whether AI image generation is available here, and if not, why not.
     *
     * Checks this plugin's setting and the capability, then asks the AI
     * system chosen in SETTING_BACKEND (see ai\backend). Only settings are
     * checked; nothing is sent to the AI system.
     *
     * @param \context $context the context the images are for.
     * @return \stdClass with available (bool), reason (one of the AI_* codes, or null),
     *     message (why it is not available, for admins, or null) and disabled
     *     (why Generate is disabled, such as a limit reached, or null).
     */
    public static function get_ai_status(\context $context): \stdClass {
        if (!get_config(self::COMPONENT, self::SETTING_AI)) {
            return (object) ['available' => false, 'reason' => self::AI_SETTING_OFF, 'message' => null, 'disabled' => null];
        }
        if (!has_capability(self::CAP_GENERATE, $context)) {
            return (object) ['available' => false, 'reason' => self::AI_NO_CAPABILITY, 'message' => null, 'disabled' => null];
        }
        return ai\backend::get()->get_status($context);
    }

    /**
     * Get one of the editor's strings.
     *
     * @param string $identifier the string name without the "imageeditor_" prefix.
     * @param mixed $a value to put into the string.
     * @return string
     */
    public static function get_string(string $identifier, $a = null): string {
        return get_string('imageeditor_' . $identifier, self::COMPONENT, $a);
    }
}
