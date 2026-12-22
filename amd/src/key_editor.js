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
 * Drawing area on the editing form. It writes right structures, arrows, starting drawings and typical mistakes into the
 * definition.
 *
 * @module     qtype_unichem/key_editor
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString, getStrings} from 'core/str';
import {init as initCanvas} from 'qtype_unichem/canvas';

/** @type {string} Name of the drawing that students start from, as in the definition. */
const INITIAL = 'initial_canvas';

/** @type {Object<string, string>} Part of the definition with the drawings, by mode. */
const PARTS = {structure: 'drawing', mechanism: 'steps', spectroscopy: 'spectra'};

/**
 * Connects the drawing area with the definition.
 */
class KeyEditor {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/key_editor.
     * @param {Canvas} canvas Drawing area.
     * @param {string[]} texts Names of the drawings, see {@see init}.
     */
    constructor(root, canvas, texts) {
        this.root = root;
        this.texts = texts;
        this.canvas = canvas;
        this.definition = root.closest('form').querySelector('[name="definition"]');
        this.target = root.querySelector('.uch-target');
        this.source = root.querySelector('.uch-source');
        this.error = root.querySelector('.uch-error');
        this.isWriting = false;
        this.requests = 0;
        this.slots = [];

        canvas.input.addEventListener('change', () => this.write());
        this.definition.addEventListener('change', () => this.isWriting || this.read());
        this.target.addEventListener('change', () => this.read());
        root.querySelector('.uch-read').addEventListener('click', () => this.importText());
        root.querySelectorAll('.uch-example').forEach((button) =>
            button.addEventListener('click', () => this.useExample(button.dataset.uchExample)));
        root.querySelector('.uch-file').addEventListener('change', (event) => this.readFile(event.target));
        this.read();
    }

    /**
     * The definition.
     *
     * @returns {Object|null} Null if there is nothing to draw or import.
     */
    parse() {
        try {
            const data = JSON.parse(this.definition.value);
            return PARTS[data?.mode] ? data : null;
        } catch (error) {
            return null;
        }
    }

    /**
     * Drawings of an item that can be changed here.
     *
     * @param {Object} item Drawing or step in the definition.
     * @param {Array} path Keys that lead to the item.
     * @param {string} prefix Text before the names.
     * @returns {Object[]} Each with name and path.
     */
    getSlots(item, path, prefix) {
        const [right, initial, mistake] = this.texts;
        const slots = [{name: prefix + right, path: [...path, 'structures', 0]}];
        if (item?.task !== 'arrows') {
            slots.push({name: prefix + initial, path: [...path, INITIAL]});
        }
        const mistakes = Array.isArray(item?.misconceptions) ? item.misconceptions : [];
        mistakes.forEach((data, index) => slots.push({
            name: prefix + mistake.replace('{code}', data?.code ?? index + 1),
            path: [...path, 'misconceptions', index, 'structure'],
        }));
        return slots;
    }

    /**
     * List the drawings of the definition.
     *
     * @param {Object} data Definition.
     */
    listSlots(data) {
        const part = data[PARTS[data.mode]];
        const items = Array.isArray(part) ? part : [];
        const [, , , step, spectrum] = this.texts;
        if (data.mode === 'mechanism') {
            this.slots = items.flatMap((item, index) =>
                this.getSlots(item, ['steps', index], step.replace('{number}', index + 1) + ': '));
        } else {
            this.slots = data.drawing || data.mode === 'structure' ? this.getSlots(data.drawing, ['drawing'], '') : [];
        }
        if (data.mode === 'spectroscopy') {
            this.slots.push(...items.map((item, index) =>
                ({name: spectrum.replace('{number}', index + 1), path: ['spectra', index, 'structure']})));
        }
        ['.uch-target-choice', '.uch-target-canvas'].forEach((name) => {
            this.root.querySelector(name).hidden = !this.slots.length;
        });
        const chosen = this.target.value;
        this.target.replaceChildren(...this.slots.map(({name, path}) => new Option(name, path.join(' '))));
        if (this.slots.some(({path}) => path.join(' ') === chosen)) {
            this.target.value = chosen;
        }
    }

    /**
     * Keys that lead to the chosen drawing.
     *
     * @returns {Array} Empty if there is none.
     */
    getPath() {
        return this.slots[this.target.selectedIndex]?.path ?? [];
    }

    /**
     * Show the chosen drawing of the definition.
     *
     * @returns {Promise<void>}
     */
    async read() {
        const data = this.parse();
        this.root.querySelector('.uch-editor').hidden = !data;
        this.root.querySelectorAll('.uch-example').forEach((button) => {
            button.hidden = button.dataset.uchMode === data?.mode;
        });
        this.showError('');
        if (!data) {
            return;
        }
        this.listSlots(data);
        this.canvas.allowArrows(data.mode === 'mechanism');
        this.canvas.showNumbers(data.mode === 'spectroscopy');
        const value = this.getPath().reduce((item, key) => item?.[key], data);
        this.load('');
        if (typeof value === 'string' && value.includes('{{')) {
            this.showError(this.texts[6]);
        } else if (value && typeof value === 'string') {
            await this.fetch(value);
        } else if (value) {
            this.load(JSON.stringify(value));
        }
    }

    /**
     * Show a drawing without writing it into the definition.
     *
     * @param {string} json Drawing.
     */
    load(json) {
        this.canvas.input.value = json;
        this.canvas.load(json);
    }

    /**
     * Write the drawing into the definition.
     */
    write() {
        const data = this.parse();
        const path = this.getPath();
        if (!data || !path.length) {
            return;
        }
        const drawing = JSON.parse(this.canvas.input.value);
        const last = path[path.length - 1];
        const parent = path.slice(0, -1).reduce((item, key) => {
            item[key] = item[key] ?? (key === 'structures' ? [] : {});
            return item[key];
        }, data);
        // Both are optional. The structure of a typical mistake is not.
        const isOptional = last === INITIAL || path[0] === 'spectra';
        if (isOptional && !drawing.atoms.length) {
            delete parent[last];
        } else {
            parent[last] = drawing;
        }
        this.setDefinition(JSON.stringify(data, null, 4));
    }

    /**
     * Change the definition and tell the form.
     *
     * @param {string} text Definition.
     */
    setDefinition(text) {
        this.isWriting = true;
        this.definition.value = text;
        this.definition.dispatchEvent(new Event('change', {bubbles: true}));
        this.isWriting = false;
    }

    /**
     * Have the server draw a structure.
     *
     * @param {string} text SMILES or contents of a MOL file.
     * @returns {Promise<boolean>} Whether it worked.
     */
    async fetch(text) {
        const pending = new Pending('qtype_unichem/key_editor');
        this.requests++;
        const request = this.requests;
        try {
            const args = {contextid: Number(this.root.dataset.uchContext), text};
            const result = await Ajax.call([{methodname: 'qtype_unichem_read_structure', args}])[0];
            if (request !== this.requests) {
                return false;
            }
            this.showError(result.error);
            if (!result.error) {
                this.load(result.drawing);
            }
            return !result.error;
        } catch (error) {
            Notification.exception(error);
            return false;
        } finally {
            pending.resolve();
        }
    }

    /**
     * Use the text that was typed or pasted.
     *
     * @returns {Promise<void>}
     */
    async importText() {
        if (this.source.value.trim().startsWith('##')) {
            await this.importSpectrum(this.source.value);
        } else if (this.source.value.trim() && await this.fetch(this.source.value)) {
            this.canvas.setValue(this.canvas.structure.toJson());
        }
    }

    /**
     * Have the server read a spectrum and add it to the definition.
     *
     * @param {string} text Contents of a JCAMP-DX file.
     * @returns {Promise<void>}
     */
    async importSpectrum(text) {
        const pending = new Pending('qtype_unichem/key_editor');
        try {
            const args = {contextid: Number(this.root.dataset.uchContext), text};
            const result = await Ajax.call([{methodname: 'qtype_unichem_read_spectrum', args}])[0];
            const data = this.parse();
            if (result.error || data?.mode !== 'spectroscopy') {
                this.showError(result.error || this.texts[5]);
                return;
            }
            data.spectra = [...(Array.isArray(data.spectra) ? data.spectra : []), JSON.parse(result.spectrum)];
            this.source.value = '';
            this.setDefinition(JSON.stringify(data, null, 4));
            await this.read();
        } catch (error) {
            Notification.exception(error);
        } finally {
            pending.resolve();
        }
    }

    /**
     * Read a file of the user.
     *
     * @param {HTMLInputElement} input File field.
     * @returns {Promise<void>}
     */
    async readFile(input) {
        if (input.files.length) {
            this.source.value = await input.files[0].text();
            input.value = '';
            await this.importText();
        }
    }

    /**
     * Replace the definition with an example.
     *
     * @param {string} example Definition.
     * @returns {Promise<void>}
     */
    async useExample(example) {
        const texts = ['replacetitle', 'replacedefinition', 'replace'].map((name) => getString(name, 'qtype_unichem'));
        try {
            await Notification.saveCancelPromise(...await Promise.all(texts));
        } catch (error) {
            return;
        }
        this.setDefinition(example);
        // Rules for random variants belong to the task that was replaced.
        const rules = this.root.closest('form').querySelector('[name="procedural"]');
        if (rules) {
            rules.value = '';
        }
        await this.read();
    }

    /**
     * Show what is wrong with an imported structure.
     *
     * @param {string} text Text, empty to remove it.
     */
    showError(text) {
        this.error.textContent = text;
        this.error.hidden = !text;
    }
}

/**
 * Start the editor.
 *
 * @param {string} id Id of the element.
 * @param {string} canvasid Id of the drawing area.
 * @returns {Promise<void>}
 */
export const init = async(id, canvasid) => {
    const root = document.getElementById(id);
    const canvas = await initCanvas(canvasid);
    // The numbers and codes are put in later, so that the texts are requested only once.
    const texts = await getStrings([
        {key: 'rightdrawing', component: 'qtype_unichem'},
        {key: 'startingdrawing', component: 'qtype_unichem'},
        {key: 'misconception', component: 'qtype_unichem', param: '{code}'},
        {key: 'stepnumber', component: 'qtype_unichem', param: '{number}'},
        {key: 'spectrumstructure', component: 'qtype_unichem', param: '{number}'},
        {key: 'spectrumneedsmode', component: 'qtype_unichem'},
        {key: 'drawingplaceholder', component: 'qtype_unichem'},
    ]);
    if (root && canvas) {
        new KeyEditor(root, canvas, texts);
    }
};
