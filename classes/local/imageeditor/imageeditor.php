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
 *   renderable and the web service.
 * - templates/imageeditor/editor.mustache
 * - amd/src/imageeditor/ (editor.js, cropper.js, cropper.css)
 * - strings starting with "imageeditor_" in lang/
 * - the "Image editor" section of styles.css
 * - the function in db/services.php named by WS_FUNCTION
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

    /**
     * Register the form element, so forms can add it by ELEMENT_TYPE.
     */
    public static function register_form_element(): void {
        \MoodleQuickForm::registerElementType(self::ELEMENT_TYPE, __DIR__ . '/form_element.php', form_element::class);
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
