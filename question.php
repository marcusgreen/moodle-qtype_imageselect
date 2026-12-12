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
 * imageselect question definition class.
 *
 * @package    qtype_imageselect
 * @copyright  2021 Marcus Green

 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * This holds the definition of a particular question of this type.
 * If you load three questions from the question bank, then you will get three instances of
 * that class. This class is not just the question definition, it can also track the current 7
 * state of a question as a student attempts it through a question_attempt instance.
 */

/**
 * Represents a imageselect question.
 *
 * @package    qtype_imageselect
 * @copyright  2021 Marcus Green

 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_imageselect_question extends question_graded_automatically_with_countback {

    /**
     * @var array place number => group number of the places in the question
     * text where choices can be put. Places are numbered from 1.
     */
    public $images = [];

    /**
     * Fraction to deduct for each incorrectly selected image
     * Wrong response is multiplied by this, i.e. 2 wrong responses
     * and imagepenalty of .5 means 1 penalty, default is 1, i.e. no
     * change 1*1=1
     * @var float
     */
    public $imagepenalty = 1.0;

    /** @var bool whether to show the images in a different order for each attempt. */
    public $shuffleimages = false;

    /** @var int[]|null image numbers in display order for this attempt, or null for the natural order. */
    protected $order = null;

    /** @var array answers keyed by id */
    public $answers = [];

    /** @var string */
    public $correctfeedback = '';
    /** @var int */
    public $correctfeedbackformat = FORMAT_HTML;
    /** @var string */
    public $partiallycorrectfeedback = '';
    /** @var int */
    public $partiallycorrectfeedbackformat = FORMAT_HTML;
    /** @var string */
    public $incorrectfeedback = '';
    /** @var int */
    public $incorrectfeedbackformat = FORMAT_HTML;
    /** @var bool */
    public $shownumcorrect = false;

    /**
     * get expected data types
     *
     * @return array
     */
    public function get_expected_data() {
        $data = [];
        foreach ($this->images as $image) {
            $data['p' . $image->no] = PARAM_RAW_TRIMMED;
        }
        return $data;

    }
    /**
     * returns string of place key value prepended with img, i.e. img_0 or img_1 etc
     * @param int $place stem number
     * @return string the question-type variable name.
     */
    public function field($place) {
        return 'p' . $place;
    }

    /**
     * Start an attempt, picking the image order when the images are shuffled.
     *
     * The order is saved with the attempt, so it stays the same when the
     * attempt is reloaded, checked or reviewed.
     *
     * @param question_attempt_step $step the first step of the attempt.
     * @param int $variant which variant of the question to use.
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        parent::start_attempt($step, $variant);
        if ($this->shuffleimages) {
            $order = $this->get_natural_order();
            shuffle($order);
            $this->order = $order;
            $step->set_qt_var('_order', implode(',', $order));
        }
    }

    /**
     * Restore the image order saved when the attempt started.
     *
     * @param question_attempt_step $step the first step of the attempt.
     */
    public function apply_attempt_state(question_attempt_step $step) {
        parent::apply_attempt_state($step);
        $order = $step->get_qt_var('_order');
        $this->order = $order ? array_map('intval', explode(',', $order)) : null;
    }

    /**
     * The image numbers in their natural order.
     *
     * @return int[]
     */
    protected function get_natural_order(): array {
        $order = array_map(fn($image) => (int) $image->no, array_values($this->images));
        sort($order);
        return $order;
    }

    /**
     * The images in the order to show them in this attempt.
     *
     * @return stdClass[] the image records.
     */
    public function get_ordered_images(): array {
        $images = [];
        foreach ($this->images as $image) {
            $images[(int) $image->no] = $image;
        }
        $ordered = [];
        foreach ($this->order ?? $this->get_natural_order() as $no) {
            if (isset($images[$no])) {
                $ordered[] = $images[$no];
                unset($images[$no]);
            }
        }
        // Any image not in the saved order goes at the end.
        ksort($images);
        return array_merge($ordered, array_values($images));
    }
    /**
     * At runtime, decide if a word has been clicked on to select
     *
     * @param number $place
     * @param array $response
     * @return boolean
     */
    public function is_image_selected($place, $response) {
        $responseplace = 'p' . $place;
        if (isset($response[$responseplace]) && (($response[$responseplace] == "on" ) || ($response[$responseplace] == "true" ) )) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Value returned will be written to responsesummary field of
     * the question_attempts table
     *
     * @param array $response
     * @return string
     */
    public function summarise_response(array $response) {
        $summary = "";
        foreach ($response as $value) {
            $summary .= " " . $value . " ";
        }
        return $summary;
    }
    /**
     *
     * Have any images been selected?
     *
     * @param array $response
     * @return boolean
     */
    public function is_complete_response(array $response) {
        foreach ($response as $item) {
            if ($item == "on") {
                return true;
            }
        }
        return false;
    }
    public function is_gradable_response(array $response) {
        return $this->is_complete_response($response);
    }

    public function get_validation_error(array $response) {
        // TODO.
        return '';
    }

    /**
     * if you are moving from viewing one question to another this will
     * discard the processing if the answer has not changed. If you don't
     * use this method it will constantantly generate new question steps and
     * the question will be repeatedly set to incomplete. This is a comparison of
     * the equality of two arrays.
     * Comment from base class:
     *
     * Use by many of the behaviours to determine whether the student's
     * response has changed. This is normally used to determine that a new set
     * of responses can safely be discarded.
     *
     * @param array $prevresponse the responses previously recorded for this question,
     *      as returned by {@link question_attempt_step::get_qt_data()}
     * @param array $newresponse the new responses, in the same format.
     * @return bool whether the two sets of responses are the same - that is
     *      whether the new set of responses can safely be discarded.
     */

    public function is_same_response(array $prevresponse, array $newresponse) {
        if ($prevresponse === $newresponse) {
            return true;
        } else {
            return false;
        }
    }

     /**
      * @return question_answer an answer that
      * contains the a response that would get full marks.
      * used in preview mode. If this doesn't return a
      * correct value the button labeled "Fill in correct response"
      * in the preview form will not work. This value gets written
      * into the rightanswer field of the question_attempts table
      * when a quiz containing this question starts.
      */
    public function get_correct_response() : array {
        $correctresponse = [];
        foreach ($this->images as $image) {
            $correctresponse['p'.$image->no] = (float) $image->fraction > 0 ? 'on' : 'off';
        }
        return $correctresponse;
    }

    public function is_correct_selection($imageno) : int {
        $correctresponse = $this->get_correct_response();
        if ($correctresponse['p'.$imageno] == 'on') {
            return 1;
        }
        return 0;
    }
    /**
     * Given a response, reset the parts that are wrong. Relevent in
     * interactive with multiple tries
     * @param array $response a response
     * @return array a cleaned up response with the wrong bits reset.
     */
    public function clear_wrong_from_response(array $response) {
        return $response;
    }

    /**
     * Count the correct images selected, for the "You have correctly
     * selected N" message shown with partially correct feedback.
     *
     * @param array $response a response, as returned by get_qt_data().
     * @return array (int, int) correct images selected, and the number of correct images.
     */
    public function get_num_parts_right(array $response) {
        $right = 0;
        $correctcount = 0;
        foreach ($this->images as $image) {
            if ($this->is_correct_selection($image->no)) {
                $correctcount++;
                if ($this->is_image_selected($image->no, $response)) {
                    $right++;
                }
            }
        }
        return [$right, $correctcount];
    }

    /**
     * Check whether the current user may see a file used by this question.
     *
     * The plugin's own file areas are checked here, along with the hints and
     * combined feedback. Anything else, such as files in the question text
     * and general feedback, is left to the parent class.
     *
     * @param question_attempt $qa the question attempt being displayed.
     * @param question_display_options $options the options that control display of the question.
     * @param string $component the name of the component we are serving files for.
     * @param string $filearea the name of the file area.
     * @param array $args the remaining bits of the file path.
     * @param bool $forcedownload whether the user must be forced to download the file.
     * @return bool true if the user can access this file.
     */
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component == 'qtype_imageselect') {
            $itemid = (int) ($args[0] ?? 0);
            if ($filearea == 'selectableimage') {
                foreach ($this->images as $image) {
                    if ((int) $image->id === $itemid) {
                        return true;
                    }
                }
                return false;
            }
            if ($filearea == 'questionaudio') {
                return $itemid === (int) $this->id;
            }
            return false;
        }
        if ($component == 'question' && in_array($filearea, ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'])) {
            return $this->check_combined_feedback_file_access($qa, $options, $filearea, $args);
        }
        if ($component == 'question' && $filearea == 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }

    /**
     * Grade a response.
     *
     * @param array $responses responses, as returned by
     * {@link question_attempt_step::get_qt_data()}.
     * @return array (number, integer) the fraction, and the state.
     */
    public function grade_response(array $responses) {
        $fraction = $this->score_response($responses);
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    /**
     * Work out a final grade for this attempt, taking into account all the
     * tries the student made. Used in interactive behaviour once all
     * hints have been used.
     *
     * The last try is scored as in grade_response(), less the question
     * penalty for each earlier try, as the interactive behaviour does.
     *
     * @param array $responses an array of arrays of the response for each try.
     * Each element of this array is a response array, as would be
     * passed to {@link grade_response()}. There may be between 1 and
     * $totaltries responses.
     * @param int $totaltries is the maximum number of tries allowed. Generally
     * not used in the implementation.
     * @return float the fraction that should be awarded for this
     * sequence of response.
     */
    public function compute_final_grade($responses, $totaltries) {
        if (!$responses) {
            return 0.0;
        }
        $fraction = $this->score_response(end($responses)) - $this->penalty * (count($responses) - 1);
        return max(0.0, $fraction);
    }

    /**
     * The penalty for choosing a wrong image: its own penalty if it has
     * one, otherwise the question's imagepenalty.
     *
     * @param stdClass $image the image record.
     * @return float
     */
    public function get_image_penalty(stdClass $image): float {
        if (isset($image->penalty) && $image->penalty !== '') {
            return (float) $image->penalty;
        }
        return (float) $this->imagepenalty;
    }

    /**
     * Score one response as a fraction.
     *
     * Each correct image selected scores 1 and each incorrect image selected
     * loses its penalty (see get_image_penalty()). The total is divided by
     * the number of correct images, so selecting every image does not score
     * full marks.
     *
     * @param array $response a response, as returned by get_qt_data().
     * @return float the fraction, between 0 and 1.
     */
    protected function score_response(array $response): float {
        $right = 0;
        $penalty = 0.0;
        $correctcount = 0;
        foreach ($this->images as $image) {
            $correct = $this->is_correct_selection($image->no);
            $correctcount += $correct;
            if ($this->is_image_selected($image->no, $response)) {
                if ($correct) {
                    $right++;
                } else {
                    $penalty += $this->get_image_penalty($image);
                }
            }
        }
        if (!$correctcount) {
            return 0.0;
        }
        $fraction = ($right - $penalty) / $correctcount;
        return max(0.0, min(1.0, $fraction));
    }
}
