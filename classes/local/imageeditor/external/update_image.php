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

namespace qtype_imageselect\local\imageeditor\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use qtype_imageselect\local\imageeditor\imageeditor;

/**
 * Save or clear the image in one of the current user's draft areas, for the
 * image editor. The form that holds the editor saves the draft area later.
 *
 * @package    qtype_imageselect
 * @copyright  2021 Bas Brands, 2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_image extends external_api {
    /**
     * Parameters for execute().
     *
     * component, filearea and contextid are sent by the editor but not used:
     * images only go into the user's draft area.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'params' => new external_single_structure([
                'imagedata' => new external_value(PARAM_TEXT, 'Image data, base64 encoded', VALUE_REQUIRED),
                'imagefilename' => new external_value(PARAM_FILE, 'Image filename', VALUE_REQUIRED),
                'draftitemid' => new external_value(PARAM_INT, 'Draft item id of the editor', VALUE_REQUIRED),
                'delete' => new external_value(PARAM_INT, 'Clear the image instead', VALUE_OPTIONAL),
                'cropped' => new external_value(PARAM_INT, 'Not used', VALUE_OPTIONAL),
                'component' => new external_value(PARAM_COMPONENT, 'Not used', VALUE_OPTIONAL),
                'filearea' => new external_value(PARAM_AREA, 'Not used', VALUE_OPTIONAL),
                'contextid' => new external_value(PARAM_INT, 'Not used', VALUE_OPTIONAL),
            ], 'Params wrapper', VALUE_REQUIRED),
        ]);
    }

    /**
     * Save the image into the draft area, scaled down to imageeditor::MAX_SIZE,
     * or clear the draft area.
     *
     * @param array $params see execute_parameters().
     * @return array see execute_returns().
     */
    public static function execute(array $params): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), ['params' => $params])['params'];
        $usercontext = \context_user::instance($USER->id);
        self::validate_context($usercontext);

        $draftitemid = $params['draftitemid'];
        if ($draftitemid <= 0) {
            throw new \invalid_parameter_exception('A draft item id is required.');
        }

        $fs = get_file_storage();
        $fs->delete_area_files($usercontext->id, 'user', 'draft', $draftitemid);
        if (!empty($params['delete'])) {
            return ['success' => true, 'fileurl' => '', 'warning' => ''];
        }

        $record = [
            'contextid' => $usercontext->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => $params['imagefilename'],
        ];
        $binary = base64_decode($params['imagedata']);
        $file = $fs->create_file_from_string($record, $binary);

        $resized = $file->resize_image(imageeditor::MAX_SIZE, imageeditor::MAX_SIZE);
        if ($resized !== false) {
            // The resize_image() function always returns PNG data. Name the file to match,
            // otherwise a .jpg holding PNG data fails is_valid_image() and the
            // image vanishes from the form.
            $fs->delete_area_files($usercontext->id, 'user', 'draft', $draftitemid);
            $record['filename'] = pathinfo($params['imagefilename'], PATHINFO_FILENAME) . '.png';
            $file = $fs->create_file_from_string($record, $resized);
        }

        $url = \moodle_url::make_draftfile_url($draftitemid, '/', $file->get_filename());
        return ['success' => true, 'fileurl' => $url->out(false), 'warning' => ''];
    }

    /**
     * Return value of execute().
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the image was saved or cleared'),
            'warning' => new external_value(PARAM_TEXT, 'Warning', VALUE_OPTIONAL),
            'fileurl' => new external_value(PARAM_URL, 'URL of the saved image, or empty'),
        ]);
    }
}
