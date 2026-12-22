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
 * Drawing area on the editing form. It writes the right structure and the starting drawing into the definition.
 *
 * @module     qtype_unichem/key_editor
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString} from 'core/str';
import {init as initCanvas} from 'qtype_unichem/canvas';

/** @type {string} Name of the drawing that students start from, as in the definition. */
const INITIAL = 'initial_canvas';

/**
 * Connects the drawing area with the definition.
 */
class KeyEditor {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/key_editor.
     * @param {Canvas} canvas Drawing area.
     */
    constructor(root, canvas) {
        this.root = root;
        this.canvas = canvas;
        this.definition = root.closest('form').querySelector('[name="definition"]');
        this.target = root.querySelector('.uch-target');
        this.source = root.querySelector('.uch-source');
        this.error = root.querySelector('.uch-error');
        this.isWriting = false;
        this.requests = 0;

        canvas.input.addEventListener('change', () => this.write());
        this.definition.addEventListener('change', () => this.isWriting || this.read());
        this.target.addEventListener('change', () => this.read());
        root.querySelector('.uch-read').addEventListener('click', () => this.importText());
        root.querySelector('.uch-example').addEventListener('click', () => this.useExample());
        root.querySelector('.uch-file').addEventListener('change', (event) => this.readFile(event.target));
        this.read();
    }

    /**
     * The definition.
     *
     * @returns {Object|null} Null if it is not a structure to draw.
     */
    parse() {
        try {
            const data = JSON.parse(this.definition.value);
            return data?.mode === 'structure' ? data : null;
        } catch (error) {
            return null;
        }
    }

    /**
     * Show the structure of the definition.
     *
     * @returns {Promise<void>}
     */
    async read() {
        const data = this.parse();
        this.root.querySelector('.uch-editor').hidden = !data;
        this.root.querySelector('.uch-start').hidden = Boolean(data);
        this.showError('');
        if (!data) {
            return;
        }
        const value = this.target.value === 'initial' ? data.drawing?.[INITIAL] : data.drawing?.structures?.[0];
        this.load('');
        if (typeof value === 'string') {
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
        if (!data) {
            return;
        }
        const drawing = JSON.parse(this.canvas.input.value);
        const part = {structures: [], ...data.drawing};
        if (this.target.value !== 'initial') {
            part.structures = [drawing, ...part.structures.slice(1)];
        } else if (drawing.atoms.length) {
            part[INITIAL] = drawing;
        } else {
            delete part[INITIAL];
        }
        this.setDefinition(JSON.stringify({...data, drawing: part}, null, 4));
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
        if (this.source.value.trim() && await this.fetch(this.source.value)) {
            this.canvas.setValue(this.canvas.structure.toJson());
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
     * Replace the definition with an example of a structure to draw.
     *
     * @returns {Promise<void>}
     */
    async useExample() {
        const texts = ['drawstructures', 'replacedefinition', 'replace'].map((name) => getString(name, 'qtype_unichem'));
        try {
            await Notification.saveCancelPromise(...await Promise.all(texts));
        } catch (error) {
            return;
        }
        this.setDefinition(this.root.dataset.uchExample);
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
    if (root && canvas) {
        new KeyEditor(root, canvas);
    }
};
