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
 * A structure while it is drawn: atoms with places, the bonds between them and curved arrows.
 *
 * @module     qtype_unichem/structure
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {number} Usual length of a bond. */
export const BOND_LENGTH = 40;

/** @type {number} Largest number of atoms, as on the server. */
export const MAX_ATOMS = 250;

/** @type {number} Largest number of arrows, as on the server. */
export const MAX_ARROWS = 8;

/** @type {string[]} Numbers of an atom that are left out when they are 0. */
const NUMBERS = ['charge', 'isotope', 'radical'];

/**
 * Direction from one place to another.
 *
 * @param {Object} from Place with x and y.
 * @param {Object} to Place with x and y.
 * @returns {number} Angle.
 */
export const getAngle = (from, to) => Math.atan2(to.y - from.y, to.x - from.x);

/**
 * Place at the end of a bond.
 *
 * @param {Object} from Place with x and y.
 * @param {number} angle Direction.
 * @param {number} length Length.
 * @returns {Object} Place.
 */
export const move = (from, angle, length = BOND_LENGTH) => ({
    x: from.x + length * Math.cos(angle),
    y: from.y + length * Math.sin(angle),
});

/**
 * Distance between two places.
 *
 * @param {Object} one Place with x and y.
 * @param {Object} other Place with x and y.
 * @returns {number}
 */
export const getDistance = (one, other) => Math.hypot(one.x - other.x, one.y - other.y);

/**
 * Atoms, bonds and arrows.
 */
export class Structure {
    /**
     * Constructor.
     *
     * @param {string} json Drawing as JSON. Anything else gives an empty structure.
     */
    constructor(json = '') {
        let data = null;
        try {
            data = JSON.parse(json);
        } catch (error) {
            data = null;
        }
        /** @type {Object[]} Atoms with id, element, x, y, charge, isotope and radical. */
        this.atoms = (data?.atoms ?? []).map((atom) => ({charge: 0, isotope: 0, radical: 0, ...atom}));
        const byId = new Map(this.atoms.map((atom) => [atom.id, atom]));
        /** @type {Object[]} Bonds with from and to (atoms), order and stereo. */
        this.bonds = (data?.bonds ?? [])
            .map((bond) => ({order: 1, stereo: '', ...bond, from: byId.get(bond.from), to: byId.get(bond.to)}))
            .filter((bond) => bond.from && bond.to);
        const getEnd = (end) => (Array.isArray(end) ? this.findBond(...end.map((id) => byId.get(id))) : byId.get(end));
        /** @type {Object[]} Arrows with head (full or half), source and sink (atoms or bonds). */
        this.arrows = (data?.arrows ?? [])
            .map((arrow) => ({head: arrow.type ?? 'full', source: getEnd(arrow.from), sink: getEnd(arrow.to)}))
            .filter((arrow) => arrow.source && arrow.sink);
    }

    /**
     * The structure as JSON for the server.
     *
     * @returns {string}
     */
    toJson() {
        const round = (value) => Math.round(value * 10) / 10;
        const atoms = this.atoms.map((atom) => {
            const data = {id: atom.id, element: atom.element, x: round(atom.x), y: round(atom.y)};
            NUMBERS.filter((name) => atom[name]).forEach((name) => {
                data[name] = atom[name];
            });
            return data;
        });
        const bonds = this.bonds.map((bond) => {
            const data = {from: bond.from.id, to: bond.to.id, order: bond.order};
            return bond.stereo ? {...data, stereo: bond.stereo} : data;
        });
        const getEnd = (end) => (end.from ? [end.from.id, end.to.id] : end.id);
        const arrows = this.arrows.map(({head, source, sink}) => ({type: head, from: getEnd(source), to: getEnd(sink)}));
        return JSON.stringify(arrows.length ? {atoms, bonds, arrows} : {atoms, bonds});
    }

    /**
     * Number of an atom for people, as in messages of the server.
     *
     * @param {Object} atom Atom.
     * @returns {number}
     */
    getNumber(atom) {
        return this.atoms.indexOf(atom) + 1;
    }

    /**
     * Bonds of an atom.
     *
     * @param {Object} atom Atom.
     * @returns {Object[]}
     */
    getBonds(atom) {
        return this.bonds.filter((bond) => bond.from === atom || bond.to === atom);
    }

    /**
     * Atoms bound to an atom.
     *
     * @param {Object} atom Atom.
     * @returns {Object[]}
     */
    getNeighbours(atom) {
        return this.getBonds(atom).map((bond) => (bond.from === atom ? bond.to : bond.from));
    }

    /**
     * Sum of the bond orders of an atom.
     *
     * @param {Object} atom Atom.
     * @returns {number}
     */
    getBondSum(atom) {
        return this.getBonds(atom).reduce((sum, bond) => sum + bond.order, 0);
    }

    /**
     * The bond between two atoms.
     *
     * @param {Object} one Atom.
     * @param {Object} other Atom.
     * @returns {Object|undefined}
     */
    findBond(one, other) {
        return this.getBonds(one).find((bond) => bond.from === other || bond.to === other);
    }

    /**
     * Add an atom.
     *
     * @param {string} element Symbol.
     * @param {Object} place Place with x and y.
     * @returns {Object} Atom.
     */
    addAtom(element, place) {
        const used = this.atoms.map((atom) => Number(atom.id.replace(/\D/g, '')) || 0);
        const id = 'a' + (Math.max(0, ...used) + 1);
        const atom = {id, element, x: place.x, y: place.y, charge: 0, isotope: 0, radical: 0};
        this.atoms.push(atom);
        return atom;
    }

    /**
     * Connect two atoms, or change the bond they have.
     *
     * @param {Object} from Atom, at the narrow end of a wedge.
     * @param {Object} to Atom.
     * @param {number} order Bond order.
     * @param {string} stereo The value wedge, dash, either or empty.
     * @returns {Object} Bond.
     */
    connect(from, to, order, stereo = '') {
        let bond = this.findBond(from, to);
        if (!bond) {
            bond = {};
            this.bonds.push(bond);
        }
        return Object.assign(bond, {from, to, order, stereo});
    }

    /**
     * Change a bond. A wedge that is set again turns around, and a double bond switches to one with open geometry and back.
     *
     * @param {Object} bond Bond.
     * @param {number} order Bond order.
     * @param {string} stereo The value wedge, dash or empty.
     */
    changeBond(bond, order, stereo) {
        const same = bond.order === order && (bond.stereo === stereo || order === 2);
        if (same && stereo) {
            [bond.from, bond.to] = [bond.to, bond.from];
        } else if (same && order === 2) {
            bond.stereo = bond.stereo ? '' : 'either';
        } else {
            Object.assign(bond, {order, stereo});
        }
    }

    /**
     * Change the element of an atom.
     *
     * @param {Object} atom Atom.
     * @param {string} element Symbol.
     */
    changeElement(atom, element) {
        Object.assign(atom, {element, isotope: 0, radical: 0});
    }

    /**
     * Remove an atom with its bonds, a bond, or an arrow. Arrows that lose an end go as well.
     *
     * @param {Object} item Atom, bond or arrow.
     */
    remove(item) {
        this.atoms = this.atoms.filter((atom) => atom !== item);
        this.bonds = this.bonds.filter((bond) => bond !== item && bond.from !== item && bond.to !== item);
        const isLeft = (end) => this.atoms.includes(end) || this.bonds.includes(end);
        this.arrows = this.arrows.filter((arrow) => arrow !== item && isLeft(arrow.source) && isLeft(arrow.sink));
    }

    /**
     * Add an arrow, or change the head of the one that is already there.
     *
     * @param {Object} source Atom or bond.
     * @param {Object} sink Atom or bond.
     * @param {string} head The value full or half.
     * @returns {Object|null} Arrow, null if there are too many.
     */
    addArrow(source, sink, head) {
        let arrow = this.arrows.find((one) => one.source === source && one.sink === sink);
        if (!arrow) {
            if (this.arrows.length >= MAX_ARROWS) {
                return null;
            }
            arrow = {source, sink};
            this.arrows.push(arrow);
        }
        return Object.assign(arrow, {head});
    }

    /**
     * How close a place is to the atoms.
     *
     * @param {Object} place Place with x and y.
     * @returns {number} Larger if it is closer.
     */
    getCrowding(place) {
        return this.atoms.reduce((sum, atom) => sum + 1 / (1 + getDistance(atom, place) ** 2), 0);
    }

    /**
     * Middle of the largest gap between the bonds of an atom.
     *
     * @param {Object} atom Atom.
     * @returns {number} Angle.
     */
    getGap(atom) {
        const angles = this.getNeighbours(atom).map((other) => getAngle(atom, other)).sort((one, other) => one - other);
        let best = {middle: -Math.PI / 6, size: 0};
        angles.forEach((angle, index) => {
            const size = (angles[index + 1] ?? angles[0] + 2 * Math.PI) - angle;
            if (size > best.size + 1e-6) {
                best = {middle: angle + size / 2, size};
            }
        });
        return best.middle;
    }

    /**
     * Best direction for a new bond of an atom.
     *
     * @param {Object} atom Atom.
     * @param {number} order Order of the new bond.
     * @returns {number} Angle.
     */
    getFreeAngle(atom, order) {
        const bonds = this.getBonds(atom);
        if (bonds.length !== 1 || bonds[0].order + order > 3) {
            return this.getGap(atom);
        }
        const back = getAngle(atom, this.getNeighbours(atom)[0]);
        const options = [back + 2 * Math.PI / 3, back - 2 * Math.PI / 3];
        const [first, second] = options.map((angle) => this.getCrowding(move(atom, angle)));
        return first <= second + 1e-6 ? options[0] : options[1];
    }

    /**
     * Add an atom that is bound to another one.
     *
     * @param {Object} atom Atom.
     * @param {string} element Symbol of the new atom.
     * @param {number} order Bond order.
     * @param {string} stereo The value wedge, dash or empty.
     * @returns {Object} New atom.
     */
    grow(atom, element, order, stereo) {
        const added = this.addAtom(element, move(atom, this.getFreeAngle(atom, order)));
        this.connect(atom, added, order, stereo);
        return added;
    }

    /**
     * Add a ring at a free place, at an atom or at a bond. Atoms that are already there become part of it.
     *
     * @param {Object} target Atom, bond, or place with x and y for the middle.
     * @param {number} size Number of atoms.
     * @param {boolean} aromatic Whether every other bond is double.
     * @returns {Object} An atom of the ring.
     */
    addRing(target, size, aromatic) {
        const radius = BOND_LENGTH / (2 * Math.sin(Math.PI / size));
        const ring = this.getRingPlaces(target, size, radius).map((place) =>
            this.atoms.find((atom) => getDistance(atom, place) < BOND_LENGTH * 0.3) ?? this.addAtom('C', place));
        const pairs = ring.map((atom, index) => [atom, ring[(index + 1) % size]]);
        const added = pairs.filter(([one, other]) => !this.findBond(one, other));
        added.forEach(([one, other]) => this.connect(one, other, 1));
        if (aromatic) {
            this.alternate(pairs, added);
        }
        return ring[0];
    }

    /**
     * Places for the atoms of a ring.
     *
     * @param {Object} target Atom, bond, or place with x and y for the middle.
     * @param {number} size Number of atoms.
     * @param {number} radius Distance of the atoms from the middle.
     * @returns {Object[]}
     */
    getRingPlaces(target, size, radius) {
        const turn = 2 * Math.PI / size;
        let [middle, start] = [target, -Math.PI / 2];
        if (target.from) {
            const {from, to} = target;
            const centre = {x: (from.x + to.x) / 2, y: (from.y + to.y) / 2};
            const height = radius * Math.cos(Math.PI / size);
            const sides = [1, -1].map((side) => move(centre, getAngle(from, to) + side * Math.PI / 2, height));
            middle = this.getCrowding(sides[0]) <= this.getCrowding(sides[1]) ? sides[0] : sides[1];
            start = getAngle(middle, from);
        } else if (target.id) {
            const angle = this.getGap(target);
            middle = move(target, angle, radius);
            start = angle + Math.PI;
        }
        return Array.from({length: size}, (value, index) => move(middle, start + index * turn, radius));
    }

    /**
     * Make every other bond of a ring double, as far as the atoms have no other double bonds.
     *
     * @param {Array[]} pairs Atoms of the bonds of the ring in order.
     * @param {Array[]} added Those of the new bonds, which can be changed.
     */
    alternate(pairs, added) {
        const isFree = (atom) => this.getBonds(atom).every((bond) => bond.order === 1);
        const options = [0, 1].map((offset) => pairs.filter((pair, index) => index % 2 === offset && added.includes(pair)
            && pair.every(isFree)));
        const best = options[1].length > options[0].length ? options[1] : options[0];
        best.forEach(([one, other]) => {
            this.findBond(one, other).order = 2;
        });
    }

    /**
     * Move atoms.
     *
     * @param {Object[]} atoms Atoms.
     * @param {number} x Distance to the right.
     * @param {number} y Distance down.
     */
    shift(atoms, x, y) {
        atoms.forEach((atom) => {
            atom.x += x;
            atom.y += y;
        });
    }

    /**
     * Move the structure into the middle of an area if a part of it is outside, and make it smaller if it does not fit.
     *
     * @param {number} width Width of the area.
     * @param {number} height Height of the area.
     */
    fit(width, height) {
        const margin = 25;
        const isInside = ({x, y}) => x >= margin && x <= width - margin && y >= margin && y <= height - margin;
        if (this.atoms.every(isInside)) {
            return;
        }
        const [left, top, right, bottom] = this.getBounds();
        const scale = Math.min(1, (width - 2 * margin) / (right - left || 1), (height - 2 * margin) / (bottom - top || 1));
        this.atoms.forEach((atom) => {
            atom.x = width / 2 + (atom.x - (left + right) / 2) * scale;
            atom.y = height / 2 + (atom.y - (top + bottom) / 2) * scale;
        });
    }

    /**
     * Smallest rectangle with all atoms.
     *
     * @returns {number[]} Left, top, right and bottom.
     */
    getBounds() {
        const [columns, rows] = [this.atoms.map((atom) => atom.x), this.atoms.map((atom) => atom.y)];
        return [Math.min(...columns), Math.min(...rows), Math.max(...columns), Math.max(...rows)];
    }
}
