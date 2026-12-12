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

/**
 * Generate an image with AI into an image slot of the edit form.
 *
 * The teacher describes the image and picks the slot from a dropdown. The
 * dropdown shows each slot's label as it is typed. With the core AI
 * subsystem, its AI policy is shown first if the teacher has not accepted it.
 *
 * @module     qtype_imageselect/ai_image
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import {add as addToast} from 'core/toast';
import {getString} from 'core/str';
import CustomEvents from 'core/custom_interaction_events';
import Notification from 'core/notification';
import Pending from 'core/pending';
import Policy from 'core_ai/policy';
import PolicyModal from 'core_ai/policymodal';
import {showSavedImage} from 'qtype_imageselect/imageeditor/editor';

/**
 * The image editor in a slot.
 *
 * @param {Number} index the slot index, from 0.
 * @returns {HTMLElement|null}
 */
const getSlotEditor = (index) => document.querySelector(`#id_imageitem_${index}_fieldset .imagehandler_wrapper`);

/**
 * Set up the AI image row of the form.
 *
 * @param {String} formid the id of the edit form.
 * @param {Number} contextid the context the question is in.
 * @param {String} backend the AI system: core_ai_subsystem or local_ai_manager.
 */
export const init = (formid, contextid, backend) => {
    const form = document.getElementById(formid);
    const prompt = form?.querySelector('#id_aiprompt');
    const slot = form?.querySelector('#id_aislot');
    const button = form?.querySelector('#id_aigenerate');
    if (!prompt || !slot || !button) {
        return;
    }

    // Show each slot's label after its number, kept up to date as it is typed.
    const numbers = [...slot.options].map((option) => option.textContent);
    const updateOptions = () => {
        [...slot.options].forEach((option, i) => {
            const label = form.querySelector(`#id_imagelabel_${option.value}`)?.value.trim();
            option.textContent = label ? `${numbers[i]}: ${label}` : numbers[i];
        });
    };
    updateOptions();
    form.addEventListener('input', (e) => {
        if (e.target.name?.startsWith('imagelabel[')) {
            updateOptions();
        }
    });

    const generate = async() => {
        const target = getSlotEditor(slot.value);
        if (!target) {
            return;
        }
        const pending = new Pending('qtype_imageselect/ai_image:generate');
        const label = button.textContent;
        button.disabled = true;
        button.textContent = await getString('aigenerating', 'qtype_imageselect');
        try {
            const result = await fetchMany([{
                methodname: 'qtype_imageselect_imageeditor_generate_image',
                args: {
                    contextid: contextid,
                    prompttext: prompt.value,
                    draftitemid: Number(target.getAttribute('data-draftitemid')),
                },
            }])[0];
            if (result.success) {
                showSavedImage(target, result.fileurl);
                target.scrollIntoView({block: 'nearest', behavior: 'smooth'});
                const slotname = slot.options[slot.selectedIndex].textContent;
                addToast(await getString('aigenerated', 'qtype_imageselect', slotname));
            } else {
                const fallback = await getString('aigeneratefailed', 'qtype_imageselect');
                addToast(result.error || fallback, {type: 'danger'});
            }
        } catch (error) {
            Notification.exception(error);
        } finally {
            button.disabled = false;
            button.textContent = label;
            pending.resolve();
        }
    };

    button.addEventListener('click', async(e) => {
        e.preventDefault();
        if (!prompt.value.trim()) {
            prompt.focus();
            addToast(await getString('aipromptrequired', 'qtype_imageselect'), {type: 'warning'});
            return;
        }
        // Core AI asks for its policy first. local_ai_manager has its own rules.
        if (backend === 'core_ai_subsystem' && !await Policy.getPolicyStatus(M.cfg.userId)) {
            // Generate once the policy is accepted.
            const policyModal = await PolicyModal.create();
            policyModal.getModal().on(CustomEvents.events.activate, policyModal.getActionSelector('save'), generate);
            return;
        }
        generate();
    });
};
