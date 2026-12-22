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
 * Keeps unsent answers in the storage of the browser tab, so that a lost connection or a reload loses nothing.
 *
 * A draft is only used if the answer on the page is one that this tab has had before. Anything else, such as an answer from
 * another device, is newer or was set on purpose.
 *
 * @module     qtype_unichem/draft
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {number} Largest number of answers to remember. */
const MAX_SEEN = 300;

/**
 * Short number for an answer.
 *
 * @param {string} text Answer.
 * @returns {string}
 */
const hash = (text) => {
    let [low, high] = [7, 11];
    for (let index = 0; index < text.length; index++) {
        low = (low * 31 + text.charCodeAt(index)) % 4294967291;
        high = (high * 37 + text.charCodeAt(index)) % 4294967279;
    }
    return low.toString(36) + high.toString(36);
};

/**
 * Draft of one answer.
 */
export default class Draft {
    /**
     * Constructor.
     *
     * @param {string} name Name of the answer field, which is different in each attempt.
     */
    constructor(name) {
        this.key = `qtype_unichem/${M.cfg.wwwroot}/${name}`;
        this.data = {value: null, seen: []};
        try {
            this.data = JSON.parse(window.sessionStorage.getItem(this.key)) ?? this.data;
        } catch (error) {
            // Without storage there are no drafts.
        }
    }

    /**
     * The draft, if it is newer than the answer on the page.
     *
     * @param {string} answer Answer on the page.
     * @returns {string|null}
     */
    restore(answer) {
        const {value, seen} = this.data;
        if (value !== null && value !== answer && seen.includes(hash(answer))) {
            return value;
        }
        this.data = {value: null, seen: [hash(answer)]};
        return null;
    }

    /**
     * Keep an answer.
     *
     * @param {string} value Answer.
     */
    save(value) {
        const code = hash(value);
        const seen = [...this.data.seen.filter((one) => one !== code), code].slice(-MAX_SEEN);
        this.data = {value, seen};
        try {
            window.sessionStorage.setItem(this.key, JSON.stringify(this.data));
        } catch (error) {
            // The storage is full or not allowed. The answer is still in the form.
        }
    }
}
