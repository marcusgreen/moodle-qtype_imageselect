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
 * Restores imageselect questions.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_imageselect_plugin extends restore_qtype_plugin {
    /**
     * Returns the paths to be handled by the plugin at question level.
     *
     * @return restore_path_element[]
     */
    protected function define_question_plugin_structure() {
        return [
            new restore_path_element('imageselect', $this->get_pathfor('/imageselect')),
            new restore_path_element('imageselect_image', $this->get_pathfor('/images/image')),
        ];
    }

    /**
     * Process the qtype/imageselect element, the question options.
     *
     * @param array $data the options from the backup.
     */
    public function process_imageselect($data) {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;

        // Only add options when the restore creates the question.
        $oldquestionid = $this->get_old_parentid('question');
        if ($this->get_mappingid('question_created', $oldquestionid)) {
            $data->questionid = $this->get_new_parentid('question');
            $newitemid = $DB->insert_record('question_imageselect', $data);
            $this->set_mapping('question_imageselect', $oldid, $newitemid);
        }
    }

    /**
     * Process the qtype/images/image element, one selectable image.
     *
     * @param array $data the image from the backup.
     */
    public function process_imageselect_image($data) {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;

        $oldquestionid = $this->get_old_parentid('question');
        if ($this->get_mappingid('question_created', $oldquestionid)) {
            $data->questionid = $this->get_new_parentid('question');
            $newitemid = $DB->insert_record('question_imageselect_images', $data);
            // The image files use the image id as item id.
            $this->set_mapping('question_imageselect_images', $oldid, $newitemid, true);
        }
    }

    /**
     * Return the contents of this qtype to be processed by the links decoder.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [
            new restore_decode_content(
                'question_imageselect',
                ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'],
                'question_imageselect'
            ),
            new restore_decode_content('question_imageselect_images', ['label', 'feedback'], 'question_imageselect_images'),
        ];
    }

    #[\Override]
    public static function convert_backup_to_questiondata(array $backupdata): \stdClass {
        $questiondata = parent::convert_backup_to_questiondata($backupdata);
        $questiondata->options->images = array_map(
            fn($image) => (object) $image,
            $backupdata['plugin_qtype_imageselect_question']['images']['image'] ?? [],
        );
        return $questiondata;
    }

    #[\Override]
    protected function define_excluded_identity_hash_fields(): array {
        return [
            '/options/images/id',
            '/options/images/questionid',
        ];
    }
}
