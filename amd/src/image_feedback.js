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
 */

/**
 * Keeps the per-image feedback boxes in the edit form compact.
 *
 * Each feedback box starts collapsed unless it has text, and a "Feedback"
 * toggle is added to the row with the label and "Is correct". For a wrong
 * image the toggle also opens its "Penalty if chosen". The placeholder says
 * whether to explain why the image is right or wrong.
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
 * Set up the feedback box, and the penalty for a wrong image, for one image slot.
 *
 * One toggle opens both. The penalty is only shown while "Is correct" is not
 * ticked, and the toggle is labelled to match.
 *
 * @param {HTMLTextAreaElement} textarea the feedback box.
 * @param {Object} strings the strings, by key.
 */
const setupSlot = (textarea, strings) => {
    const index = textarea.name.match(/\[(\d+)\]/)[1];
    const row = textarea.closest('.fitem');
    const detailsrow = document.getElementById(`fgroup_id_imagedetails_${index}`);
    const correct = document.getElementById(`id_fraction_${index}`);
    const penalty = document.getElementById(`id_imagepenalties_${index}`);
    const penaltyrow = penalty?.closest('.fitem');
    if (!row || !detailsrow || !row.id) {
        return;
    }

    const isCorrect = () => !!correct?.checked;
    const hasFeedback = () => textarea.value.trim() !== '';
    const hasPenalty = () => !!penalty && penalty.value !== '' && !isCorrect();

    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'btn btn-link btn-sm imageselect-feedbacktoggle';
    toggle.setAttribute('aria-controls', [row.id, penaltyrow?.id].filter(Boolean).join(' '));
    toggle.innerHTML = '<i class="icon fa-regular fa-comment fa-fw" aria-hidden="true"></i>';
    const label = document.createElement('span');
    toggle.append(label);
    const status = document.createElement('span');
    status.className = 'imageselect-feedbackstatus visually-hidden';
    status.textContent = ` (${strings.imagefeedbackadded})`;
    toggle.append(status);
    (detailsrow.querySelector('.felement') ?? detailsrow).append(toggle);

    row.classList.add('imageselect-feedbackrow');
    penaltyrow?.classList.add('imageselect-feedbackrow');
    let open = hasFeedback() || hasPenalty();

    const update = () => {
        row.hidden = !open;
        if (penaltyrow) {
            penaltyrow.hidden = !open || isCorrect();
        }
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        label.textContent = isCorrect() ? strings.imagefeedback : strings.imagefeedbackpenalty;
        textarea.placeholder = isCorrect() ? strings.imagefeedbackright : strings.imagefeedbackwrong;

        // A filled icon once the image has feedback or its own penalty.
        const filled = hasFeedback() || hasPenalty();
        toggle.classList.toggle('has-feedback', filled);
        const icon = toggle.querySelector('.icon');
        icon.classList.toggle('fa-solid', filled);
        icon.classList.toggle('fa-regular', !filled);
        status.hidden = !filled;
    };
    update();

    toggle.addEventListener('click', () => {
        open = !open;
        update();
        if (open) {
            textarea.focus();
        }
    });
    textarea.addEventListener('input', update);
    penalty?.addEventListener('change', update);
    correct?.addEventListener('change', update);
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
    const keys = ['imagefeedback', 'imagefeedbackadded', 'imagefeedbackpenalty', 'imagefeedbackright',
        'imagefeedbackwrong'];
    const values = await getStrings(keys.map((key) => ({key, component: 'qtype_imageselect'})));
    const strings = Object.fromEntries(keys.map((key, i) => [key, values[i]]));
    form.querySelectorAll(SELECTORS.FEEDBACK).forEach((textarea) => setupSlot(textarea, strings));
};
