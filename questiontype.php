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
 * Question type class for the imageselect question type.
 *
 * @copyright  THEYEAR YOURNAME (YOURCONTACTINFO)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// https://docs.moodle.org/dev/Question_types#Question_type_and_question_definition_classes

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/imageselect/question.php');

/**
 * The imageselect question type.
 *
 * @copyright  THEYEAR YOURNAME (YOURCONTACTINFO)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_imageselect extends question_type {
    // ties additional table fields to the database
    public function extra_question_fields() {
        return ['question_imageselect', 'imagepenalty', 'shuffleimages'];
    }

    public function move_files($questionid, $oldcontextid, $newcontextid) {
        global $DB;
        $fs = get_file_storage();

        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $fs->move_area_files_to_new_context($oldcontextid, $newcontextid, 'qtype_imageselect', 'questionaudio', $questionid);
        $imageids = $DB->get_fieldset_select('question_imageselect_images', 'id', 'questionid = ?', [$questionid]);
        foreach ($imageids as $imageid) {
            $fs->move_area_files_to_new_context($oldcontextid, $newcontextid, 'qtype_imageselect', 'selectableimage', $imageid);
        }

        $this->move_files_in_combined_feedback($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }
    /**
     * Called from within questiontypebase
     *
     * @param  string $hint
     * @return question_hint_with_parts
     */
    protected function make_hint($hint) {
        return question_hint_with_parts::load_from_record($hint);
    }
    public function save_question_options($formdata) {
        global $DB;
        $options = $DB->get_record('question_imageselect', ['questionid' => $formdata->id]);
        if (!$options) {
            $options = new stdClass();
            $options->questionid = $formdata->id;
            $options->single = 0;
            $options->correctfeedback = '';
            $options->partiallycorrectfeedback = '';
            $options->incorrectfeedback = '';
            $options->id = $DB->insert_record('question_imageselect', $options);
        }
        $options = $this->save_combined_feedback_helper($options, $formdata, $formdata->context, true);
        $DB->update_record('question_imageselect', $options);
        // for fields apart from combined feedback ones
        parent::save_question_options($formdata);
        $this->save_hints($formdata);
        // An array of drag no -> drag id.
        $oldimageids = $DB->get_records_menu('question_imageselect_images',
        ['questionid' => $formdata->id],
        '', 'no, id');
        foreach (array_keys($formdata->imageitem) as $imageno) {
            $image = new stdClass();
            $image->questionid = $formdata->id;
            $image->no = $imageno + 1;
            $image->fraction = $formdata->fraction[$imageno];
            $image->label = $formdata->imagelabel[$imageno];
            $image->feedback = trim($formdata->imagefeedback[$imageno] ?? '');
            $image->feedbackformat = FORMAT_MOODLE;
            // Blank means use the question's penalty. Only wrong images have one.
            $penalty = $formdata->imagepenalties[$imageno] ?? '';
            $image->penalty = ($penalty === '' || $image->fraction > 0) ? null : (float) $penalty;
                $info = file_get_draft_area_info($formdata->imageitem[$imageno]);
            if ($info['filecount'] > 0 || ('' != trim($formdata->imagelabel[$imageno]))) {
                $draftitemid = $formdata->imageitem[$imageno];
                if (isset($oldimageids[$imageno + 1])) {
                    $image->id = $oldimageids[$imageno + 1];
                    unset($oldimageids[$imageno + 1]);
                    $DB->update_record('question_imageselect_images', $image);
                } else {
                    $image->id = $DB->insert_record('question_imageselect_images', $image);
                }
                file_save_draft_area_files(
                    $draftitemid,
                    $formdata->context->id,
                    'qtype_imageselect',
                    'selectableimage',
                    $image->id,
                    ['subdirs' => 0, 'maxbytes' => 0, 'maxfiles' => 1]
                );
            }
        }
        if (!empty($oldimageids)) {
            $fs = get_file_storage();
            foreach ($oldimageids as $oldimageid) {
                $fs->delete_area_files($formdata->context->id, 'qtype_imageselect', 'selectableimage', $oldimageid);
            }
            list($sql, $params) = $DB->get_in_or_equal(array_values($oldimageids));
            $DB->delete_records_select('question_imageselect_images', "id {$sql}", $params);
        }

        if (isset($formdata->questionaudio)) {
            file_save_draft_area_files(
                $formdata->questionaudio,
                $formdata->context->id,
                'qtype_imageselect',
                'questionaudio',
                $formdata->id,
                ['subdirs' => 0, 'maxbytes' => 0, 'maxfiles' => 1]
            );
        }

    }

    /**
     * Writes to the database, runs from question editing form.
     *
     * @param stdClass              $question
     * @param stdClass              $options
     * @param context_course_object $context
     */
    public function update_imageselect($question) {
        global $DB;
        $options = $DB->get_record('question_imageselect', ['questionid' => $question->id]);
        if (!$options) {
            $options = new stdClass();
            $options->questionid = $question->id;
            $options->single = 0;
            $options->correctfeedback = '';
            $options->partiallycorrectfeedback = '';
            $options->incorrectfeedback = '';
            $options->id = $DB->insert_record('question_imageselect', $options);
        }

        $options = $this->save_combined_feedback_helper($options, $question, $question->contextid, true);
        $DB->update_record('question_imageselect', $options);
    }

    // populates fields such as combined feedback
    public function get_question_options($question) {
        global $DB;
        $question->options = $DB->get_record(
            'question_imageselect',
            ['questionid' => $question->id],
            '*',
            MUST_EXIST
        );
        $question->options->images = $DB->get_records(
            'question_imageselect_images',
            ['questionid' => $question->id],
            'no ASC',
            '*'
        );
        parent::get_question_options($question);

    }

    /**
     * called when previewing or at runtime in a quiz
     *
     * @param question_definition $question
     * @param stdClass $questiondata
     * @param boolean $forceplaintextanswers
     */
    public function initialise_question_answers(question_definition $question, $questiondata, $forceplaintextanswers = true) {
        $question->answers = [];
        if (empty($questiondata->options->images)) {
            return;
        }
    }

    /**
     * Import an imageselect question from Moodle XML.
     *
     * Returns the same data as the edit form, with the image and audio
     * files in draft areas, so save_question_options() saves it.
     *
     * @param array $data the question XML, as parsed by xmlize().
     * @param stdClass $question not used.
     * @param qformat_xml $format the importer.
     * @param mixed $extra not used.
     * @return stdClass|false the question data, or false if this is not an imageselect question.
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (!isset($data['@']['type']) || $data['@']['type'] != $this->name()) {
            return false;
        }
        $question = $format->import_headers($data);
        $question->qtype = $this->name();
        $question->imagepenalty = $format->getpath($data, ['#', 'imagepenalty', 0, '#'], 1);
        $question->shuffleimages = (int) $format->getpath($data, ['#', 'shuffleimages', 0, '#'], 0);

        $audioxml = $format->getpath($data, ['#', 'questionaudio', 0, '#', 'file'], []);
        if ($audioxml) {
            $question->questionaudio = $format->import_files_as_draft($audioxml);
        }

        $question->imageitem = [];
        $question->imagelabel = [];
        $question->fraction = [];
        foreach ($format->getpath($data, ['#', 'image'], []) as $imagexml) {
            $imageindex = $format->getpath($imagexml, ['#', 'no', 0, '#'], 0) - 1;
            $filexml = $format->getpath($imagexml, ['#', 'file'], []);
            $question->imageitem[$imageindex] = $format->import_files_as_draft($filexml) ?? file_get_unused_draft_itemid();
            $question->imagelabel[$imageindex] = $format->getpath($imagexml, ['#', 'text', 0, '#'], '', true);
            $question->fraction[$imageindex] = $format->getpath($imagexml, ['#', 'fraction', 0, '#'], 0);
            $feedbackpath = ['#', 'feedback', 0, '#', 'text', 0, '#'];
            $question->imagefeedback[$imageindex] = $format->getpath($imagexml, $feedbackpath, '', true);
            $question->imagepenalties[$imageindex] = $format->getpath($imagexml, ['#', 'penalty', 0, '#'], '');
        }
        ksort($question->imageitem);
        $question->noitems = count($question->imageitem);

        $format->import_combined_feedback($question, $data, true);
        $format->import_hints($question, $data, true, false, $format->get_format($question->questiontextformat));

        return $question;
    }

    /**
     * Export an imageselect question to Moodle XML, including its files.
     *
     * @param stdClass $question the question data.
     * @param qformat_xml $format the exporter.
     * @param mixed $extra not used.
     * @return string the XML for the question type specific part.
     */
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $fs = get_file_storage();
        $contextid = $question->contextid;

        $output = parent::export_to_xml($question, $format);
        $output .= $format->write_combined_feedback($question->options, $question->id, $contextid);

        $files = $fs->get_area_files($contextid, 'qtype_imageselect', 'questionaudio', $question->id);
        if ($audio = $format->write_files($files)) {
            $output .= "    <questionaudio>\n      {$audio}    </questionaudio>\n";
        }

        foreach ($question->options->images as $image) {
            $files = $fs->get_area_files($contextid, 'qtype_imageselect', 'selectableimage', $image->id);
            $output .= "    <image>\n";
            $output .= "      <no>{$image->no}</no>\n";
            $output .= $format->writetext($image->label, 3);
            $output .= "      <fraction>{$image->fraction}</fraction>\n";
            if (isset($image->penalty)) {
                $output .= "      <penalty>{$image->penalty}</penalty>\n";
            }
            if (trim($image->feedback ?? '') !== '') {
                $output .= "      <feedback {$format->format($image->feedbackformat)}>\n";
                $output .= $format->writetext($image->feedback, 4);
                $output .= "      </feedback>\n";
            }
            if ($imagefiles = $format->write_files($files)) {
                $output .= "      {$imagefiles}";
            }
            $output .= "    </image>\n";
        }

        return $output;
    }

    public function get_random_guess_score($questiondata) {
        // TODO.
        return 0;
    }

    public function get_possible_responses($questiondata) {
        // TODO.
        return [];
    }

    /**
     * Delete all the files belonging to this question.
     *
     * @param int $questionid the question being deleted.
     * @param int $contextid the context the question is in.
     */
    protected function delete_files($questionid, $contextid) {
        global $DB;
        $fs = get_file_storage();

        parent::delete_files($questionid, $contextid);
        $fs->delete_area_files($contextid, 'qtype_imageselect', 'questionaudio', $questionid);
        $imageids = $DB->get_fieldset_select('question_imageselect_images', 'id', 'questionid = ?', [$questionid]);
        foreach ($imageids as $imageid) {
            $fs->delete_area_files($contextid, 'qtype_imageselect', 'selectableimage', $imageid);
        }

        $this->delete_files_in_combined_feedback($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }

    /**
     * Delete a question, including its image rows.
     *
     * @param int $questionid the question being deleted.
     * @param int $contextid the context the question is in.
     */
    public function delete_question($questionid, $contextid) {
        global $DB;
        // The parent deletes the files first, which needs the image rows.
        parent::delete_question($questionid, $contextid);
        $DB->delete_records('question_imageselect_images', ['questionid' => $questionid]);
    }

    /**
     * Executed at runtime (in a quiz or preview).
     *
     * @param question_definition $question
     * @param [type]              $questiondata
     */
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $this->initialise_question_answers($question, $questiondata);
        $this->initialise_combined_feedback($question, $questiondata);
        $question->images = $questiondata->options->images;

    }
}
