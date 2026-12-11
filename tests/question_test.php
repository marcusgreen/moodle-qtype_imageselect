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
 * Contains the helper class for the select missing words question type tests.
 *
 * @package    qtype_imageselect
 * @copyright  2021 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/questionbase.php');
//require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/imageselect//questiontype.php');
require_once($CFG->dirroot . '/question/type/imageselect/tests/helper.php');
/**
 * Unit tests for the Imageselect question definition class.
 *
 * @copyright  2012 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_question_test extends advanced_testcase {

    public function test_get_expected_data() {
        $question = qtype_imageselect_test_helper::make_question('Select the hat');
        $expecteddata = ['p1' => 'raw_trimmed', 'p2' => 'raw_trimmed'];
        $this->assertEquals($question->get_expected_data(), $expecteddata);
    }

    public function test_summarise_response_() {
        $question = qtype_imageselect_test_helper::make_question('Select the hat');
        $response = array('p1' => 'cat', 'p2' => 'dog');
        $this->assertEquals($question->summarise_response($response), " cat  dog ");
    }

    /**
     * Responses and expected fractions for grade_response().
     *
     * Images 1 and 3 are correct, image 2 is not.
     *
     * @return array
     */
    public static function grade_response_provider(): array {
        return [
            'nothing selected' => [[], 1.0, 0.0, 'gradedwrong'],
            'all correct' => [['p1' => 'on', 'p3' => 'on'], 1.0, 1.0, 'gradedright'],
            'one of two correct' => [['p1' => 'on', 'p2' => 'off', 'p3' => 'off'], 1.0, 0.5, 'gradedpartial'],
            'only the wrong one' => [['p2' => 'on'], 1.0, 0.0, 'gradedwrong'],
            'everything, full penalty' => [['p1' => 'on', 'p2' => 'on', 'p3' => 'on'], 1.0, 0.5, 'gradedpartial'],
            'everything, half penalty' => [['p1' => 'on', 'p2' => 'on', 'p3' => 'on'], 0.5, 0.75, 'gradedpartial'],
            'everything, no penalty' => [['p1' => 'on', 'p2' => 'on', 'p3' => 'on'], 0.0, 1.0, 'gradedright'],
            'penalty never below zero' => [['p1' => 'off', 'p2' => 'on'], 1.0, 0.0, 'gradedwrong'],
        ];
    }

    /**
     * grade_response() returns a fraction from 0 to 1 and the matching state.
     *
     * @param array $response the response.
     * @param float $imagepenalty the penalty for each wrong image.
     * @param float $fraction the expected fraction.
     * @param string $state the expected state.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('grade_response_provider')]
    public function test_grade_response(array $response, float $imagepenalty, float $fraction, string $state): void {
        $question = qtype_imageselect_test_helper::make_question('Select the hat', [1, 0, 1]);
        $question->imagepenalty = $imagepenalty;
        [$gotfraction, $gotstate] = $question->grade_response($response);
        $this->assertEqualsWithDelta($fraction, $gotfraction, 0.0000001);
        $this->assertEquals(question_state::$$state, $gotstate);
    }

    /**
     * compute_final_grade() scores the last try less the penalty for each earlier try.
     */
    public function test_compute_final_grade(): void {
        $question = qtype_imageselect_test_helper::make_question('Select the hat', [1, 0, 1]);
        $question->penalty = 0.3333333;
        $right = ['p1' => 'on', 'p2' => 'off', 'p3' => 'on'];
        $wrong = ['p1' => 'off', 'p2' => 'on', 'p3' => 'off'];
        $half = ['p1' => 'on', 'p2' => 'off', 'p3' => 'off'];

        $this->assertEqualsWithDelta(1.0, $question->compute_final_grade([$right], 3), 0.0000001);
        $this->assertEqualsWithDelta(0.6666667, $question->compute_final_grade([$wrong, $right], 3), 0.0000001);
        $this->assertEqualsWithDelta(0.1666667, $question->compute_final_grade([$wrong, $half], 3), 0.0000001);
        $this->assertEqualsWithDelta(0.0, $question->compute_final_grade([$wrong, $wrong, $half], 3), 0.0000001);
        $this->assertEqualsWithDelta(0.0, $question->compute_final_grade([], 3), 0.0000001);
    }
}
