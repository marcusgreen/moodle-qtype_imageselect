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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/form/filepicker.php');

/**
 * The image editor form element: a file picker for one image, with crop,
 * rotate, flip, undo and redo. Its value is a draft item id, as for
 * filepicker. Register it with imageeditor::register_form_element().
 *
 * Based on the single image element by Bas Brands.
 *
 * @package    qtype_imageselect
 * @copyright  2021 Bas Brands <bas@moodle.com>, 2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class form_element extends \MoodleQuickForm_filepicker {
    /** @var array $_options the editor's default options (the name is set by the parent class). */
    protected $_options = [ // phpcs:ignore
        'currentimage' => '',
        'defaultimage' => '',
        'rounded' => false,
        'component' => 'user',
        'contextid' => '',
        'filearea' => 'draft',
    ];

    /**
     * Constructor
     *
     * @param string $elementname (optional) name of the image editor field
     * @param string $elementlabel (optional) image editor label
     * @param array $attributes (optional) Either a typical HTML attribute string
     *              or an associative array
     * @param array $options set of options for the image editor
     */
    public function __construct($elementname = null, $elementlabel = null, $attributes = null, $options = null) {
        global $PAGE;
        parent::__construct($elementname, $elementlabel, $attributes, $options);
        $this->_type = imageeditor::ELEMENT_TYPE;
        // Forms are built before the page header, so the cropper styles can still be added here.
        if (!$PAGE->requires->is_head_done()) {
            $PAGE->requires->css(new \moodle_url('/' . self::get_plugin_path() . '/amd/src/imageeditor/cropper.css'));
        }
    }

    /**
     * Returns HTML for filepicker form element.
     *
     * @return string
     */
    public function toHtml(): string { // phpcs:ignore
        global $OUTPUT;

        $id     = $this->_attributes['id'];
        $elname = $this->_attributes['name'];

        if ($this->_flagFrozen) {
            return $this->getFrozenHtml();
        }
        if (!$draftitemid = (int)$this->getValue()) {
            // No existing area info provided - let's use fresh new draft area.
            $draftitemid = file_get_unused_draft_itemid();
            $this->setValue($draftitemid);
        }

        $data = (object) [
            'currentimage' => $this->_options['currentimage'],
            'defaultimage' => $this->_options['defaultimage'],
            'size' => 345,
            'rounded' => $this->_options['rounded'],
            'component' => $this->_options['component'],
            'contextid' => $this->_options['contextid'],
            'filearea' => $this->_options['filearea'],
            'draftitemid' => $draftitemid,
            'formelements' => ['name' => $elname, 'id' => $id, 'value' => $draftitemid],
        ];
        return $OUTPUT->render(new editor($data));
    }

    /**
     * The path of the component that holds the editor, relative to the web root.
     *
     * @return string for example "question/type/imageselect".
     */
    protected static function get_plugin_path(): string {
        global $CFG;
        $dir = \core_component::get_component_directory(imageeditor::COMPONENT);
        return ltrim(str_replace('\\', '/', substr($dir, strlen($CFG->dirroot))), '/');
    }

    /**
     * export uploaded file
     *
     * @param array $submitvalues values submitted.
     * @param bool $assoc specifies if returned array is associative
     * @return array
     */
    public function exportValue(&$submitvalues, $assoc = false): ?array { // phpcs:ignore

        $draftitemid = $this->_findValue($submitvalues);
        if (null === $draftitemid) {
            $draftitemid = $this->getValue();
        }

        return $this->_prepareValue($draftitemid, true);
    }

    /**
     * Check that the file has the allowed type.
     *
     * @param int $value Draft item id with the uploaded files.
     * @return string|null Validation error message or null.
     */
    public function validateSubmitValue($value): ?string { // phpcs:ignore

        $draftfiles = file_get_drafarea_files($value);

        if (empty($draftfiles)) {
            // No file uploaded, nothing to check here.
            return 'no draftfiles';
        }

        return null;
    }
}
