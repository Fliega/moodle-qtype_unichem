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
 * Shows a structure as SVG. All colours come from the style sheet.
 *
 * @module     qtype_unichem/structure_view
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getCurve, writePath} from 'qtype_unichem/arrows';
import {BOND_LENGTH, getAngle, getDistance, move} from 'qtype_unichem/structure';

/** @type {string} Namespace of SVG elements. */
const NAMESPACE = 'http://www.w3.org/2000/svg';

/** @type {number} Space between the middle of an atom with a label and the end of a bond. */
const LABEL_ROOM = 11;

/** @type {number} Distance between the lines of a double bond. */
const LINE_GAP = 5;

/** @type {Object[]} Sides on which the hydrogen atoms of a label can be, the best one first. */
const SIDES = [
    {name: 'right', angle: 0},
    {name: 'left', angle: Math.PI},
    {name: 'below', angle: Math.PI / 2},
    {name: 'above', angle: -Math.PI / 2},
];

/**
 * Make an SVG element.
 *
 * @param {string} name Name of the element.
 * @param {Object} attributes Attributes.
 * @param {string} text Text in the element.
 * @returns {SVGElement}
 */
const make = (name, attributes, text = '') => {
    const element = document.createElementNS(NAMESPACE, name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
    element.textContent = text;
    return element;
};

/**
 * Write a charge, such as 2+.
 *
 * @param {number} charge Charge.
 * @returns {string}
 */
export const writeCharge = (charge) => {
    if (!charge) {
        return '';
    }
    return (Math.abs(charge) > 1 ? Math.abs(charge) : '') + (charge > 0 ? '+' : '\u2212');
};

/**
 * Shows structures in an SVG element.
 */
export class StructureView {
    /**
     * Constructor.
     *
     * @param {SVGElement} svg Element to fill.
     * @param {Valences} valences Valences of the elements.
     * @param {boolean} warn Whether to mark atoms with too many bonds.
     */
    constructor(svg, valences, warn) {
        this.svg = svg;
        this.valences = valences;
        this.warn = warn;
        this.hasNumbers = false;
        this.marks = [];
        this.highlights = [];
    }

    /**
     * Show a structure.
     *
     * @param {Structure} structure Structure.
     * @param {Object|null} focus Atom, bond or arrow that has the focus.
     * @param {Object|null} partner Atom or bond from which a bond or an arrow is about to be drawn.
     * @param {Object|null} preview The next bond with from and to, or the next arrow with source, sink and head.
     */
    show(structure, focus = null, partner = null, preview = null) {
        this.structure = structure;
        this.labels = new Map(structure.atoms.map((atom) => [atom, this.getLabel(atom)]));
        const parts = this.marks.map((number) => structure.atoms[number - 1]).filter(Boolean)
            .map((atom) => make('circle', {cx: atom.x, cy: atom.y, r: 14, 'class': 'uch-mark'}));
        parts.push(...this.highlights.flatMap((highlight) => this.drawHighlight(highlight)));
        if (focus) {
            parts.push(this.drawFocus(focus, 'uch-focus'));
        }
        if (partner) {
            parts.push(this.drawFocus(partner, 'uch-partner'));
        }
        structure.bonds.forEach((bond) => parts.push(...this.drawBond(bond)));
        structure.atoms.forEach((atom) => parts.push(...this.drawAtom(atom)));
        if (this.hasNumbers) {
            structure.atoms.forEach((atom) => parts.push(this.drawNumber(atom)));
        }
        structure.arrows.forEach((arrow) => parts.push(this.drawArrow(arrow, 'uch-arrow')));
        if (preview) {
            parts.push(preview.source
                ? this.drawArrow(preview, 'uch-arrow uch-preview') : this.drawLine(preview.from, preview.to, 'uch-preview'));
        }
        this.svg.replaceChildren(...parts);
    }

    /**
     * What is written at an atom.
     *
     * @param {Object} atom Atom.
     * @returns {Object|null} Null for carbon atoms in a chain or ring, which are only corners.
     */
    getLabel(atom) {
        const bonds = this.structure.getBonds(atom);
        const isPlain = atom.element === 'C' && !atom.charge && !atom.isotope && !atom.radical;
        if (isPlain && bonds.length) {
            return null;
        }
        const angles = this.structure.getNeighbours(atom).map((other) => getAngle(atom, other));
        const isFree = (side) => angles.every((angle) => Math.cos(angle - side.angle) < 0.6);
        return {
            hydrogens: this.valences.countHydrogens(atom, this.structure.getBondSum(atom)),
            side: (SIDES.find(isFree) ?? SIDES[0]).name,
        };
    }

    /**
     * Draw a line.
     *
     * @param {Object} from Start.
     * @param {Object} to End.
     * @param {string} name Class.
     * @returns {SVGElement}
     */
    drawLine(from, to, name = 'uch-line') {
        return make('line', {x1: from.x, y1: from.y, x2: to.x, y2: to.y, 'class': name});
    }

    /**
     * Draw a curved arrow.
     *
     * @param {Object} arrow Arrow with source, sink and head.
     * @param {string} name Class.
     * @returns {SVGElement}
     */
    drawArrow(arrow, name) {
        return make('path', {d: writePath(getCurve(arrow, this.structure), arrow.head), 'class': name});
    }

    /**
     * Mark an atom, a bond or an arrow.
     *
     * @param {Object} item Atom, bond or arrow.
     * @param {string} name Class.
     * @returns {SVGElement}
     */
    drawFocus(item, name) {
        if (item.source) {
            return this.drawArrow(item, name + ' uch-wide');
        }
        return item.from
            ? this.drawLine(item.from, item.to, name + ' uch-wide')
            : make('circle', {cx: item.x, cy: item.y, r: 15, 'class': name});
    }

    /**
     * Mark what is different in another structure.
     *
     * @param {Object} highlight Kind, and the indexes of atoms, bonds and arrows.
     * @returns {SVGElement[]}
     */
    drawHighlight(highlight) {
        const pick = (items, indexes) => indexes.map((index) => items[index]).filter(Boolean);
        const {atoms, bonds, arrows} = this.structure;
        return [
            ...pick(bonds, highlight.bonds), ...pick(arrows, highlight.arrows), ...pick(atoms, highlight.atoms),
        ].map((item) => this.drawFocus(item, `uch-${highlight.kind}`));
    }

    /**
     * Draw a bond.
     *
     * @param {Object} bond Bond.
     * @returns {SVGElement[]}
     */
    drawBond(bond) {
        const angle = getAngle(bond.from, bond.to);
        const from = this.labels.get(bond.from) ? move(bond.from, angle, LABEL_ROOM) : bond.from;
        const to = this.labels.get(bond.to) ? move(bond.to, angle, -LABEL_ROOM) : bond.to;
        if (bond.stereo === 'wedge') {
            const ends = [-5, 5].map((width) => move(to, angle + Math.PI / 2, width));
            const corners = [from, ...ends].map((place) => `${place.x} ${place.y}`);
            return [make('path', {d: `M${corners.join('L')}Z`, 'class': 'uch-wedge'})];
        }
        if (bond.stereo === 'dash') {
            return this.drawDashes(from, to, angle);
        }
        return this.drawLines(bond, from, to, angle);
    }

    /**
     * Draw a bond that points away from the viewer.
     *
     * @param {Object} from Narrow end.
     * @param {Object} to Wide end.
     * @param {number} angle Direction.
     * @returns {SVGElement[]}
     */
    drawDashes(from, to, angle) {
        const length = getDistance(from, to);
        const count = Math.max(3, Math.round(length / 5));
        return Array.from({length: count}, (value, index) => {
            const share = (index + 1) / count;
            const middle = move(from, angle, length * share);
            return this.drawLine(move(middle, angle + Math.PI / 2, -5 * share), move(middle, angle + Math.PI / 2, 5 * share));
        });
    }

    /**
     * Draw a bond with one to three lines.
     *
     * @param {Object} bond Bond.
     * @param {Object} from Start of the lines.
     * @param {Object} to End of the lines.
     * @param {number} angle Direction.
     * @returns {SVGElement[]}
     */
    drawLines(bond, from, to, angle) {
        const across = angle + Math.PI / 2;
        const line = (shift, cut = 0) => this.drawLine(
            move(move(from, angle, cut), across, shift),
            move(move(to, angle, -cut), across, shift)
        );
        if (bond.order === 3) {
            return [line(-LINE_GAP + 1), line(0), line(LINE_GAP - 1)];
        }
        if (bond.order === 1) {
            return [line(0)];
        }
        const half = LINE_GAP / 2;
        if (bond.stereo) {
            return [1, -1].map((side) => this.drawLine(move(from, across, side * half), move(to, across, -side * half)));
        }
        const side = this.getSide(bond, angle);
        return side ? [line(0), line(side * LINE_GAP, BOND_LENGTH / 8)] : [line(-half), line(half)];
    }

    /**
     * Side for the second line of a double bond, where most neighbours are.
     *
     * @param {Object} bond Bond.
     * @param {number} angle Direction of the bond.
     * @returns {number} 1, -1, or 0 for the middle.
     */
    getSide(bond, angle) {
        if (this.labels.get(bond.from) || this.labels.get(bond.to)) {
            return 0;
        }
        const count = (atom) => this.structure.getNeighbours(atom)
            .filter((other) => other !== bond.from && other !== bond.to)
            .reduce((sum, other) => sum + Math.sign(Math.round(100 * Math.sin(getAngle(atom, other) - angle))), 0);
        return Math.sign(count(bond.from) + count(bond.to));
    }

    /**
     * Draw the number of an atom, on the side with the most room.
     *
     * @param {Object} atom Atom.
     * @returns {SVGElement}
     */
    drawNumber(atom) {
        const label = this.labels.get(atom);
        const taken = this.structure.getNeighbours(atom).map((other) => getAngle(atom, other));
        if (label?.hydrogens) {
            taken.push(SIDES.find(({name}) => name === label.side).angle);
        }
        const angles = Array.from({length: 16}, (value, index) => index * Math.PI / 8 - Math.PI / 2);
        // The closest direction that is taken, as a cosine: the smaller, the more room.
        const getCrowding = (angle) => Math.max(-1, ...taken.map((other) => Math.cos(angle - other)));
        const best = angles.reduce((one, other) => (getCrowding(other) < getCrowding(one) - 1e-6 ? other : one));
        // Outside the circle around a chosen atom.
        const {x, y} = move(atom, best, 23);
        return make('text', {x, y: y + 4, 'text-anchor': 'middle', 'class': 'uch-number'}, this.structure.getNumber(atom));
    }

    /**
     * Draw the label and the marks of an atom.
     *
     * @param {Object} atom Atom.
     * @returns {SVGElement[]}
     */
    drawAtom(atom) {
        const parts = [];
        if (this.warn && this.valences.isExceeded(atom, this.structure.getBondSum(atom))) {
            parts.push(make('circle', {cx: atom.x, cy: atom.y, r: 13, 'class': 'uch-warning'}));
        }
        const label = this.labels.get(atom);
        if (!label) {
            return parts;
        }
        const {x} = atom;
        const y = atom.y + 5.5;
        const half = atom.element.length > 1 ? 9 : 6;
        const {hydrogens, side} = label;
        const isLeft = side === 'left' && hydrogens;
        parts.push(make('text', {x, y, 'class': 'uch-atom', 'text-anchor': 'middle'}, atom.element));
        const count = hydrogens > 1 ? String(hydrogens) : '';
        let end = x + half;
        if (hydrogens) {
            const row = {above: -14, below: 14}[side] ?? 0;
            const start = {left: x - half - 12 - (count ? 6 : 0), right: x + half}[side] ?? x - 6;
            parts.push(make('text', {x: start, y: y + row, 'class': 'uch-atom'}, 'H'));
            parts.push(make('text', {x: start + 12, y: y + row + 4, 'class': 'uch-small-text'}, count));
            end = side === 'right' ? start + 12 + (count ? 6 : 0) : end;
        }
        const charge = '\u2022'.repeat(atom.radical) + writeCharge(atom.charge);
        parts.push(make('text', {x: end, y: y - 7, 'class': 'uch-small-text'}, charge));
        if (atom.isotope) {
            const place = {x: x - half - (isLeft ? 18 : 0), y: y - 7, 'class': 'uch-small-text', 'text-anchor': 'end'};
            parts.push(make('text', place, atom.isotope));
        }
        return parts;
    }
}
