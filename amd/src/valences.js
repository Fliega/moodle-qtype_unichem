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
 * How many bonds atoms can have and how many hydrogen atoms they get. The numbers come from the server.
 *
 * @module     qtype_unichem/valences
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Valences of the elements.
 */
export default class Valences {
    /**
     * Constructor.
     *
     * @param {Object} data Data of the server.
     * @param {string} data.symbols Symbols in the order of the atomic numbers, with spaces between them.
     * @param {Object} data.valences Valences in rising order by atomic number.
     * @param {number[]} data.filled Elements that get hydrogen atoms where bonds are missing.
     */
    constructor({symbols, valences, filled}) {
        this.symbols = symbols.split(' ');
        this.valences = valences;
        this.filled = filled;
    }

    /**
     * The symbol with the right upper and lower case.
     *
     * @param {string} text Text.
     * @returns {string} Empty if there is no such element.
     */
    findElement(text) {
        const wanted = text.trim().toLowerCase();
        return this.symbols.find((symbol) => symbol.toLowerCase() === wanted) ?? '';
    }

    /**
     * Valences of an atom. A charged atom behaves like the neutral element with the same number of electrons.
     *
     * @param {Object} atom Atom.
     * @returns {number[]} Empty if any number of bonds is accepted.
     */
    getValences(atom) {
        const number = this.symbols.indexOf(atom.element) + 1;
        return this.valences[number] ? this.valences[number - atom.charge] ?? [] : [];
    }

    /**
     * Hydrogen atoms that an atom gets.
     *
     * @param {Object} atom Atom.
     * @param {number} bonds Sum of its bond orders.
     * @returns {number}
     */
    countHydrogens(atom, bonds) {
        if (!this.filled.includes(this.symbols.indexOf(atom.element) + 1)) {
            return 0;
        }
        const valence = this.getValences(atom).find((value) => value >= bonds) ?? bonds;
        return Math.max(0, valence - bonds - atom.radical);
    }

    /**
     * Whether an atom has more bonds than it can have.
     *
     * @param {Object} atom Atom.
     * @param {number} bonds Sum of its bond orders.
     * @returns {boolean}
     */
    isExceeded(atom, bonds) {
        const valences = this.getValences(atom);
        return valences.length > 0 && bonds > Math.max(...valences);
    }
}
