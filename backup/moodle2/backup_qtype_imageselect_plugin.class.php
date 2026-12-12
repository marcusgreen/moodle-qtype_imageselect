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
 * Provides the information to back up imageselect questions.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_qtype_imageselect_plugin extends backup_qtype_plugin {
    /**
     * Returns the qtype information to attach to the question element.
     *
     * @return backup_plugin_element
     */
    protected function define_question_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../qtype', 'imageselect');

        $pluginwrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($pluginwrapper);

        // The fields are in table order, so the restore identity hash
        // matches the data from get_question_options().
        $options = new backup_nested_element('imageselect', ['id'], [
            'imagepenalty',
            'correctfeedback', 'correctfeedbackformat',
            'partiallycorrectfeedback', 'partiallycorrectfeedbackformat',
            'incorrectfeedback', 'incorrectfeedbackformat',
            'shuffleimages',
        ]);
        $pluginwrapper->add_child($options);

        $images = new backup_nested_element('images');
        $image = new backup_nested_element('image', ['id'], [
            'no', 'label', 'labelformat', 'fraction', 'feedback', 'feedbackformat', 'penalty',
        ]);
        $pluginwrapper->add_child($images);
        $images->add_child($image);

        $options->set_source_table('question_imageselect', ['questionid' => backup::VAR_PARENTID]);
        $image->set_source_table('question_imageselect_images', ['questionid' => backup::VAR_PARENTID], 'no ASC');

        return $plugin;
    }

    /**
     * Returns the plugin's file areas, as filearea => mapping name.
     *
     * The selectable images use the image id as item id, and the question
     * audio uses the question id.
     *
     * @return array
     */
    public static function get_qtype_fileareas() {
        return [
            'selectableimage' => 'question_imageselect_images',
            'questionaudio' => 'question_created',
        ];
    }
}
