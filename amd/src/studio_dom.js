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
 * Small helpers of the visual editor: elements of the page, and values of a definition as text.
 *
 * @module     qtype_unichem/studio_dom
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Make an element.
 *
 * @param {string} name Name of the element.
 * @param {Object} attributes Attributes. With true they are set without a value, with false, null or undefined left out.
 * @param {...(Node|string|null)} children Contents.
 * @returns {HTMLElement}
 */
export const make = (name, attributes = {}, ...children) => {
    const element = document.createElement(name);
    Object.entries(attributes).forEach(([key, value]) => {
        if (value !== false && value !== null && value !== undefined) {
            element.setAttribute(key, value === true ? '' : value);
        }
    });
    element.append(...children.filter((child) => child !== null));
    return element;
};

/**
 * Make a button.
 *
 * @param {string} text Text.
 * @param {Function} action What it does.
 * @param {Object} attributes Attributes.
 * @returns {HTMLButtonElement}
 */
export const makeButton = (text, action, attributes = {}) => {
    const button = make('button', {type: 'button', 'class': 'btn btn-secondary btn-sm', ...attributes}, text);
    button.addEventListener('click', action);
    return button;
};

/**
 * Fill the placeholders of a text.
 *
 * @param {string} text Text with placeholders such as {a}.
 * @param {Object} values Values by name.
 * @returns {string}
 */
export const fill = (text, values) => Object.entries(values).reduce((filled, [name, value]) =>
    filled.replaceAll(`{${name}}`, value), text);

/**
 * Read a number, also with a decimal comma. Anything else, such as a placeholder of a random variant, stays a text. So does
 * 1,500, which can mean two numbers: the check of the task asks for a clear one.
 *
 * @param {string} text Text.
 * @returns {number|string}
 */
export const readNumber = (text) => {
    const trimmed = text.trim();
    const isUnclear = /^[+-]?0*[1-9]\d{0,2},\d{3}$/.test(trimmed);
    const number = isUnclear ? NaN : Number(trimmed.replace(/^([+-]?\d*),(\d+)/, '$1.$2'));
    return trimmed !== '' && Number.isFinite(number) ? number : trimmed;
};

/**
 * Read a list of numbers. In "0,5 1 2,5" the commas are decimal commas, in "1, 2, 5" and "1,2,5" they separate.
 *
 * @param {string} text Text.
 * @returns {Array}
 */
export const readNumbers = (text) => {
    const isSeparatedOtherwise = /[\s;]/.test(text.trim()) && !/,(?!\d)/.test(text) && !/,\d+,/.test(text);
    return text.split(isSeparatedOtherwise ? /[\s;]+/ : /[\s,;]+/).filter(Boolean).map(readNumber);
};

/**
 * Write a value into a text field.
 *
 * @param {*} value Value.
 * @returns {string}
 */
export const write = (value) => {
    if (value === undefined || value === null) {
        return '';
    }
    return Array.isArray(value) ? value.map(write).join(', ') : String(value);
};

/**
 * Set a property, or remove it if there is no value.
 *
 * @param {Object} owner Object.
 * @param {string} key Name of the property.
 * @param {*} value Value.
 */
export const setValue = (owner, key, value) => {
    if (value === '' || value === undefined || (Array.isArray(value) && !value.length)) {
        delete owner[key];
    } else {
        owner[key] = value;
    }
};

/**
 * A name that no entry has yet.
 *
 * @param {string} name Name to start with.
 * @param {Object[]} entries Entries.
 * @param {string} key Property with the name.
 * @returns {string}
 */
export const getFreeName = (name, entries, key) => {
    const taken = new Set(entries.map((entry) => String(entry?.[key]).toLowerCase()));
    const base = name.replace(/\d+$/, '');
    let free = name;
    for (let number = 2; taken.has(free.toLowerCase()); number++) {
        free = base + number;
    }
    return free;
};
