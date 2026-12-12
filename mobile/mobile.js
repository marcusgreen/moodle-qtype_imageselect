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
 * Renders an imageselect question in the Moodle app.
 *
 * Sent to the app by classes/output/mobile.php. It takes the question text,
 * the question audio and the image tiles from the HTML made by the web
 * renderer, so the app shows the same tiles, captions, feedback and marks.
 *
 * The app reads answers from the form, but sends a checkbox as checked or
 * not rather than its value. So each image's hidden p{no} input, which the
 * web form also submits, is kept at "on" or "off" to match its checkbox,
 * and the checkbox itself is not submitted.
 *
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

var that = this;
var result = {

    componentInit: function() {
        if (!this.question) {
            return that.CoreQuestionHelperProvider.showComponentError(that.onAbort);
        }

        var div = document.createElement('div');
        div.innerHTML = this.question.html;

        // Use the app's styles for correct and incorrect answers and icons.
        this.CoreQuestionHelperProvider.replaceCorrectnessClasses(div);
        this.CoreQuestionHelperProvider.replaceFeedbackClasses(div);
        this.CoreQuestionHelperProvider.treatCorrectnessIcons(div);

        var container = div.querySelector('.qtype_imageselect');
        var choices = div.querySelector('.imageselect-choices');
        if (!container || !choices) {
            return this.CoreQuestionHelperProvider.showComponentError(this.onAbort);
        }

        this.question.readOnly = container.classList.contains('readonly');
        this.question.text = this.CoreDomUtilsProvider.getContentsOfElement(div, '.qtext') || '';
        var audio = div.querySelector('.imageselect-audio');
        this.question.audio = audio ? audio.outerHTML : '';
        this.question.choices = choices.outerHTML;

        /**
         * Keep each image's hidden p{no} input in step with its checkbox.
         */
        this.questionRendered = function() {
            var inputs = this.componentContainer.querySelectorAll('.imageselect-input');
            inputs.forEach(function(checkbox) {
                var name = checkbox.getAttribute('name');
                if (!name) {
                    // Already set up by an earlier render.
                    return;
                }
                var hidden = checkbox.parentElement.querySelector('input[type="hidden"][name="' + name + '"]');
                checkbox.removeAttribute('name');
                if (!hidden) {
                    // Readonly: nothing is submitted.
                    return;
                }
                var sync = function() {
                    hidden.value = checkbox.checked ? 'on' : 'off';
                };
                sync();
                checkbox.addEventListener('change', sync);
            });
        };

        return true;
    }
};

/* eslint-disable-next-line */
result;
