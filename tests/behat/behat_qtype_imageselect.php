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
 * Steps definitions for the image editor in the imageselect question form.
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
 * Steps definitions for the image editor in the imageselect question form.
 *
 * Image slots are numbered from 1, in the order they appear on the form.
 */
class behat_qtype_imageselect extends behat_base {
    // Image editor steps (classes/local/imageeditor). Keep together so they can be moved with it.

    /**
     * Get the fieldset that holds the editor for an image slot.
     *
     * @param int $slot the slot number, starting at 1.
     * @return NodeElement
     */
    protected function get_image_slot(int $slot): NodeElement {
        return $this->find('css_element', '#id_imageitem_' . ($slot - 1) . '_fieldset');
    }

    /**
     * Get the editor wrapper (which carries the editor state) for an image slot.
     *
     * @param int $slot the slot number, starting at 1.
     * @return NodeElement
     */
    protected function get_image_editor(int $slot): NodeElement {
        return $this->find('css_element', '.imagehandler_wrapper', false, $this->get_image_slot($slot));
    }

    /**
     * Find the visible button in a slot with the given accessible name or text.
     *
     * @param string $label the button's aria-label or visible text.
     * @param int $slot the slot number, starting at 1.
     * @return NodeElement
     */
    protected function get_slot_button(string $label, int $slot): NodeElement {
        $literal = behat_context_helper::escape($label);
        $xpath = ".//button[@aria-label = {$literal} or normalize-space(.) = {$literal}]";
        $container = $this->get_image_slot($slot);
        return $this->spin(
            function () use ($xpath, $container) {
                foreach ($container->findAll('xpath', $xpath) as $button) {
                    if ($button->isVisible()) {
                        return $button;
                    }
                }
                return false;
            },
            false,
            false,
            new ExpectationException("No visible \"{$label}\" button in image slot {$slot}", $this->getSession())
        );
    }

    /**
     * Upload a file into an image slot, as if picked with the upload button.
     *
     * @When /^I upload "(?P<filepath_string>(?:[^"]|\\")*)" to image slot "(?P<slot_number>\d+)"$/
     * @param string $filepath a path relative to $CFG->dirroot, or an absolute path.
     * @param int $slot the slot number, starting at 1.
     */
    public function i_upload_to_image_slot(string $filepath, int $slot): void {
        global $CFG;

        $filepath = str_replace('/', DIRECTORY_SEPARATOR, $filepath);
        if (!is_readable($filepath)) {
            $filepath = $CFG->dirroot . DIRECTORY_SEPARATOR . $filepath;
            if (!is_readable($filepath)) {
                throw new ExpectationException('The file to be uploaded does not exist.', $this->getSession());
            }
        }
        $input = $this->find(
            'css_element',
            'input[type=file][data-action=uploadimage]',
            false,
            $this->get_image_slot($slot)
        );
        $input->attachFile($filepath);
    }

    /**
     * Press a button (by its accessible name or text) in an image slot.
     *
     * @When /^I press "(?P<label_string>(?:[^"]|\\")*)" in image slot "(?P<slot_number>\d+)"$/
     * @param string $label the button's aria-label or visible text.
     * @param int $slot the slot number, starting at 1.
     */
    public function i_press_in_image_slot(string $label, int $slot): void {
        $this->get_slot_button($label, $slot)->click();
    }

    /**
     * Check whether a tool in an image slot is enabled.
     *
     * @Then /^the "(?P<label>(?:[^"]|\\")*)" tool in image slot "(?P<slot>\d+)" should be (?P<state>enabled|disabled)$/
     * @param string $label the button's aria-label or visible text.
     * @param int $slot the slot number, starting at 1.
     * @param string $state enabled or disabled.
     */
    public function the_tool_in_image_slot_should_be(string $label, int $slot, string $state): void {
        $button = $this->get_slot_button($label, $slot);
        $wantdisabled = ($state === 'disabled');
        $this->spin(
            function () use ($button, $wantdisabled) {
                return $button->hasAttribute('disabled') === $wantdisabled;
            },
            false,
            false,
            new ExpectationException("\"{$label}\" in image slot {$slot} is not {$state}", $this->getSession())
        );
    }

    /**
     * Check whether an image slot shows an image or the empty drop zone.
     *
     * @Then /^image slot "(?P<slot_number>\d+)" should (?P<state>show an image|be empty)$/
     * @param int $slot the slot number, starting at 1.
     * @param string $state "show an image" or "be empty".
     */
    public function image_slot_should_show(int $slot, string $state): void {
        $editor = $this->get_image_editor($slot);
        $wantimage = ($state === 'show an image');
        $this->spin(
            function () use ($editor, $wantimage) {
                $hasimage = $editor->getAttribute('data-currentimage') !== '';
                $dropzone = $editor->find('css', '[data-region=dropzone]');
                return $hasimage === $wantimage && $dropzone->isVisible() !== $wantimage;
            },
            false,
            false,
            new ExpectationException("Image slot {$slot} does not {$state}", $this->getSession())
        );
    }

    /**
     * Check whether an image slot has unsaved edits (the badge and the Save
     * changes / Discard buttons).
     *
     * @Then /^image slot "(?P<slot_number>\d+)" should (?P<not>not )?have unsaved edits$/
     * @param int $slot the slot number, starting at 1.
     * @param string $not "not " to check there are no unsaved edits.
     */
    public function image_slot_should_have_unsaved_edits(int $slot, string $not = ''): void {
        $editor = $this->get_image_editor($slot);
        $wantunsaved = empty($not);
        $this->spin(
            function () use ($editor, $wantunsaved) {
                return $editor->find('css', '[data-region=unsavedbadge]')->isVisible() === $wantunsaved
                    && $editor->find('css', '[data-action=savechanges]')->isVisible() === $wantunsaved;
            },
            false,
            false,
            new ExpectationException("Image slot {$slot} should {$not}have unsaved edits", $this->getSession())
        );
    }

    /**
     * Check whether an image slot is in crop mode.
     *
     * @Then /^image slot "(?P<slot_number>\d+)" should (?P<not>not )?be in crop mode$/
     * @param int $slot the slot number, starting at 1.
     * @param string $not "not " to check it is not in crop mode.
     */
    public function image_slot_should_be_in_crop_mode(int $slot, string $not = ''): void {
        $editor = $this->get_image_editor($slot);
        $wantcrop = empty($not);
        $this->spin(
            function () use ($editor, $wantcrop) {
                return $editor->hasClass('cropping') === $wantcrop
                    && $editor->find('css', '[data-region=cropactions]')->isVisible() === $wantcrop;
            },
            false,
            false,
            new ExpectationException("Image slot {$slot} should {$not}be in crop mode", $this->getSession())
        );
    }

    // End of image editor steps.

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
