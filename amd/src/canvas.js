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
 * Drawing area for structures and curved arrows, for mouse, touch and keyboard.
 *
 * The arrow keys move between atoms, bonds and curved arrows. Letters change an atom, digits add or change bonds. Every step is
 * announced to screen readers, and the drawing is kept as JSON in a hidden field.
 *
 * @module     qtype_unichem/canvas
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import Pending from 'core/pending';
import {getCurve, getCurveDistance, getCurvePlace} from 'qtype_unichem/arrows';
import {Draft, prepare} from 'qtype_unichem/draft';
import {BOND_LENGTH, MAX_ARROWS, MAX_ATOMS, Structure, getAngle, getDistance, move} from 'qtype_unichem/structure';
import {StructureView, writeCharge} from 'qtype_unichem/structure_view';
import Valences from 'qtype_unichem/valences';

/** @type {Object<string, string[]>} Texts with the values that are put in. */
const TEXTS = {
    announcearrow: ['type', 'from', 'to'],
    announcearrowstart: ['from'],
    announceatom: ['number', 'element', 'hydrogens', 'charge', 'neighbours'],
    announcebond: ['from', 'to', 'type'],
    announceempty: [],
    announcejoin: ['number'],
    announceremoved: [],
    announcetoomany: [],
    announcetoolarge: ['max'],
    announcetoomanyarrows: ['max'],
    arrowfull: [],
    arrowhalf: [],
    bondname: ['from', 'to'],
    bondsingle: [],
    bonddouble: [],
    bondtriple: [],
    bondwedge: [],
    bonddash: [],
    bondeither: [],
    draftrestored: [],
    none: [],
};

/** @type {Object<string, Array>} Order and mark of a bond by the last part of the tool. */
const BONDS = {'1': [1, ''], '2': [2, ''], '3': [3, ''], wedge: [1, 'wedge'], dash: [1, 'dash']};

/** @type {Object<string, string>} Tools by key. */
const TOOL_KEYS = {
    '1': 'bond:1', '2': 'bond:2', '3': 'bond:3', Enter: 'bond:1', w: 'bond:wedge', d: 'bond:dash',
    c: 'element:C', n: 'element:N', o: 'element:O', s: 'element:S', p: 'element:P', f: 'element:F', i: 'element:I',
    b: 'element:B', h: 'element:H', l: 'element:Cl', r: 'element:Br',
    a: 'ring:6a', '6': 'ring:6', '5': 'ring:5',
    m: 'arrow:full', k: 'arrow:half',
    '+': 'charge:1', '-': 'charge:-1', Delete: 'erase:', Backspace: 'erase:',
};

/** @type {Object<string, number[]>} Directions of the arrow keys. */
const ARROWS = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]};

/** @type {number} How far a finger or mouse moves before it drags. */
const DRAG_START = 6;

/** @type {number} How close to an atom counts as the atom. */
const ATOM_REACH = 15;

/** @type {number} How close to a bond counts as the bond. */
const BOND_REACH = 9;

/** @type {number} How close to a curved arrow counts as the arrow. */
const ARROW_REACH = 8;

/** @type {number} Largest number of steps that can be undone. */
const MAX_HISTORY = 200;

/**
 * Distance of a place from a bond.
 *
 * @param {Object} place Place.
 * @param {Object} bond Bond.
 * @returns {number}
 */
const getBondDistance = (place, bond) => {
    const {from, to} = bond;
    const [x, y] = [to.x - from.x, to.y - from.y];
    const share = ((place.x - from.x) * x + (place.y - from.y) * y) / (x * x + y * y || 1);
    const near = Math.min(0.9, Math.max(0.1, share));
    return getDistance(place, {x: from.x + near * x, y: from.y + near * y});
};

/**
 * A drawing area with its tools.
 */
export class Canvas {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/canvas.
     * @param {Object<string, string>} texts Texts with placeholders such as {number}.
     */
    constructor(root, texts) {
        this.root = root;
        this.texts = texts;
        this.config = JSON.parse(root.dataset.uchConfig);
        this.area = root.querySelector('.uch-area');
        this.svg = this.area.querySelector('svg');
        this.input = root.querySelector('input[type="hidden"]');
        this.status = root.querySelector('.uch-status');
        this.valences = new Valences(this.config.elements);
        this.view = new StructureView(this.svg, this.valences, this.config.warn);
        this.view.hasNumbers = this.config.numbers;
        this.view.highlights = this.config.highlights ?? [];
        this.tool = this.config.locked ? 'arrow:full' : 'bond:1';
        this.focus = null;
        this.partner = null;
        this.drag = null;
        this.preview = null;
        this.draft = null;
        this.onChoice = null;

        let value = this.input.value;
        if (this.input.name) {
            value = this.openDraft(value);
        }
        this.load(value || this.config.initial);
        this.area.addEventListener('keydown', (event) => this.handleKey(event));
        this.area.addEventListener('focus', () => this.handleFocus());
        this.area.addEventListener('blur', () => this.show());
        if (!this.config.readonly) {
            this.listen();
        }
    }

    /**
     * Listen to the mouse, fingers and the tools.
     */
    listen() {
        this.svg.addEventListener('pointerdown', (event) => this.startDrag(event));
        this.svg.addEventListener('pointermove', (event) => this.moveDrag(event));
        this.svg.addEventListener('pointerup', (event) => this.endDrag(event));
        this.svg.addEventListener('pointercancel', () => this.cancelDrag());
        const toolbar = this.root.querySelector('[role="toolbar"]');
        toolbar.addEventListener('click', (event) => {
            const button = event.target.closest('button');
            if (button) {
                this.handleButton(button);
            }
        });
        toolbar.addEventListener('keydown', (event) => this.moveInToolbar(event, [...toolbar.querySelectorAll('button')]));
        const other = this.root.querySelector('.uch-other');
        if (!other) {
            return;
        }
        other.addEventListener('input', () => {
            const element = this.valences.findElement(other.value);
            if (element) {
                this.setTool('element:' + element);
            }
        });
        // Enter would submit the form.
        other.addEventListener('keydown', (event) => event.key === 'Enter' && event.preventDefault());
    }

    /**
     * Take the draft of this browser if the answer never reached the server. A question that is finished needs none.
     *
     * @param {string} value Answer on the page.
     * @returns {string} Answer to show.
     */
    openDraft(value) {
        const saved = new Draft(this.input.name);
        if (this.config.readonly) {
            saved.delete();
            return value;
        }
        this.draft = saved;
        const received = JSON.parse(this.root.closest('[data-uch-received]')?.dataset.uchReceived ?? '{}');
        const draft = saved.restore(value, received[this.input.name] ?? []);
        if (draft === null) {
            return value;
        }
        this.setValue(draft);
        this.announce(this.texts.draftrestored);
        return draft;
    }

    /**
     * Show a drawing and forget the steps so far.
     *
     * @param {string} json Drawing.
     */
    load(json) {
        this.structure = new Structure(json);
        this.structure.fit(this.config.width, this.config.height);
        this.history = [this.structure.toJson()];
        this.step = 0;
        this.focus = this.partner = null;
        this.show();
    }

    /**
     * Write the answer into the field and tell the form.
     *
     * @param {string} value Answer.
     */
    setValue(value) {
        this.input.value = value;
        this.input.dispatchEvent(new Event('change', {bubbles: true}));
    }

    /**
     * Draw everything.
     */
    show() {
        const focus = document.activeElement === this.area ? this.focus : null;
        this.view.show(this.structure, focus, this.partner, this.preview);
    }

    /**
     * Put values into a text.
     *
     * @param {string} name Name of the text.
     * @param {Object} values Values.
     * @returns {string}
     */
    write(name, values = {}) {
        return Object.entries(values).reduce((text, [key, value]) => text.replaceAll(`{${key}}`, value), this.texts[name]);
    }

    /**
     * Tell what happened, on the screen and to screen readers.
     *
     * @param {string} text Text.
     */
    announce(text) {
        this.status.textContent = text;
    }

    /**
     * Name of an atom such as O3, or of a bond.
     *
     * @param {Object} item Atom or bond.
     * @returns {string}
     */
    getName(item) {
        return item.from
            ? this.write('bondname', {from: this.getName(item.from), to: this.getName(item.to)})
            : item.element + this.structure.getNumber(item);
    }

    /**
     * Place of an atom, or the middle of a bond or an arrow.
     *
     * @param {Object} item Atom, bond or arrow.
     * @returns {Object}
     */
    getPlace(item) {
        if (item.source) {
            return getCurvePlace(getCurve(item, this.structure), 0.5);
        }
        return item.from ? {x: (item.from.x + item.to.x) / 2, y: (item.from.y + item.to.y) / 2} : item;
    }

    /**
     * Describe an atom, a bond or an arrow.
     *
     * @param {Object|null} item Atom, bond or arrow.
     * @returns {string}
     */
    describe(item) {
        if (!item) {
            return this.texts.announceempty;
        }
        if (item.source) {
            const type = this.texts[item.head === 'half' ? 'arrowhalf' : 'arrowfull'];
            return this.write('announcearrow', {type, from: this.getName(item.source), to: this.getName(item.sink)});
        }
        if (item.from) {
            const names = {'1': 'bondsingle', '2': 'bonddouble', '3': 'bondtriple'};
            const type = this.texts[item.stereo ? 'bond' + item.stereo : names[item.order]];
            return this.write('announcebond', {from: this.getName(item.from), to: this.getName(item.to), type});
        }
        const bonds = this.structure.getBondSum(item);
        const text = this.write('announceatom', {
            number: this.structure.getNumber(item),
            element: item.element,
            hydrogens: this.valences.countHydrogens(item, bonds),
            charge: writeCharge(item.charge) || '0',
            neighbours: this.structure.getNeighbours(item).map((other) => this.getName(other)).join(', ') || this.texts.none,
        });
        const isExceeded = this.config.warn && this.valences.isExceeded(item, bonds);
        return isExceeded ? `${text} ${this.texts.announcetoomany}` : text;
    }

    /**
     * Keep a change, show it and tell about it.
     *
     * @param {Object|null} focus Atom or bond that gets the focus.
     * @param {string|null} text Text to announce, null to describe the focus.
     */
    commit(focus, text = null) {
        const json = this.structure.toJson();
        this.focus = focus;
        if (json !== this.history[this.step]) {
            this.history = [...this.history.slice(0, this.step + 1), json].slice(-MAX_HISTORY);
            this.step = this.history.length - 1;
            this.store(json);
        }
        this.show();
        this.announce(text ?? this.describe(focus));
    }

    /**
     * Keep the answer in the form and in the browser.
     *
     * @param {string} json Drawing.
     */
    store(json) {
        this.setValue(json);
        this.draft?.save(json);
    }

    /**
     * Go back or forward in the steps.
     *
     * @param {number} direction Either -1 or 1.
     */
    travel(direction) {
        const json = this.history[this.step + direction];
        if (json === undefined) {
            return;
        }
        this.step += direction;
        const place = this.focus && this.getPlace(this.focus);
        this.structure = new Structure(json);
        this.partner = null;
        this.focus = place && this.getNearest(place);
        this.store(json);
        this.show();
        this.announce(this.describe(this.focus ?? this.structure.atoms[0] ?? null));
    }

    /**
     * Use a tool.
     *
     * @param {string} tool Kind and value of the tool, such as bond:2.
     * @param {Object|null} item Atom or bond, null for a free place.
     * @param {Object} place Place with x and y.
     */
    use(tool, item, place) {
        const [kind, value] = tool.split(':');
        if (!this.canUse(kind, item)) {
            return;
        }
        if (kind === 'arrow') {
            this.useArrow(item, value);
            return;
        }
        this.partner = null;
        const isAdding = !['charge', 'erase', 'select'].includes(kind);
        if (isAdding && !this.hasRoom(kind === 'ring' ? 6 : 2)) {
            return;
        }
        const actions = {
            bond: () => this.useBond(item, place, ...BONDS[value]),
            ring: () => this.structure.addRing(item ?? place, parseInt(value, 10), value.endsWith('a')),
            element: () => this.useElement(item, place, value),
            charge: () => this.useCharge(item, Number(value)),
            erase: () => this.erase(item),
            select: () => item,
        };
        const focus = actions[kind]();
        if (kind === 'erase') {
            this.commit(focus, item ? this.texts.announceremoved : null);
        } else {
            this.commit(focus);
        }
    }

    /**
     * Whether more atoms can be added. The server refuses a drawing with too many, so nothing would count.
     *
     * @param {number} count Number of new atoms.
     * @returns {boolean} If not, people are told.
     */
    hasRoom(count) {
        const isRoom = this.structure.atoms.length + count <= MAX_ATOMS;
        if (!isRoom) {
            this.announce(this.write('announcetoolarge', {max: MAX_ATOMS}));
        }
        return isRoom;
    }

    /**
     * Whether a tool does something here. A given structure cannot be changed, only its arrows.
     *
     * @param {string} kind Kind of the tool.
     * @param {Object|null} item Atom, bond or arrow.
     * @returns {boolean}
     */
    canUse(kind, item) {
        if (kind === 'arrow') {
            return this.config.arrows;
        }
        return item?.source ? ['erase', 'select'].includes(kind) : !this.config.locked;
    }

    /**
     * Start an arrow, finish it, or change its head.
     *
     * @param {Object|null} item Atom, bond or arrow.
     * @param {string} head The value full or half.
     */
    useArrow(item, head) {
        const partner = this.partner;
        this.partner = null;
        if (!item) {
            this.show();
        } else if (item.source) {
            item.head = head;
            this.commit(item);
        } else if (item === partner) {
            this.commit(item);
        } else if (partner) {
            this.connectArrow(partner, item, head);
        } else {
            this.partner = item;
            this.commit(item, this.write('announcearrowstart', {from: this.getName(item)}));
        }
    }

    /**
     * Add an arrow.
     *
     * @param {Object} source Atom or bond.
     * @param {Object} sink Atom or bond.
     * @param {string} head The value full or half.
     */
    connectArrow(source, sink, head) {
        const arrow = this.structure.addArrow(source, sink, head);
        this.commit(arrow ?? sink, arrow ? null : this.write('announcetoomanyarrows', {max: MAX_ARROWS}));
    }

    /**
     * Add or change a bond.
     *
     * @param {Object|null} item Atom or bond.
     * @param {Object} place Place for a new atom.
     * @param {number} order Bond order.
     * @param {string} stereo Mark of the bond.
     * @returns {Object} Atom or bond for the focus.
     */
    useBond(item, place, order, stereo) {
        if (item?.from) {
            this.structure.changeBond(item, order, stereo);
            return item;
        }
        return item ? this.structure.grow(item, 'C', order, stereo) : this.structure.addAtom('C', place);
    }

    /**
     * Change an atom or add one.
     *
     * @param {Object|null} item Atom or bond.
     * @param {Object} place Place for a new atom.
     * @param {string} element Symbol.
     * @returns {Object} Atom or bond for the focus.
     */
    useElement(item, place, element) {
        if (!item) {
            return this.structure.addAtom(element, place);
        }
        if (!item.from) {
            this.structure.changeElement(item, element);
        }
        return item;
    }

    /**
     * Change the charge of an atom.
     *
     * @param {Object|null} item Atom or bond.
     * @param {number} change Either 1 or -1.
     * @returns {Object|null} Atom or bond for the focus.
     */
    useCharge(item, change) {
        if (item && !item.from) {
            item.charge = Math.max(-9, Math.min(9, item.charge + change));
        }
        return item;
    }

    /**
     * Remove an atom or a bond.
     *
     * @param {Object|null} item Atom or bond.
     * @returns {Object|null} What gets the focus next.
     */
    erase(item) {
        if (!item) {
            return null;
        }
        const place = this.getPlace(item);
        this.structure.remove(item);
        return this.getNearest(place);
    }

    /**
     * The atom that is closest to a place.
     *
     * @param {Object} place Place.
     * @returns {Object|null} Null if there are no atoms.
     */
    getNearest(place) {
        return this.structure.atoms.reduce((best, atom) =>
            (!best || getDistance(atom, place) < getDistance(best, place) ? atom : best), null);
    }

    /**
     * The atom, bond or arrow at a place.
     *
     * @param {Object} place Place.
     * @returns {Object|null}
     */
    getItem(place) {
        const atom = this.getNearest(place);
        if (atom && getDistance(atom, place) <= ATOM_REACH) {
            return atom;
        }
        return this.structure.bonds.find((bond) => getBondDistance(place, bond) <= BOND_REACH)
            ?? this.structure.arrows.find((arrow) => getCurveDistance(place, getCurve(arrow, this.structure)) <= ARROW_REACH)
            ?? null;
    }

    /**
     * Place of a pointer in the drawing.
     *
     * @param {PointerEvent} event Event.
     * @returns {Object}
     */
    getPointer(event) {
        const {x, y} = new DOMPoint(event.clientX, event.clientY).matrixTransform(this.svg.getScreenCTM().inverse());
        return {x, y};
    }

    /**
     * A button or finger goes down.
     *
     * @param {PointerEvent} event Event.
     */
    startDrag(event) {
        if (!event.isPrimary || event.button !== 0) {
            return;
        }
        event.preventDefault();
        this.area.focus({preventScroll: true});
        this.svg.setPointerCapture(event.pointerId);
        const start = this.getPointer(event);
        if (!this.tool.startsWith('arrow:')) {
            this.partner = null;
        }
        this.drag = {start, last: start, item: this.getItem(start), isMoving: false};
    }

    /**
     * The pointer moves.
     *
     * @param {PointerEvent} event Event.
     */
    moveDrag(event) {
        if (!this.drag) {
            return;
        }
        const place = this.getPointer(event);
        const {start, last, item} = this.drag;
        this.drag.isMoving = this.drag.isMoving || getDistance(place, start) > DRAG_START;
        if (!this.drag.isMoving) {
            return;
        }
        if (this.isPullingArrow()) {
            this.preview = {source: item, sink: this.getItem(place) ?? place, head: this.tool.split(':')[1]};
        } else if (this.tool === 'select:' && !item?.source) {
            const picked = item?.from ? [item.from, item.to] : [item];
            this.structure.shift(item ? picked : this.structure.atoms, place.x - last.x, place.y - last.y);
            this.drag.last = place;
        } else if (this.canPull()) {
            const from = item ?? start;
            this.preview = {from, to: this.getTarget(from, place)};
        }
        this.show();
    }

    /**
     * Whether dragging draws a new arrow.
     *
     * @returns {boolean}
     */
    isPullingArrow() {
        const {item} = this.drag;
        return this.tool.startsWith('arrow:') && Boolean(item) && !item.source;
    }

    /**
     * Whether dragging draws a new bond.
     *
     * @returns {boolean}
     */
    canPull() {
        return !this.drag.item?.source && /^(bond|element):/.test(this.tool) && !this.drag.item?.from;
    }

    /**
     * End of a bond that is being drawn: an atom at the pointer, or a place in steps of 30 degrees.
     *
     * @param {Object} from Start.
     * @param {Object} place Place of the pointer.
     * @returns {Object} Atom or place.
     */
    getTarget(from, place) {
        const atom = this.getNearest(place);
        if (atom && atom !== from && getDistance(atom, place) <= ATOM_REACH) {
            return atom;
        }
        const step = Math.PI / 6;
        const target = move(from, Math.round(getAngle(from, place) / step) * step, BOND_LENGTH);
        const near = this.getNearest(target);
        return near && near !== from && getDistance(near, target) < BOND_LENGTH * 0.3 ? near : target;
    }

    /**
     * The button or finger goes up.
     *
     * @param {PointerEvent} event Event.
     */
    endDrag(event) {
        if (!this.drag) {
            return;
        }
        const place = this.getPointer(event);
        const {item, start, isMoving} = this.drag;
        const canPull = this.canPull();
        const isPullingArrow = this.isPullingArrow();
        this.drag = this.preview = null;
        if (!isMoving) {
            this.use(this.tool, item, place);
        } else if (isPullingArrow) {
            this.pullArrow(item, this.getItem(place));
        } else if (canPull && !this.hasRoom(2)) {
            this.show();
        } else if (canPull) {
            this.pull(item ?? this.structure.addAtom('C', start), place);
        } else {
            this.commit(item);
        }
    }

    /**
     * Draw the bond that was dragged.
     *
     * @param {Object} from Atom.
     * @param {Object} place Place of the pointer.
     */
    pull(from, place) {
        const [kind, value] = this.tool.split(':');
        const [order, stereo] = kind === 'bond' ? BONDS[value] : BONDS[1];
        const target = this.getTarget(from, place);
        const to = target.id ? target : this.structure.addAtom(kind === 'element' ? value : 'C', target);
        this.commit(this.structure.connect(from, to, order, stereo));
    }

    /**
     * Draw the arrow that was dragged.
     *
     * @param {Object} source Atom or bond.
     * @param {Object|null} sink What is at the pointer.
     */
    pullArrow(source, sink) {
        this.partner = null;
        if (sink && sink !== source && !sink.source) {
            this.connectArrow(source, sink, this.tool.split(':')[1]);
        } else {
            this.commit(source);
        }
    }

    /**
     * Forget a movement that the browser took over.
     */
    cancelDrag() {
        this.drag = this.preview = null;
        this.structure = new Structure(this.history[this.step]);
        this.focus = null;
        this.show();
    }

    /**
     * The drawing area gets the focus.
     */
    handleFocus() {
        if (this.drag) {
            return;
        }
        const {atoms, bonds, arrows} = this.structure;
        if (![...atoms, ...bonds, ...arrows].includes(this.focus)) {
            this.focus = this.structure.atoms[0] ?? null;
        }
        this.show();
        this.announce(this.describe(this.focus));
    }

    /**
     * A key goes down.
     *
     * @param {KeyboardEvent} event Event.
     */
    handleKey(event) {
        const isCommand = event.ctrlKey || event.metaKey;
        const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
        const isHandled = isCommand
            ? this.handleCommand(key, event.shiftKey)
            : !event.altKey && this.handlePlainKey(key, event.shiftKey);
        if (isHandled) {
            event.preventDefault();
        }
    }

    /**
     * A key together with Ctrl or Cmd.
     *
     * @param {string} key Key.
     * @param {boolean} isShift Whether Shift is held.
     * @returns {boolean} Whether the key does something here.
     */
    handleCommand(key, isShift) {
        if (this.config.readonly || !['z', 'y'].includes(key)) {
            return false;
        }
        this.travel(key === 'z' && !isShift ? -1 : 1);
        return true;
    }

    /**
     * A key by itself or with Shift.
     *
     * @param {string} key Key.
     * @param {boolean} isShift Whether Shift is held.
     * @returns {boolean} Whether the key does something here.
     */
    handlePlainKey(key, isShift) {
        if (ARROWS[key]) {
            if (isShift && !this.config.readonly && !this.config.locked) {
                this.nudge(...ARROWS[key]);
            } else {
                this.walk(...ARROWS[key]);
            }
            return true;
        }
        if (this.config.readonly) {
            const isChosen = Boolean(this.onChoice && this.focus) && ['Enter', ' '].includes(key);
            if (isChosen) {
                this.onChoice(this.focus);
            }
            return isChosen;
        }
        if (key === 'Escape' && this.partner) {
            this.partner = null;
            this.commit(this.focus);
            return true;
        }
        if (key === 'j' && !this.config.locked) {
            this.join();
            return true;
        }
        const tool = key === ' ' ? this.tool : TOOL_KEYS[key];
        if (tool) {
            const isApart = key === 'Enter' && isShift;
            this.use(tool, isApart ? null : this.focus, this.getFreePlace());
        }
        return Boolean(tool);
    }

    /**
     * A place for a new atom that is not bound to the others.
     *
     * @returns {Object}
     */
    getFreePlace() {
        const {width, height} = this.config;
        const places = [{x: width / 2, y: height / 2}];
        for (let x = 60; x < width - 40; x += 60) {
            for (let y = 60; y < height - 40; y += 60) {
                places.push({x, y});
            }
        }
        const isFree = (place) => this.structure.atoms.every((atom) => getDistance(atom, place) > 1.5 * BOND_LENGTH);
        return places.find(isFree) ?? places[0];
    }

    /**
     * Move the focus to the next atom, bond or arrow in a direction.
     *
     * @param {number} x Direction to the right.
     * @param {number} y Direction down.
     */
    walk(x, y) {
        const here = this.focus && this.getPlace(this.focus);
        let [best, bestcost] = [this.focus ?? this.structure.atoms[0] ?? null, Infinity];
        const {atoms, bonds, arrows} = this.structure;
        [...atoms, ...bonds, ...arrows].forEach((item) => {
            if (!here || item === this.focus) {
                return;
            }
            const place = this.getPlace(item);
            const along = (place.x - here.x) * x + (place.y - here.y) * y;
            const across = Math.abs((place.x - here.x) * y) + Math.abs((place.y - here.y) * x);
            const cost = along + 2 * across;
            if (along > 1 && across <= 2 * along && cost < bestcost) {
                [best, bestcost] = [item, cost];
            }
        });
        this.focus = best;
        this.show();
        this.announce(this.describe(best));
    }

    /**
     * Move the atom or bond with the focus.
     *
     * @param {number} x Direction to the right.
     * @param {number} y Direction down.
     */
    nudge(x, y) {
        if (this.focus && !this.focus.source) {
            this.structure.shift(this.focus.from ? [this.focus.from, this.focus.to] : [this.focus], 10 * x, 10 * y);
            this.commit(this.focus);
        }
    }

    /**
     * Remember an atom, or connect the remembered one with the one that has the focus.
     */
    join() {
        if (!this.focus || this.focus.from || this.focus.source) {
            return;
        }
        // A bond can only be the start of an arrow.
        const partner = this.partner?.from ? null : this.partner;
        if (!partner) {
            this.partner = this.focus;
            this.commit(this.focus, this.write('announcejoin', {number: this.structure.getNumber(this.focus)}));
            return;
        }
        this.partner = null;
        const isNew = partner !== this.focus && !this.structure.findBond(partner, this.focus);
        this.commit(isNew ? this.structure.connect(partner, this.focus, 1) : this.focus);
    }

    /**
     * A tool or an action is chosen.
     *
     * @param {HTMLElement} button Button.
     */
    handleButton(button) {
        const {uchTool, uchAction} = button.dataset;
        if (uchTool) {
            this.setTool(uchTool);
            return;
        }
        const actions = {
            undo: () => this.travel(-1),
            redo: () => this.travel(1),
            clear: () => {
                this.structure = new Structure(this.config.initial);
                this.structure.fit(this.config.width, this.config.height);
                this.partner = null;
                this.commit(this.structure.atoms[0] ?? null);
            },
        };
        actions[uchAction]();
    }

    /**
     * Choose a tool.
     *
     * @param {string} tool Tool.
     */
    setTool(tool) {
        this.tool = tool;
        if (this.partner) {
            this.partner = null;
            this.show();
        }
        this.root.querySelectorAll('[data-uch-tool]').forEach((button) => {
            const isActive = button.dataset.uchTool === tool;
            button.classList.toggle('active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });
    }

    /**
     * Let people choose atoms and bonds of a drawing that cannot be changed.
     *
     * @param {Function} onChoice Called with the atom or bond.
     */
    listenForChoice(onChoice) {
        this.onChoice = onChoice;
        this.root.classList.add('uch-choosing');
        this.svg.addEventListener('click', (event) => {
            const item = this.getItem(this.getPointer(event));
            if (item) {
                this.focus = item;
                onChoice(item);
            }
        });
    }

    /**
     * Mark some atoms.
     *
     * @param {number[]} numbers Numbers of the atoms.
     */
    setMarks(numbers) {
        this.view.marks = numbers;
        this.show();
    }

    /**
     * Show the numbers of the atoms or not.
     *
     * @param {boolean} isShown Whether they are shown.
     */
    showNumbers(isShown) {
        this.view.hasNumbers = isShown;
        this.show();
    }

    /**
     * Allow arrows or not.
     *
     * @param {boolean} isAllowed Whether arrows can be drawn.
     */
    allowArrows(isAllowed) {
        this.config.arrows = isAllowed;
        this.root.querySelector('[data-uch-group="arrows"]').hidden = !isAllowed;
        if (!isAllowed && this.tool.startsWith('arrow:')) {
            this.setTool('bond:1');
        }
    }

    /**
     * Move between the buttons with the arrow keys. Only one of them is reached with the tab key.
     *
     * @param {KeyboardEvent} event Event.
     * @param {HTMLElement[]} buttons Buttons.
     */
    moveInToolbar(event, buttons) {
        const index = buttons.indexOf(event.target);
        const last = buttons.length - 1;
        const next = {ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: last}[event.key];
        if (index < 0 || next === undefined) {
            return;
        }
        event.preventDefault();
        const target = buttons[(next + buttons.length) % buttons.length];
        buttons.forEach((button) => {
            button.tabIndex = button === target ? 0 : -1;
        });
        target.focus();
    }
}

/**
 * Start a drawing area.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<Canvas|null>} Null if there is no such element.
 */
export const init = async(id) => {
    const root = document.getElementById(id);
    if (!root) {
        return null;
    }
    const pending = new Pending('qtype_unichem/canvas');
    // The texts keep placeholders, so that they are requested only once.
    const names = Object.keys(TEXTS);
    const texts = await getStrings(names.map((key) => ({
        key,
        component: 'qtype_unichem',
        param: Object.fromEntries(TEXTS[key].map((name) => [name, `{${name}}`])),
    })));
    await prepare();
    const canvas = new Canvas(root, Object.fromEntries(names.map((name, index) => [name, texts[index]])));
    root.classList.add('uch-ready');
    pending.resolve();
    return canvas;
};
