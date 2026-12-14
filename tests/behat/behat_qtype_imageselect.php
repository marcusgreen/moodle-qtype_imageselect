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
 * Step definitions for imageselect questions.
 *
 * Steps for the image editor in the question form are in local_imageeditor.
 *
 * @package    qtype_imageselect
 * @category   test
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ExpectationException;

/**
 * Step definitions for imageselect questions.
 */
class behat_qtype_imageselect extends behat_base {
    /**
     * Get the tile for a labelled image in the Nth imageselect question on the page.
     *
     * @param string $label the image caption.
     * @param int $question the question number on the page, starting at 1.
     * @return NodeElement
     */
    protected function get_attempt_tile(string $label, int $question): NodeElement {
        $literal = behat_context_helper::escape($label);
        $xpath = "(//div[contains(concat(' ', normalize-space(@class), ' '), ' que ')"
            . " and contains(concat(' ', normalize-space(@class), ' '), ' imageselect ')])[{$question}]"
            . "//div[contains(concat(' ', normalize-space(@class), ' '), ' imageselect-tile ')]"
            . "[.//span[contains(@class, 'imageselect-caption')][normalize-space(.) = {$literal}]]";
        return $this->find('xpath_element', $xpath);
    }

    /**
     * Get the checkbox for a labelled image in the Nth imageselect question.
     *
     * @param string $label the image caption.
     * @param int $question the question number on the page, starting at 1.
     * @return NodeElement
     */
    protected function get_attempt_checkbox(string $label, int $question): NodeElement {
        return $this->find('css_element', 'input.imageselect-input', false, $this->get_attempt_tile($label, $question));
    }

    /**
     * Click an image in an imageselect question attempt.
     *
     * @When /^I click on image "(?P<label>(?:[^"]|\\")*)" in question "(?P<question>\d+)"$/
     * @param string $label the image caption.
     * @param int $question the question number on the page, starting at 1.
     */
    public function i_click_on_image_in_question(string $label, int $question): void {
        $this->find('css_element', 'label.imageselect-label', false, $this->get_attempt_tile($label, $question))->click();
    }

    /**
     * Move keyboard focus to an image in an imageselect question attempt.
     *
     * @When /^I focus on image "(?P<label>(?:[^"]|\\")*)" in question "(?P<question>\d+)"$/
     * @param string $label the image caption.
     * @param int $question the question number on the page, starting at 1.
     */
    public function i_focus_on_image_in_question(string $label, int $question): void {
        $this->execute_js_on_node($this->get_attempt_checkbox($label, $question), '{{ELEMENT}}.focus();');
    }

    /**
     * Check whether an image in an imageselect question is selected.
     *
     * @Then /^image "(?P<label>(?:[^"]|\\")*)" in question "(?P<question>\d+)" should (?P<not>not )?be selected$/
     * @param string $label the image caption.
     * @param int $question the question number on the page, starting at 1.
     * @param string $not "not " to check it is not selected.
     */
    public function image_in_question_should_be_selected(string $label, int $question, string $not = ''): void {
        $checkbox = $this->get_attempt_checkbox($label, $question);
        if ($checkbox->isChecked() !== empty($not)) {
            throw new ExpectationException(
                "Image \"{$label}\" in question {$question} should {$not}be selected",
                $this->getSession()
            );
        }
    }

    /**
     * Check whether an image in an imageselect question can be changed.
     *
     * @Then /^image "(?P<label>(?:[^"]|\\")*)" in question "(?P<question>\d+)" should be (?P<state>enabled|disabled)$/
     * @param string $label the image caption.
     * @param int $question the question number on the page, starting at 1.
     * @param string $state enabled or disabled.
     */
    public function image_in_question_should_be(string $label, int $question, string $state): void {
        $disabled = $this->get_attempt_checkbox($label, $question)->hasAttribute('disabled');
        if ($disabled !== ($state === 'disabled')) {
            throw new ExpectationException("Image \"{$label}\" in question {$question} is not {$state}", $this->getSession());
        }
    }

    /**
     * Check the feedback shown on an image in a reviewed imageselect question.
     *
     * @Then /^image "(?P<label>(?:[^"]|\\")*)" in question "(?P<question>\d+)" should be (?P<state>correct|incorrect|missed)$/
     * @param string $label the image caption.
     * @param int $question the question number on the page, starting at 1.
     * @param string $state correct, incorrect or missed (a correct image not selected).
     */
    public function image_in_question_should_be_shown_as(string $label, int $question, string $state): void {
        $classes = ['correct' => 'is-correct', 'incorrect' => 'is-incorrect', 'missed' => 'is-missed'];
        if (!$this->get_attempt_tile($label, $question)->hasClass($classes[$state])) {
            throw new ExpectationException(
                "Image \"{$label}\" in question {$question} is not shown as {$state}",
                $this->getSession()
            );
        }
    }
}
