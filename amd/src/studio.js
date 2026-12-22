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
 * Visual editor for tasks on the editing form, with a library of templates, a check and a preview.
 *
 * @module     qtype_unichem/studio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Fragment from 'core/fragment';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getStrings} from 'core/str';
import Templates from 'core/templates';
import {fill, make, makeButton} from 'qtype_unichem/studio_dom';
import {Fields} from 'qtype_unichem/studio_fields';

/** @type {number} Time without a change in ms after which the task is checked. */
const CHECK_DELAY = 600;

/** @type {number} Largest number of changes that can be undone. */
const MAX_UNDO = 50;

/** @type {string[]} Texts without a parameter. */
const PLAIN = [
    'choose', 'librarynone', 'replace', 'replacedefinition', 'replacetitle', 'studio_cells', 'studioaddcolumn', 'studioaddrow',
    'studioaddstructure', 'studiocolumn', 'studiodown', 'studiodraw', 'studiogiven', 'studioligands',
    'studiolines', 'studionotset', 'studionumbers', 'studioproblems', 'studioready', 'studioremove', 'studioremoveparts',
    'studiorow', 'studiotable', 'studiounreadable', 'studioup',
];

/** @type {string[]} Texts with a parameter. */
const FILLED = [
    'studioaddentry', 'studiodrawn', 'studiodrawname', 'studionameof', 'studioremovename', 'studiorightstructure', 'studiotrace',
    'studioweightof',
];

/**
 * The visual editor. The field with the definition stays the only thing that is saved.
 */
class Studio {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/studio.
     * @param {Object<string, string>} texts Texts by name.
     */
    constructor(root, texts) {
        this.root = root;
        this.texts = texts;
        this.schema = JSON.parse(root.dataset.uchSchema);
        this.form = root.closest('form');
        this.definition = this.form.querySelector('[name="definition"]');
        this.rules = this.form.querySelector('[name="procedural"]');
        this.mode = root.querySelector('.uch-mode');
        this.parts = root.querySelector('.uch-studio-parts');
        this.fields = new Fields(root.id, this.schema.sites, texts, (path) => this.draw(path));
        this.undoable = [];
        this.last = this.definition.value;
        this.initial = this.last;
        this.isWriting = false;
        this.checks = 0;

        this.listen();
        root.hidden = false;
        const hasProblem = this.definition.classList.contains('is-invalid');
        this.showJson(hasProblem);
        this.read();
        if (root.dataset.uchNew && !hasProblem) {
            this.toggle('library', true);
        }
    }

    /**
     * React to the user and to other tools of the form.
     */
    listen() {
        this.definition.addEventListener('change', () => this.isWriting || this.read());
        this.rules?.addEventListener('change', () => this.checkSoon());
        this.mode.addEventListener('change', () => this.changeMode());
        // Enter would send the form.
        this.root.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && event.target.tagName === 'INPUT') {
                event.preventDefault();
                if (event.target.type === 'text') {
                    event.target.dispatchEvent(new Event('change'));
                }
            }
        });
        const actions = {
            library: () => this.toggle('library'),
            undo: () => this.undo(),
            preview: () => this.togglePreview(),
            json: () => this.showJson(this.getButton('json').getAttribute('aria-pressed') !== 'true'),
        };
        Object.entries(actions).forEach(([name, action]) => this.getButton(name).addEventListener('click', action));
        this.root.querySelectorAll('.uch-search, .uch-filter').forEach((control) =>
            control.addEventListener('input', () => this.filter()));
        this.root.querySelectorAll('.uch-entry').forEach((button) =>
            button.addEventListener('click', () => this.useEntry(button.dataset.uchEntry)));
    }

    /**
     * A button of the toolbar.
     *
     * @param {string} name What it does.
     * @returns {HTMLButtonElement}
     */
    getButton(name) {
        return this.root.querySelector(`[data-uch-do="${name}"]`);
    }

    /**
     * Show or hide the section of a button.
     *
     * @param {string} name What the button does.
     * @param {boolean|null} isShown Whether to show it, null for a change.
     * @returns {boolean} Whether it is shown now.
     */
    toggle(name, isShown = null) {
        const button = this.getButton(name);
        const section = document.getElementById(button.getAttribute('aria-controls'));
        section.hidden = !(isShown ?? section.hidden);
        button.setAttribute('aria-expanded', String(!section.hidden));
        return !section.hidden;
    }

    /**
     * Show or hide the definition as JSON.
     *
     * @param {boolean} isShown Whether to show it.
     */
    showJson(isShown) {
        const item = this.definition.closest('.fitem') ?? this.definition;
        item.hidden = !isShown;
        item.classList.toggle('uch-hidden', !isShown);
        this.getButton('json').setAttribute('aria-pressed', String(isShown));
    }

    /**
     * Read the definition from its field and show it.
     */
    read() {
        if (this.definition.value !== this.last) {
            this.remember(this.last);
            this.last = this.definition.value;
        }
        try {
            const data = JSON.parse(this.definition.value);
            this.data = this.schema.modes[data?.mode] ? data : null;
        } catch (error) {
            this.data = null;
        }
        this.render();
        this.checkSoon();
    }

    /**
     * Keep a definition to come back to.
     *
     * @param {string} text Definition.
     */
    remember(text) {
        this.undoable.push(text);
        this.undoable.splice(0, this.undoable.length - MAX_UNDO);
        this.getButton('undo').disabled = false;
    }

    /**
     * Go back by one change.
     */
    undo() {
        const text = this.undoable.pop();
        if (text !== undefined) {
            this.store(text);
            this.last = text;
            this.read();
        }
        this.getButton('undo').disabled = !this.undoable.length;
    }

    /**
     * Write the definition into its field and tell the other tools of the form.
     *
     * @param {string} text Definition.
     */
    store(text) {
        this.isWriting = true;
        this.definition.value = text;
        this.definition.dispatchEvent(new Event('change', {bubbles: true}));
        this.isWriting = false;
    }

    /**
     * Change the definition.
     *
     * @param {Function} edit Changes the data.
     * @param {boolean} isNew Whether there are other fields afterwards.
     * @param {string|null} focus Id of the element that gets the focus then, null for the one that has it.
     */
    change(edit, isNew = false, focus = null) {
        edit();
        if (isNew) {
            Object.keys(this.data).filter((key) => this.schema.parts[key]).forEach((key) =>
                this.fields.prune([this.schema.parts[key].field], this.data, [this.data[key]]));
        }
        const text = JSON.stringify(this.data, null, 4);
        if (text !== this.last) {
            this.remember(this.last);
            this.last = text;
            this.store(text);
            this.checkSoon();
        }
        if (isNew) {
            this.render(focus);
        }
    }

    /**
     * Show the parts of the task.
     *
     * @param {string|null} focus Id of the element that gets the focus, null for the one that has it.
     */
    render(focus = null) {
        const id = focus ?? (this.root.contains(document.activeElement) ? document.activeElement.id : '');
        const add = this.root.querySelector('.uch-studio-add');
        this.mode.disabled = !this.data;
        if (!this.data) {
            this.parts.replaceChildren(make('div', {'class': 'alert alert-warning'}, this.texts.studiounreadable));
            add.replaceChildren();
            return;
        }
        this.mode.value = this.data.mode;
        const names = this.schema.modes[this.data.mode].parts;
        const reaction = {kind: 'text', key: 'reaction_display', label: this.schema.reaction};
        const context = {path: [], scopes: [this.data], change: (...args) => this.change(...args)};
        this.parts.replaceChildren(
            this.fields.render(reaction, this.data, context),
            ...names.filter((name) => name in this.data).map((name) => this.renderPart(name, context))
        );
        add.replaceChildren(...names.filter((name) => !(name in this.data)).map((name) => {
            const {field, start} = this.schema.parts[name];
            const action = () => this.change(() => {
                this.data[name] = structuredClone(start);
            }, true, `${this.root.id}-part-${name}`);
            return makeButton(fill(this.texts.studioaddentry, {a: field.label}), action);
        }));
        if (id) {
            document.getElementById(id)?.focus();
        }
    }

    /**
     * Build a part of the task.
     *
     * @param {string} name Key of the part.
     * @param {Object} context Context of its field.
     * @returns {HTMLElement}
     */
    renderPart(name, context) {
        const {field} = this.schema.parts[name];
        const value = this.data[name];
        const id = `${this.root.id}-part-${name}`;
        const inner = {...context, scopes: [value]};
        const contents = field.kind === 'group'
            ? this.fields.renderAll(field.fields, value, {...inner, path: [name]}) : this.fields.render(field, this.data, inner);
        const remove = () => this.change(() => delete this.data[name], true, this.mode.id);
        return make(
            'section', {'class': 'uch-studio-part', 'aria-labelledby': id},
            make(
                'div', {'class': 'uch-studio-header'},
                make('h4', {id, tabindex: '-1'}, field.label),
                makeButton(this.texts.studioremove, remove, {
                    'class': 'btn btn-outline-danger btn-sm', 'aria-label': fill(this.texts.studioremovename, {a: field.label}),
                })
            ),
            contents
        );
    }

    /**
     * Change to the chosen mode. Parts that it does not have are removed, after asking.
     *
     * @returns {Promise<void>}
     */
    async changeMode() {
        const {parts} = this.schema.modes[this.mode.value];
        const lost = Object.keys(this.data).filter((key) => this.schema.parts[key] && !parts.includes(key));
        if (lost.length && !await this.confirm(this.texts.studioremoveparts)) {
            this.mode.value = this.data.mode;
            return;
        }
        this.change(() => {
            this.data.mode = this.mode.value;
            lost.forEach((key) => delete this.data[key]);
            if (!parts.some((key) => key in this.data)) {
                this.data[parts[0]] = structuredClone(this.schema.parts[parts[0]].start);
            }
        }, true, this.mode.id);
    }

    /**
     * Ask before something is replaced.
     *
     * @param {string} question Question.
     * @returns {Promise<boolean>}
     */
    async confirm(question) {
        try {
            await Notification.saveCancelPromise(this.texts.replacetitle, question, this.texts.replace);
            return true;
        } catch (error) {
            return false;
        }
    }

    /**
     * Open the drawing area for a structure.
     *
     * @param {Array} path Keys that lead to the structure.
     */
    draw(path) {
        const target = this.form.querySelector('.uch-target');
        target.value = path.join(' ');
        target.dispatchEvent(new Event('change', {bubbles: true}));
        const area = this.form.querySelector('.uch-target-canvas .uch-area');
        area.scrollIntoView({block: 'center'});
        area.focus({preventScroll: true});
    }

    /**
     * Show the templates that fit the search.
     */
    filter() {
        const words = this.root.querySelector('.uch-search').value.toLowerCase().split(/\s+/).filter(Boolean);
        const mode = this.root.querySelector('.uch-filter').value;
        const shown = [...this.root.querySelectorAll('.uch-entries > li')].filter((item) => {
            const text = item.textContent.toLowerCase();
            item.hidden = (mode && item.dataset.uchMode !== mode) || !words.every((word) => text.includes(word));
            return !item.hidden;
        });
        this.root.querySelector('.uch-noentry').textContent = shown.length ? '' : this.texts.librarynone;
    }

    /**
     * Start from a template. A task that the author has worked on is replaced only after asking.
     *
     * @param {string} name Name of the template.
     * @returns {Promise<void>}
     */
    async useEntry(name) {
        const isTouched = !this.root.dataset.uchNew || this.definition.value !== this.initial || Boolean(this.rules?.value.trim());
        if (isTouched && !await this.confirm(this.texts.replacedefinition)) {
            return;
        }
        const pending = new Pending('qtype_unichem/studio');
        try {
            const args = {contextid: Number(this.root.dataset.uchContext), name};
            const result = await Ajax.call([{methodname: 'qtype_unichem_read_template', args}])[0];
            if (this.rules) {
                this.rules.value = result.procedural;
                this.rules.dispatchEvent(new Event('change', {bubbles: true}));
            }
            this.store(result.definition);
            this.read();
            this.initial = this.definition.value;
            this.toggle('library', false);
            this.mode.focus();
        } catch (error) {
            Notification.exception(error);
        } finally {
            pending.resolve();
        }
    }

    /**
     * Check the task when the author pauses.
     */
    checkSoon() {
        this.checks++;
        const number = this.checks;
        const pending = new Pending('qtype_unichem/studio');
        setTimeout(async() => {
            if (number === this.checks) {
                await this.check(number);
            }
            pending.resolve();
        }, CHECK_DELAY);
    }

    /**
     * Have the server check the task and show its problems.
     *
     * @param {number} number Number of this check.
     * @returns {Promise<void>}
     */
    async check(number) {
        const place = this.root.querySelector('.uch-check');
        try {
            const args = {
                contextid: Number(this.root.dataset.uchContext), definition: this.definition.value,
                procedural: this.rules?.value ?? '',
            };
            const {errors} = await Ajax.call([{methodname: 'qtype_unichem_check_definition', args}])[0];
            if (number !== this.checks) {
                return;
            }
            place.replaceChildren(errors.length ? make(
                'div', {'class': 'alert alert-warning'},
                make('strong', {}, this.texts.studioproblems),
                make('ul', {}, ...errors.map((error) => make('li', {}, error)))
            ) : make('div', {'class': 'alert alert-success'}, this.texts.studioready));
            if (!document.getElementById(this.getButton('preview').getAttribute('aria-controls')).hidden) {
                await this.preview();
            }
        } catch (error) {
            // The check only helps. Everything is checked again when the question is saved.
            place.replaceChildren();
        }
    }

    /**
     * Show or hide the preview.
     *
     * @returns {Promise<void>}
     */
    async togglePreview() {
        if (this.toggle('preview')) {
            await this.preview();
        }
    }

    /**
     * Show the task as students see it.
     *
     * @returns {Promise<void>}
     */
    async preview() {
        const pending = new Pending('qtype_unichem/studio');
        const place = this.root.querySelector('.uch-studio-preview');
        const args = {definition: this.definition.value, procedural: this.rules?.value ?? ''};
        try {
            // The promise of the fragment has two results, so it cannot be awaited.
            await new Promise((resolve, reject) => {
                Fragment.loadFragment('qtype_unichem', 'preview', Number(this.root.dataset.uchContext), args).then((html, js) => {
                    Templates.replaceNodeContents(place, html, js);
                    resolve();
                    return html;
                }).catch(reject);
            });
        } catch (error) {
            Notification.exception(error);
        } finally {
            pending.resolve();
        }
    }
}

/**
 * Start the editor.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<void>}
 */
export const init = async(id) => {
    const root = document.getElementById(id);
    if (!root) {
        return;
    }
    const pending = new Pending('qtype_unichem/studio');
    const names = [...PLAIN, ...FILLED];
    // The parameters are put in later, so that the texts are requested only once.
    const texts = await getStrings(names.map((key) => ({key, component: 'qtype_unichem', param: '{a}'})));
    new Studio(root, Object.fromEntries(names.map((name, index) => [name, texts[index]])));
    pending.resolve();
};
