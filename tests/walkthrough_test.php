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

namespace qtype_imageselect;

use question_display_options;
use question_state;
use test_question_maker;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/imageselect/tests/helper.php');

/**
 * Walkthrough tests for the imageselect question type.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_imageselect_renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_imageselect_question::class)]
final class walkthrough_test extends \qbehaviour_walkthrough_test_base {
    /**
     * A question where images 1 and 3 are correct and image 2 is not,
     * with the standard combined feedback.
     *
     * @return \qtype_imageselect_question
     */
    protected function make_question(): \qtype_imageselect_question {
        $question = \qtype_imageselect_test_helper::make_question('Select the hats', [1, 0, 1]);
        test_question_maker::set_standard_combined_feedback_fields($question);
        return $question;
    }

    /**
     * Responses and the combined feedback each should get.
     *
     * @return array
     */
    public static function deferred_feedback_provider(): array {
        return [
            'correct' => [
                ['p1' => 'on', 'p2' => 'off', 'p3' => 'on'],
                'gradedright',
                1.0,
                test_question_maker::STANDARD_OVERALL_CORRECT_FEEDBACK,
            ],
            'partially correct' => [
                ['p1' => 'on', 'p2' => 'off', 'p3' => 'off'],
                'gradedpartial',
                0.5,
                test_question_maker::STANDARD_OVERALL_PARTIALLYCORRECT_FEEDBACK,
            ],
            'incorrect' => [
                ['p1' => 'off', 'p2' => 'on', 'p3' => 'off'],
                'gradedwrong',
                0.0,
                test_question_maker::STANDARD_OVERALL_INCORRECT_FEEDBACK,
            ],
        ];
    }

    /**
     * In deferred feedback, the combined feedback for the graded state is
     * shown once the attempt is finished, and not before.
     *
     * @param array $response the response to submit.
     * @param string $state the expected state after finishing.
     * @param float $mark the expected mark.
     * @param string $feedback the combined feedback that should be shown.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('deferred_feedback_provider')]
    public function test_deferred_feedback_shows_combined_feedback(
        array $response,
        string $state,
        float $mark,
        string $feedback
    ): void {
        $this->start_attempt_at_question($this->make_question(), 'deferredfeedback', 1);

        $this->process_submission($response);
        $this->check_current_state(question_state::$complete);
        $this->check_current_output(
            $this->get_does_not_contain_feedback_expectation(),
            new \question_no_pattern_expectation('/' . preg_quote($feedback, '/') . '/')
        );

        $this->finish();
        $this->check_current_state(question_state::$$state);
        $this->check_current_mark($mark);
        $this->check_current_output(
            new \question_pattern_expectation('/' . preg_quote($feedback, '/') . '/')
        );
    }

    /**
     * The combined feedback respects the "Specific feedback" review option.
     */
    public function test_combined_feedback_hidden_when_feedback_off(): void {
        $this->start_attempt_at_question($this->make_question(), 'deferredfeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'on']);
        $this->finish();

        $this->displayoptions->feedback = question_display_options::HIDDEN;
        $this->check_current_output(
            new \question_no_pattern_expectation(
                '/' . preg_quote(test_question_maker::STANDARD_OVERALL_CORRECT_FEEDBACK, '/') . '/'
            )
        );
    }

    /**
     * In immediate feedback, the combined feedback shows straight after Check.
     */
    public function test_immediate_feedback_shows_combined_feedback(): void {
        $this->start_attempt_at_question($this->make_question(), 'immediatefeedback', 1);

        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'off', '-submit' => 1]);
        $this->check_current_state(question_state::$gradedpartial);
        $this->check_current_mark(0.5);
        $this->check_current_output(
            new \question_pattern_expectation(
                '/' . preg_quote(test_question_maker::STANDARD_OVERALL_PARTIALLYCORRECT_FEEDBACK, '/') . '/'
            ),
            new \question_pattern_expectation(
                '/' . preg_quote(get_string('yougotnright', 'question', (object) ['num' => 1]), '/') . '/'
            )
        );
    }
}
