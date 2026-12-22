// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Random variants on the editing form: examples, and a look at some variants before saving.
 *
 * @module     qtype_unichem/variants
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString} from 'core/str';
import Templates from 'core/templates';

/**
 * Change a field of the form and tell the other parts of the page.
 *
 * @param {HTMLTextAreaElement} field Field.
 * @param {string} value New value.
 */
const setField = (field, value) => {
    field.value = value;
    field.dispatchEvent(new Event('change', {bubbles: true}));
};

/**
 * Replace the definition and the rules with an example, after asking.
 *
 * @param {HTMLElement} button Button of the example.
 * @param {HTMLTextAreaElement} definition Field of the definition.
 * @param {HTMLTextAreaElement} rules Field of the rules.
 * @returns {Promise<void>}
 */
const useExample = async(button, definition, rules) => {
    const texts = ['replacetitle', 'replacevariants', 'replace'].map((name) => getString(name, 'qtype_unichem'));
    try {
        await Notification.saveCancelPromise(...await Promise.all(texts));
    } catch (error) {
        return;
    }
    setField(definition, button.dataset.uchExample);
    setField(rules, button.dataset.uchRules);
};

/**
 * Start the tools.
 *
 * @param {string} id Id of the element.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (!root) {
        return;
    }
    const form = root.closest('form');
    const definition = form.querySelector('[name="definition"]');
    const rules = form.querySelector('[name="procedural"]');
    const list = root.querySelector('.uch-variant-list');
    const more = root.querySelector('.uch-variant-more');
    const nextNumber = () => Number(list.querySelector('.uch-variants-shown')?.dataset.uchNext ?? 1);
    let requests = 0;

    const show = async(first) => {
        const pending = new Pending('qtype_unichem/variants');
        requests++;
        const request = requests;
        list.setAttribute('aria-busy', 'true');
        try {
            const args = {definition: definition.value, procedural: rules.value, first};
            // The promise of the fragment has two results, so it cannot be awaited.
            await new Promise((resolve, reject) => {
                Fragment.loadFragment('qtype_unichem', 'variants', Number(root.dataset.uchContext), args).then((html, js) => {
                    if (request === requests) {
                        Templates.replaceNodeContents(list, html, js);
                        // The first variants come next only after the last ones, so there is nothing more if they are shown now.
                        more.hidden = !list.querySelector('.uch-variant') || nextNumber() === first;
                    }
                    resolve();
                    return html;
                }).catch(reject);
            });
        } catch (error) {
            Notification.exception(error);
        } finally {
            if (request === requests) {
                list.removeAttribute('aria-busy');
            }
            pending.resolve();
        }
    };

    root.querySelector('.uch-variant-show').addEventListener('click', () => show(1));
    more.addEventListener('click', () => show(nextNumber()));
    root.querySelectorAll('.uch-variant-example').forEach((button) =>
        button.addEventListener('click', () => useExample(button, definition, rules)));
};
