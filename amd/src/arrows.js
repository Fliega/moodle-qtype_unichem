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
 * Shape of curved arrows.
 *
 * @module     qtype_unichem/arrows
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {BOND_LENGTH, getAngle, getDistance, move} from 'qtype_unichem/structure';

/** @type {number} Space between the middle of an atom and an arrow. */
const ATOM_ROOM = 12;

/** @type {number} Space between the middle of a bond and an arrow. */
const BOND_ROOM = 5;

/** @type {number} Number of pieces of a curve for finding what is close to a pointer. */
const PIECES = 12;

/**
 * Middle of an atom or a bond.
 *
 * @param {Object} item Atom or bond.
 * @returns {Object} Place with x and y.
 */
const getMiddle = (item) => (item.from ? {x: (item.from.x + item.to.x) / 2, y: (item.from.y + item.to.y) / 2} : item);

/**
 * A place on a curve.
 *
 * @param {Object} curve Curve.
 * @param {Object} curve.start Place where it starts.
 * @param {Object} curve.bend Place that it bends to.
 * @param {Object} curve.end Place where it ends.
 * @param {number} share From 0 at the start to 1 at the end.
 * @returns {Object} Place with x and y.
 */
export const getCurvePlace = ({start, bend, end}, share) => {
    const mix = (name) => (1 - share) ** 2 * start[name] + 2 * share * (1 - share) * bend[name] + share ** 2 * end[name];
    return {x: mix('x'), y: mix('y')};
};

/**
 * Curve of an arrow. It bends to the side where fewer atoms are.
 *
 * @param {Object} arrow Arrow.
 * @param {Object} arrow.source Atom or bond where it starts.
 * @param {Object} arrow.sink Atom, bond or place where it ends.
 * @param {Structure} structure Structure.
 * @returns {Object} Places start, bend and end.
 */
export const getCurve = ({source, sink}, structure) => {
    const [from, to] = [getMiddle(source), getMiddle(sink)];
    const [angle, distance] = [getAngle(from, to), getDistance(from, to)];
    // Short arrows, such as from a bond to one of its atoms, need a wide bend that ends above the atom to be readable.
    const isShort = distance < BOND_LENGTH;
    const middle = move(from, angle, isShort ? distance : distance / 2);
    const height = isShort ? 1.4 * BOND_LENGTH : Math.max(28, Math.min(70, distance * 0.6));
    const bends = [-1, 1].map((side) => move(middle, angle + side * Math.PI / 2, height));
    const [first, second] = bends.map((bend) => structure.getCrowding(getCurvePlace({start: from, bend, end: to}, 0.5)));
    const isFirst = Math.abs(first - second) < 1e-9 ? Math.cos(angle) >= 0 : first < second;
    const bend = isFirst ? bends[0] : bends[1];
    const leave = (item, place) => move(place, getAngle(place, bend), item.from ? BOND_ROOM : ATOM_ROOM);
    return {start: leave(source, from), bend, end: leave(sink, to)};
};

/**
 * Distance of a place from a curve.
 *
 * @param {Object} place Place with x and y.
 * @param {Object} curve Curve.
 * @returns {number}
 */
export const getCurveDistance = (place, curve) => Math.min(
    ...Array.from({length: PIECES + 1}, (value, index) => getDistance(place, getCurvePlace(curve, index / PIECES)))
);

/**
 * Path of an arrow with its head for an SVG element. Half a head has only one line.
 *
 * @param {Object} curve Curve.
 * @param {string} head The value full or half.
 * @returns {string}
 */
export const writePath = (curve, head) => {
    const {start, bend, end} = curve;
    const back = getAngle(end, getCurvePlace(curve, 0.8));
    const side = getAngle(start, end) - getAngle(start, bend);
    const outer = Math.sin(side) > 0 ? 1 : -1;
    const [first, second] = [outer, -outer].map((turn) => move(end, back + turn * 0.55, 10));
    const write = ({x, y}) => `${x.toFixed(1)} ${y.toFixed(1)}`;
    const line = `M${write(start)}Q${write(bend)} ${write(end)}M${write(first)}L${write(end)}`;
    return head === 'half' ? line : `${line}L${write(second)}`;
};
