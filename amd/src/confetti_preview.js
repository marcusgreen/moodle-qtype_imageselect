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
 * The confetti preview button on the imageselect settings page.
 *
 * @module     qtype_imageselect/confetti_preview
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {throwConfetti} from 'qtype_imageselect/confetti';

/**
 * Throw confetti with the preset and text currently in the form, saved or not.
 */
export const init = () => {
    const button = document.getElementById('qtype_imageselect_confetti_preview');
    if (!button) {
        return;
    }
    button.addEventListener('click', (e) => {
        e.preventDefault();
        throwConfetti({
            preset: document.querySelector('[name="s_qtype_imageselect_confettipreset"]')?.value,
            text: document.querySelector('[name="s_qtype_imageselect_confettitext"]')?.value,
        });
    });
};
