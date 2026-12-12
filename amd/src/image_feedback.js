/**
 * This file is part of Moodle - http://moodle.org/
 *
 * Moodle is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Moodle is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
 *
 * @copyright 2021 Bas Brands
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


/**
 * Keeps the per-image feedback boxes in the edit form compact.
 *
 * Each feedback box starts collapsed unless it has text, and a "Feedback"
 * toggle is added to the row with the label and "Is correct". The
 * placeholder says whether to explain why the image is right or wrong.
 * Without JavaScript, the boxes are simply always shown.
 *
 * @module     qtype_imageselect/image_feedback
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';

const SELECTORS = {
    FEEDBACK: 'textarea[name^="imagefeedback["]',
};

/**
 * Show whether a slot's feedback box is open, and whether it has text.
 *
 * @param {HTMLButtonElement} toggle the toggle button.
 * @param {HTMLElement} row the feedback box's form row.
 * @param {HTMLTextAreaElement} textarea the feedback box.
 */
const updateToggle = (toggle, row, textarea) => {
    toggle.setAttribute('aria-expanded', row.hidden ? 'false' : 'true');
    const hasText = textarea.value.trim() !== '';
    toggle.classList.toggle('has-feedback', hasText);
    // A filled icon once the image has feedback.
    const icon = toggle.querySelector('.icon');
    icon.classList.toggle('fa-solid', hasText);
    icon.classList.toggle('fa-regular', !hasText);
    toggle.querySelector('.imageselect-feedbackstatus').hidden = !hasText;
};

/**
 * Set up the feedback box for one image slot.
 *
 * @param {HTMLTextAreaElement} textarea the feedback box.
 * @param {Object} strings the strings, by key.
 */
const setupSlot = (textarea, strings) => {
    const index = textarea.name.match(/\[(\d+)\]/)[1];
    const row = textarea.closest('.fitem');
    const detailsrow = document.getElementById(`fgroup_id_imagedetails_${index}`);
    const correct = document.getElementById(`id_fraction_${index}`);
    if (!row || !detailsrow || !row.id) {
        return;
    }

    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'btn btn-link btn-sm imageselect-feedbacktoggle';
    toggle.setAttribute('aria-controls', row.id);
    toggle.innerHTML = '<i class="icon fa-regular fa-comment fa-fw" aria-hidden="true"></i>';
    toggle.append(strings.imagefeedback);
    const status = document.createElement('span');
    status.className = 'imageselect-feedbackstatus visually-hidden';
    status.textContent = ` (${strings.imagefeedbackadded})`;
    toggle.append(status);
    (detailsrow.querySelector('.felement') ?? detailsrow).append(toggle);

    row.classList.add('imageselect-feedbackrow');
    row.hidden = textarea.value.trim() === '';
    updateToggle(toggle, row, textarea);

    toggle.addEventListener('click', () => {
        row.hidden = !row.hidden;
        updateToggle(toggle, row, textarea);
        if (!row.hidden) {
            textarea.focus();
        }
    });
    textarea.addEventListener('input', () => updateToggle(toggle, row, textarea));

    const setPlaceholder = () => {
        textarea.placeholder = correct?.checked ? strings.imagefeedbackright : strings.imagefeedbackwrong;
    };
    setPlaceholder();
    correct?.addEventListener('change', setPlaceholder);
};

/**
 * Set up the feedback boxes in the question edit form.
 *
 * @param {string} formid the id of the edit form.
 */
export const init = async(formid) => {
    const form = document.getElementById(formid);
    if (!form) {
        return;
    }
    const keys = ['imagefeedback', 'imagefeedbackadded', 'imagefeedbackright', 'imagefeedbackwrong'];
    const values = await getStrings(keys.map((key) => ({key, component: 'qtype_imageselect'})));
    const strings = Object.fromEntries(keys.map((key, i) => [key, values[i]]));
    form.querySelectorAll(SELECTORS.FEEDBACK).forEach((textarea) => setupSlot(textarea, strings));
};
