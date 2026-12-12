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
 * Contains the helper class for the image select question type tests.
 *
 * @package    qtype
 * @copyright  Year Yourname
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/imageselect/questiontype.php');

/**
 * utilities used by the other test classes
 *
 * @package    qtype_imageselect
 * @copyright  2021 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_imageselect_test_helper extends question_test_helper {

    /**
     *  must be implemented or class made abstract
     *
     * @return string
     */
    public function get_test_questions() {
        return ['animals', 'animalsaudio'];
    }

    /**
     * Form data for a question with two labelled images, where only the
     * second ("Tall") is correct. Used by the question generator, e.g. the
     * Behat step "the following questions exist" with template "animals".
     *
     * @return stdClass the form data.
     */
    public function get_imageselect_question_form_data_animals() {
        global $CFG, $USER;

        $images = [
            ['file' => 'square_600x600.jpg', 'label' => 'Square', 'fraction' => 0,
                'feedback' => 'A square is as wide as it is tall.'],
            ['file' => 'tall_300x900.jpg', 'label' => 'Tall', 'fraction' => 1,
                'feedback' => 'Yes, it is three times taller than it is wide.'],
        ];

        $fromform = new stdClass();
        $fromform->name = 'Image select animals';
        $fromform->questiontext = ['text' => '<p>Select the tall image</p>', 'format' => FORMAT_HTML];
        $fromform->generalfeedback = ['text' => '', 'format' => FORMAT_HTML];
        $fromform->defaultmark = 1;
        $fromform->imagepenalty = 1;
        $fromform->noitems = count($images);
        $fromform->imageitem = [];
        $fromform->imagelabel = [];
        $fromform->fraction = [];
        $fromform->imagefeedback = [];

        $fs = get_file_storage();
        $usercontext = context_user::instance($USER->id);
        foreach ($images as $image) {
            $draftitemid = file_get_unused_draft_itemid();
            $fs->create_file_from_pathname([
                'contextid' => $usercontext->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftitemid,
                'filepath' => '/',
                'filename' => $image['file'],
            ], $CFG->dirroot . '/question/type/imageselect/tests/fixtures/sampleimages/' . $image['file']);
            $fromform->imageitem[] = $draftitemid;
            $fromform->imagelabel[] = $image['label'];
            $fromform->fraction[] = $image['fraction'];
            $fromform->imagefeedback[] = $image['feedback'];
        }

        test_question_maker::set_standard_combined_feedback_form_data($fromform);
        return $fromform;
    }

    /**
     * Form data for the "animals" question with question audio.
     *
     * @return stdClass the form data.
     */
    public function get_imageselect_question_form_data_animalsaudio() {
        global $CFG, $USER;
        $fromform = $this->get_imageselect_question_form_data_animals();
        $fromform->name = 'Image select animals with audio';

        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'question.mp3',
        ], $CFG->dirroot . '/question/type/imageselect/tests/fixtures/question.mp3');
        $fromform->questionaudio = $draftitemid;
        return $fromform;
    }


    /**
     * Slight improvements over original make_question class
     *
     * @param string $questiontext
     * @param array $poptions
     * @return qtype_gapfill
     */
    public static function x_make_question($questiontext = "", array $poptions =[]) {

        $options = [

        ];

        $type = 'imageselect';
        question_bank::load_question_definition_classes($type);
        $question = new qtype_imageselect_question();
        $question->questiontext = $questiontext;
        test_question_maker::initialise_a_question($question);

        $question->qtype = question_bank::get_qtype($type);
        return $question;

    }
    /**
     * Make a question with one image per fraction, numbered from 1.
     *
     * @param string $questiontext the question text.
     * @param array $fractions the fraction for each image; 1 marks a correct image.
     * @return qtype_imageselect_question
     */
    public static function make_question($questiontext = 'Select the hat', array $fractions = [0, 1]) {
        $qtype = 'imageselect';
        question_bank::load_question_definition_classes($qtype);
        $question = new qtype_imageselect_question();
        $question->questiontext = $questiontext;
        test_question_maker::initialise_a_question($question);
        $question->qtype = question_bank::get_qtype($qtype);
        $question->images = [];
        foreach (array_values($fractions) as $i => $fraction) {
            $no = $i + 1;
            $question->images[$no] = (object) [
                'id' => 41 + $no,
                'questionid' => $question->id,
                'no' => $no,
                'label' => 'Image ' . $no,
                'labelformat' => FORMAT_HTML,
                'fraction' => $fraction,
                'feedback' => 'Feedback for image ' . $no,
                'feedbackformat' => FORMAT_MOODLE,
            ];
        }

        return $question;
    }

}
