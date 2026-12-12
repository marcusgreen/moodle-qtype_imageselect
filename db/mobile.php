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
 * imageselect question type  capability definition
 *
 * @package    qtype_imageselect
 * @copyright  20XX Author Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

$addons = [
    'qtype_imageselect' => [
        'handlers' => [
            'imageselect' => [
                'displaydata' => [
                    'title' => 'Imageselect question',
                    'icon' => '/question/type/imageselect/pix/icon.svg',
                    'class' => '',
                ],
                'delegate' => 'CoreQuestionDelegate',
                'method' => 'mobile_get_imageselect',
                // The template and JavaScript do not depend on the user, so
                // the app can fetch them in advance for offline use.
                'offlinefunctions' => [
                    'mobile_get_imageselect' => [],
                ],
                'styles' => [
                    'url' => $CFG->wwwroot . '/question/type/imageselect/mobile/styles_app.css',
                    'version' => '2.00',
                ],
            ],
        ],
        'lang' => [
            ['pluginname', 'qtype_imageselect'],
        ],
    ],
];
