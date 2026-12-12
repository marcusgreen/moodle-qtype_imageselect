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

/**
 * Mobile output class for qtype_imageselect
 *
 * @package    qtype_imageselect
 * @copyright  2018 YOUR NAME
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_imageselect\output;

/**
 * Mobile app support for the imageselect question type.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * The template and JavaScript that render an imageselect question in the
     * Moodle app (CoreQuestionDelegate).
     *
     * The app passes in the question HTML from the web renderer;
     * mobile/mobile.js takes the question text, audio and image tiles out of
     * it, and mobile/addon-qtype-imageselect.html lays them out.
     *
     * @param array $args from the app, including appversioncode.
     * @return array
     */
    public static function mobile_get_imageselect($args) {
        global $CFG;
        $folder = $CFG->dirroot . '/question/type/imageselect/mobile';
        return [
            'templates' => [
                [
                    'id' => 'main',
                    'html' => file_get_contents($folder . '/addon-qtype-imageselect.html'),
                ],
            ],
            'javascript' => file_get_contents($folder . '/mobile.js'),
        ];
    }
}
