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
 * Data to control defaults when creating and running a question
 *
 * @package    qtype_imageselect
 * @copyright  2021 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

require_once($CFG->libdir . '/formslib.php');

if ($ADMIN->fulltree) {
    $penalties = [1.0000000, 0.5000000, 0.3333333, 0.2500000, 0.2000000, 0.1000000, 0.0000000];
    $penaltyoptions = [];
    foreach ($penalties as $penalty) {
        $penaltyoptions["{$penalty}"] = (100 * $penalty) . '%';
    }
    $settings->add(new admin_setting_configselect(
        'qtype_imageselect/imagepenalty',
        new lang_string('penalty', 'qtype_imageselect'),
        new lang_string('imagepenalty_setting', 'qtype_imageselect'),
        1,
        $penaltyoptions
    ));

    $settings->add(new admin_setting_configcheckbox(
        'qtype_imageselect/showselectedtext',
        new lang_string('showselectedtext', 'qtype_imageselect'),
        new lang_string('showselectedtext_desc', 'qtype_imageselect'),
        0
    ));

    // Image generation with AI is set up in local_imageeditor, which holds the image editor.
    $editorsettings = html_writer::link(
        new moodle_url('/admin/settings.php', ['section' => 'local_imageeditor']),
        get_string('pluginname', 'local_imageeditor')
    );
    $settings->add(new admin_setting_heading(
        'qtype_imageselect/aiheading',
        new lang_string('aiheading', 'qtype_imageselect'),
        new lang_string('aiheading_desc', 'qtype_imageselect', $editorsettings)
    ));

    // Confetti for a correct answer, with the presets from local_confetti.
    $settings->add(new admin_setting_heading(
        'qtype_imageselect/confettiheading',
        new lang_string('confettiheading', 'qtype_imageselect'),
        new lang_string('confettiheading_desc', 'qtype_imageselect')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'qtype_imageselect/confetti',
        new lang_string('confetti', 'qtype_imageselect'),
        new lang_string('confetti_desc', 'qtype_imageselect'),
        1
    ));

    $presets = [];
    foreach (['realistic', 'fireworks', 'snow', 'school', 'emoji', 'text'] as $preset) {
        $presets[$preset] = new lang_string('confettipreset' . $preset, 'qtype_imageselect');
    }
    $settings->add(new admin_setting_configselect(
        'qtype_imageselect/confettipreset',
        new lang_string('confettipreset', 'qtype_imageselect'),
        new lang_string('confettipreset_desc', 'qtype_imageselect'),
        'realistic',
        $presets
    ));
    $settings->hide_if('qtype_imageselect/confettipreset', 'qtype_imageselect/confetti');

    $settings->add(new admin_setting_configtext(
        'qtype_imageselect/confettitext',
        new lang_string('confettitext', 'qtype_imageselect'),
        new lang_string('confettitext_desc', 'qtype_imageselect'),
        '',
        PARAM_TEXT,
        10
    ));
    $settings->hide_if('qtype_imageselect/confettitext', 'qtype_imageselect/confettipreset', 'neq', 'text');
    $settings->hide_if('qtype_imageselect/confettitext', 'qtype_imageselect/confetti');

    $previewbutton = html_writer::tag('button', get_string('confettipreview', 'qtype_imageselect'), [
        'type' => 'button',
        'id' => 'qtype_imageselect_confetti_preview',
        'class' => 'btn btn-secondary',
    ]);
    $settings->add(new admin_setting_description(
        'qtype_imageselect/confettipreview',
        new lang_string('confettipreview', 'qtype_imageselect'),
        get_string('confettipreview_desc', 'qtype_imageselect') . html_writer::div($previewbutton, 'mt-2')
    ));
    $settings->hide_if('qtype_imageselect/confettipreview', 'qtype_imageselect/confetti');
    $PAGE->requires->js_call_amd('qtype_imageselect/confetti_preview', 'init');
}
