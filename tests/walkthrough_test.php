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
require_once($CFG->dirroot . '/question/type/imageselect/renderer.php');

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

    /**
     * File areas and arguments, and whether access should be allowed.
     *
     * The question id is 418 and the image ids are 42, 43 and 44.
     *
     * @return array
     */
    public static function check_file_access_provider(): array {
        return [
            'own image' => ['qtype_imageselect', 'selectableimage', [43, 'a.png'], true],
            'another question\'s image' => ['qtype_imageselect', 'selectableimage', [99, 'a.png'], false],
            'own audio' => ['qtype_imageselect', 'questionaudio', [418, 'a.mp3'], true],
            'another question\'s audio' => ['qtype_imageselect', 'questionaudio', [419, 'a.mp3'], false],
            'unknown plugin area' => ['qtype_imageselect', 'somethingelse', [418, 'a.mp3'], false],
            'question text' => ['question', 'questiontext', [418, 'a.mp3'], true],
            'another question\'s text' => ['question', 'questiontext', [419, 'a.mp3'], false],
            'general feedback' => ['question', 'generalfeedback', [418, 'a.png'], true],
            'correct feedback' => ['question', 'correctfeedback', [418, 'a.png'], true],
            'incorrect feedback, not given' => ['question', 'incorrectfeedback', [418, 'a.png'], false],
            'other component' => ['qtype_multichoice', 'answer', [418, 'a.png'], false],
        ];
    }

    /**
     * check_file_access() serves the plugin's own areas only for this
     * question, and leaves question text and feedback to core.
     *
     * @param string $component the component.
     * @param string $filearea the file area.
     * @param array $args the file path after the usage id and slot.
     * @param bool $allowed whether access should be allowed.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('check_file_access_provider')]
    public function test_check_file_access(string $component, string $filearea, array $args, bool $allowed): void {
        $question = $this->make_question();
        $question->id = 418;
        $this->start_attempt_at_question($question, 'deferredfeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'on']);
        $this->finish();

        $qa = $this->quba->get_question_attempt($this->slot);
        $this->assertSame($allowed, $qa->check_file_access($this->displayoptions, $component, $filearea, $args, false));
    }

    /**
     * Create a stored question, optionally with a question audio file.
     *
     * @param bool $withaudio whether to add a question audio file.
     * @return \qtype_imageselect_question the loaded question.
     */
    protected function make_stored_question(bool $withaudio): \qtype_imageselect_question {
        global $USER;
        $overrides = [];
        if ($withaudio) {
            $draftitemid = file_get_unused_draft_itemid();
            get_file_storage()->create_file_from_string([
                'contextid' => \context_user::instance($USER->id)->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftitemid,
                'filepath' => '/',
                'filename' => 'question.mp3',
            ], 'not really audio');
            $overrides['questionaudio'] = $draftitemid;
        }
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $overrides['category'] = $category->id;
        $questiondata = $generator->create_question('imageselect', 'animals', $overrides);
        return \question_bank::load_question($questiondata->id);
    }

    public function test_question_audio_player_shown(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $question = $this->make_stored_question(true);
        $this->start_attempt_at_question($question, 'deferredfeedback', 1);

        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringContainsString('imageselect-audio', $html);
        $this->assertMatchesRegularExpression(
            '~/qtype_imageselect/questionaudio/[^/]+/' . $this->slot . '/' . $question->id . '/question\.mp3~',
            $html
        );
        $this->assertStringNotContainsString('autoplay', $html);
        // The player comes before the images.
        $this->assertLessThan(strpos($html, 'imageselect-grid'), strpos($html, 'imageselect-audio'));
    }

    public function test_no_question_audio_no_player(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->start_attempt_at_question($this->make_stored_question(false), 'deferredfeedback', 1);

        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringNotContainsString('imageselect-audio', $html);
    }

    /**
     * Per-image feedback shows under the selected images only, once the
     * response is checked, and the checkbox is described by it.
     */
    public function test_deferred_feedback_shows_image_feedback_for_selected_images(): void {
        $this->start_attempt_at_question($this->make_question(), 'deferredfeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'on', 'p3' => 'off']);
        $this->check_current_output(
            new \question_no_pattern_expectation('/imageselect-imagefeedback/')
        );

        $this->finish();
        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringContainsString('Feedback for image 1', $html);
        $this->assertStringContainsString('Feedback for image 2', $html);
        $this->assertStringNotContainsString('Feedback for image 3', $html);

        $fieldname = $this->quba->get_question_attempt($this->slot)->get_qt_field_name('p1');
        $this->assertMatchesRegularExpression(
            '~<input[^>]+id="' . preg_quote($fieldname, '~') . '"[^>]+aria-describedby="' .
                preg_quote($fieldname, '~') . '_feedback"~',
            $html
        );
        $this->assertStringContainsString('id="' . $fieldname . '_feedback"', $html);
    }

    /**
     * Per-image feedback respects the "Specific feedback" review option.
     */
    public function test_image_feedback_hidden_when_feedback_off(): void {
        $this->start_attempt_at_question($this->make_question(), 'deferredfeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'on', 'p3' => 'off']);
        $this->finish();

        $this->displayoptions->feedback = question_display_options::HIDDEN;
        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringNotContainsString('imageselect-imagefeedback', $html);
        $this->assertStringNotContainsString('aria-describedby', $html);
    }

    /**
     * In immediate feedback, the image feedback shows straight after Check.
     */
    public function test_immediate_feedback_shows_image_feedback(): void {
        $this->start_attempt_at_question($this->make_question(), 'immediatefeedback', 1);
        $this->process_submission(['p1' => 'off', 'p2' => 'on', 'p3' => 'off', '-submit' => 1]);

        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringContainsString('Feedback for image 2', $html);
        $this->assertStringNotContainsString('Feedback for image 1', $html);
    }

    /**
     * Render the current question and return the JavaScript the page will run.
     *
     * @return string
     */
    protected function render_and_get_page_js(): string {
        global $PAGE;
        $PAGE->set_url('/question/type/imageselect/test.php');
        $this->quba->render_question($this->slot, $this->displayoptions);
        return $PAGE->requires->get_end_code();
    }

    /**
     * A right answer throws confetti straight after it is checked.
     */
    public function test_confetti_thrown_for_right_answer(): void {
        $this->resetAfterTest();
        set_config('confettipreset', 'snow', 'qtype_imageselect');
        $this->start_attempt_at_question($this->make_question(), 'immediatefeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'on', '-submit' => 1]);
        $this->check_current_state(question_state::$gradedright);

        $js = $this->render_and_get_page_js();
        $this->assertStringContainsString('qtype_imageselect/confetti', $js);
        $this->assertStringContainsString('snow', $js);
    }

    /**
     * No confetti before the answer is checked, or for a partly right answer.
     */
    public function test_no_confetti_unless_right(): void {
        $this->resetAfterTest();
        $this->start_attempt_at_question($this->make_question(), 'immediatefeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'on']);
        $this->assertStringNotContainsString('qtype_imageselect/confetti', $this->render_and_get_page_js());

        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'off', '-submit' => 1]);
        $this->check_current_state(question_state::$gradedpartial);
        $this->assertStringNotContainsString('qtype_imageselect/confetti', $this->render_and_get_page_js());
    }

    /**
     * No confetti when the admin turns it off.
     */
    public function test_no_confetti_when_turned_off(): void {
        $this->resetAfterTest();
        set_config('confetti', 0, 'qtype_imageselect');
        $this->start_attempt_at_question($this->make_question(), 'immediatefeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'on', '-submit' => 1]);

        $this->assertStringNotContainsString('qtype_imageselect/confetti', $this->render_and_get_page_js());
    }

    /**
     * Reviewing a right answer later does not throw confetti again.
     */
    public function test_no_confetti_when_reviewed_later(): void {
        $this->resetAfterTest();
        $this->start_attempt_at_question($this->make_question(), 'immediatefeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'on', '-submit' => 1]);

        $step = $this->quba->get_question_attempt($this->slot)->get_last_step();
        $timecreated = new \ReflectionProperty(\question_attempt_step::class, 'timecreated');
        $timecreated->setValue($step, time() - \qtype_imageselect_renderer::JUST_MARKED_WINDOW - 1);

        $this->assertStringNotContainsString('qtype_imageselect/confetti', $this->render_and_get_page_js());
    }

    /**
     * No confetti when correctness is not shown, for example with deferred feedback review options off.
     */
    public function test_no_confetti_when_correctness_hidden(): void {
        $this->resetAfterTest();
        $this->start_attempt_at_question($this->make_question(), 'immediatefeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'on', '-submit' => 1]);
        $this->displayoptions->correctness = question_display_options::HIDDEN;

        $this->assertStringNotContainsString('qtype_imageselect/confetti', $this->render_and_get_page_js());
    }

    /**
     * The "Selected" label is off by default, and can be turned on.
     */
    public function test_selected_text_setting(): void {
        $this->resetAfterTest();
        $this->start_attempt_at_question($this->make_question(), 'deferredfeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'off']);

        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringNotContainsString('imageselect-selectedtext', $html);
        // The box is drawn either way.
        $this->assertStringContainsString('imageselect-check', $html);

        set_config('showselectedtext', 1, 'qtype_imageselect');
        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringContainsString('<span class="imageselect-selectedtext">Selected</span>', $html);
    }

    /**
     * Right and wrong images move once, straight after the response is marked.
     */
    public function test_marking_motion_after_check(): void {
        $this->start_attempt_at_question($this->make_question(), 'immediatefeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'off', 'p3' => 'on']);
        $this->check_current_output(new \question_no_pattern_expectation('/imageselect-justmarked/'));

        // Not only right answers move: here the right tile bounces and the wrong one shakes.
        $this->process_submission(['p1' => 'on', 'p2' => 'on', 'p3' => 'off', '-submit' => 1]);
        $this->assertTrue($this->quba->get_question_state($this->slot)->is_graded());
        $html = $this->quba->render_question($this->slot, $this->displayoptions);
        $this->assertStringContainsString('qtype_imageselect readonly imageselect-justmarked', $html);
        $this->assertStringContainsString('imageselect-tile is-correct', $html);
        $this->assertStringContainsString('imageselect-tile is-incorrect', $html);
    }

    /**
     * No motion when the attempt is reviewed later, or when marks are hidden.
     */
    public function test_no_marking_motion_later_or_when_hidden(): void {
        $this->start_attempt_at_question($this->make_question(), 'immediatefeedback', 1);
        $this->process_submission(['p1' => 'on', 'p2' => 'on', 'p3' => 'off', '-submit' => 1]);

        $this->displayoptions->correctness = question_display_options::HIDDEN;
        $this->check_current_output(new \question_no_pattern_expectation('/imageselect-justmarked/'));

        $this->displayoptions->correctness = question_display_options::VISIBLE;
        $step = $this->quba->get_question_attempt($this->slot)->get_last_step();
        $timecreated = new \ReflectionProperty(\question_attempt_step::class, 'timecreated');
        $timecreated->setValue($step, time() - \qtype_imageselect_renderer::JUST_MARKED_WINDOW - 1);
        $this->check_current_output(new \question_no_pattern_expectation('/imageselect-justmarked/'));
    }
}
