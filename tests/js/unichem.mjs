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
 * Pages with chemistry questions for the tests.
 *
 * The contents of tasks.json are what the renderer passes to the templates for the questions of the test helper
 * (tests/helper.php). The templates are the real ones.
 *
 * @module     qtype_unichem/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {readFileSync} from 'node:fs';
import {load, page, seen, send, server, settle, stub, template} from './kit/moodle.mjs';

export const TASKS = JSON.parse(readFileSync(new URL('tasks.json', import.meta.url), 'utf8'));

/** Module that starts a part of a task, by its template. */
const STARTS = {
    'drawing_task': ['canvas', ({canvas}) => canvas.id], 'titration_task': ['titration', ({id}) => id],
    'profile_task': ['profile', ({id}) => id], 'gas_task': ['gas', ({id}) => id], 'dataset_task': ['dataset', ({id}) => id],
    'complex_task': ['complex', ({id}) => id], 'spectra_task': ['assignment', ({spectra}) => spectra[0].id],
};

/** The storage of a browser tab. Its keys are its own properties, as in a browser. */
class Storage {
    getItem(key) {
        return Object.hasOwn(this, key) ? this[key] : null;
    }
    setItem(key, value) {
        this[key] = String(value);
    }
    removeItem(key) {
        delete this[key];
    }
}

/** A database with one table, as far as the module "database" uses it. */
class Database {
    table = new Map();
    open() {
        const answer = (run) => {
            const request = {};
            queueMicrotask(() => {
                request.result = run();
                request.onsuccess?.();
            });
            return request;
        };
        const {table} = this;
        const store = {
            put: (value, key) => answer(() => void table.set(key, structuredClone(value))),
            get: (key) => answer(() => structuredClone(table.get(key))),
            delete: (key) => answer(() => void table.delete(key)),
            getAllKeys: () => answer(() => [...table.keys()]),
        };
        return answer(() => ({transaction: () => ({objectStore: () => store})}));
    }
}

/**
 * A browser. Pass the same one to several pages, and they share what the browser has kept.
 *
 * @returns {Object}
 */
export const browser = () => ({tab: new Storage(), database: new Database()});

/** Dialogue of saveCancel() as in Moodle: nobody is told when it is closed in another way. */
const saveCancel = async(title, body, save, onsave, oncancel, {triggerElement} = {}) => {
    const {default: Modal} = globalThis.stubsOfMoodle('core/modal_save_cancel');
    const modal = await Modal.create({title, body, buttons: {save}, show: true});
    modal.root.addEventListener('modal:save', onsave);
    modal.root.addEventListener('modal:cancel', oncancel);
    modal.root.addEventListener('modal:hidden', () => triggerElement?.focus());
    return modal;
};

/** Prepares a page for the modules. */
export const open = (html, {tab, database, userid = 3} = browser()) => {
    page(html);
    M.cfg.userId = userid;
    server.answers({
        'qtype_unichem_record_steps': {stopped: []},
        'qtype_unichem_check_definition': {errors: []},
    });
    // The modules write an error to the console and go on. Here it must not get lost.
    seen.errors = [];
    stub('core/log', {...globalThis.stubsOfMoodle('core/log'), error: (error) => seen.errors.push(error)});
    const usual = globalThis.stubsOfMoodle('core/notification');
    stub('core/notification', {...usual, saveCancel});
    Object.defineProperty(window, 'crypto', {configurable: true, value: globalThis.crypto});
    // The page was loaded from the server at this moment.
    const opened = Date.now();
    Object.defineProperty(window, 'performance', {configurable: true, value: {
        timeOrigin: opened, getEntriesByType: () => [{transferSize: 1000, requestStart: 0}],
    }});
    // The timers of a page must not keep the tests waiting after the last one.
    for (const name of ['setTimeout', 'setInterval']) {
        window[name] = (...all) => {
            const timer = globalThis[name](...all);
            timer.unref?.();
            return timer;
        };
    }
    window.indexedDB = database;
    window.sessionStorage = globalThis.sessionStorage = tab;
    // The drawing has the size of its view box, so a position on the screen is one in the drawing.
    globalThis.DOMPoint = class {
        constructor(x, y) {
            Object.assign(this, {x, y});
        }
        matrixTransform() {
            return this;
        }
    };
    document.querySelectorAll('svg').forEach((svg) => {
        svg.getScreenCTM = () => ({inverse: () => null});
        svg.setPointerCapture = () => undefined;
    });
};

/** The control of a question on a page. */
const control = (slot) => {
    const root = document.getElementById(`task${slot}`);
    const svg = root.querySelector('.uch-area svg, .uch-diagram');
    const field = (name) => root.querySelector(`[name="q7:${slot}_${name}"]`);
    return {
        root, field,
        area: root.querySelector('.uch-area'),
        svg,
        says: () => root.querySelector('.uch-status').textContent,
        /** Atoms of the drawing in the answer as their elements, and its bonds as the numbers of their atoms. */
        drawn() {
            const {value} = field('answer');
            if (value === '') {
                return null;
            }
            const {atoms, bonds} = JSON.parse(value);
            return [atoms.map(({element}) => element).join(''), bonds.length];
        },
        /** Presses and lets go, as a mouse or a finger does. */
        drag(from, to = from, type = 'mouse') {
            const point = ([clientX, clientY]) => ({clientX, clientY, isPrimary: true, button: 0, pointerId: 1, pointerType: type});
            send(svg, 'pointerdown', point(from));
            if (to !== from) {
                send(svg, 'pointermove', point(to));
            }
            send(svg, 'pointerup', point(to));
        },
    };
};

/**
 * Opens a page with questions.
 *
 * @param {Object[]} questions Name in tasks.json, and what differs: received, attemptid and change, which edits the data
 * @param {Object} [from] Browser
 * @returns {Promise<Object[]>}
 */
export const attempts = async(questions, from = browser()) => {
    const starts = [];
    const html = questions.map(([task, {received = null, attemptid = null, change = null} = {}], index) => {
        const slot = index + 1;
        // Each question of a page has ids and names of its own.
        const own = JSON.parse(JSON.stringify(TASKS[task]).replaceAll('q7:1_', `q7:${slot}_`).replaceAll('"uch-', `"s${slot}-uch-`));
        change?.(own[0][1]);
        starts.push(...own.filter(([name]) => STARTS[name]).map(([name, data]) => [STARTS[name][0], STARTS[name][1](data)]));
        return template('task', {
            id: `task${slot}`, reaction: '', parts: own.map(([name, data]) => template(name, data)),
            received: received && JSON.stringify({[`q7:${slot}_answer`]: received}),
            recording: attemptid && {attemptid, prefix: `q7:${slot}_`},
        });
    }).join('');
    open(`<form id="responseform">${html}</form>`, from);
    for (const [module, id] of starts) {
        await (await load(module)).init(id);
    }
    const {init} = await load('recorder');
    questions.forEach(([, {attemptid} = {}], index) => attemptid && init(`task${index + 1}`, attemptid, `q7:${index + 1}_`));
    await settle();
    return questions.map((question, index) => control(index + 1));
};

/** Opens a page with one question. */
export const attempt = async(task, more = {}, from = browser()) => (await attempts([[task, more]], from))[0];

/** The last dialogue that asks something. */
export const dialogue = () => seen.modals.at(-1);

/**
 * Hides or shows the tab.
 *
 * @param {boolean} isHidden
 */
export const hide = (isHidden) => {
    Object.defineProperty(document, 'hidden', {configurable: true, value: isHidden});
    send(document, 'visibilitychange');
};

/**
 * Opens the form of a question with its tools.
 *
 * @param {Object} definition Definition in the form
 * @returns {Promise<Object>}
 */
export const form = async(definition) => {
    const modes = Object.entries(TASKS.schema.modes).map(([value, {label}]) => ({value, text: label}));
    const html = template('studio', {
        id: 'uch-studio', contextid: 1, schema: JSON.stringify(TASKS.schema), isnew: false, modes, entries: TASKS.entries,
    }) + template('key_editor', {id: 'uch-key-editor', contextid: 1, canvas: TASKS.canvas}) + template('variant_tools', {
        id: 'uch-variants', contextid: 1, examples: [{label: 'Acids A & B', definition: '{"mode": "stoichiometry"}', rules: '{"a": 1}'}],
    });
    open(`<form><div class="fitem"><textarea name="definition"></textarea></div><textarea name="procedural"></textarea>${html}</form>`);
    const field = document.querySelector('[name="definition"]');
    field.value = JSON.stringify(definition);
    await (await load('studio')).init('uch-studio');
    await (await load('key_editor')).init('uch-key-editor', 'uch-key-canvas');
    (await load('variants')).init('uch-variants');
    await settle();
    return {
        studio: document.getElementById('uch-studio'),
        keys: document.getElementById('uch-key-editor'),
        variants: document.getElementById('uch-variants'),
        definition: field,
        saved: () => JSON.parse(field.value),
        field: (...path) => document.getElementById(['uch-studio', ...path].join('-')),
    };
};
