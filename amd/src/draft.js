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
 * Keeps unsent answers in the browser, so that a lost connection, a reload or the end of the session loses nothing.
 *
 * The storage of the tab is written at once. A second copy in the database of the browser outlives a new login.
 *
 * A draft is only used if the answer on the page is one that this browser has had before, the server never got the draft, and
 * nothing newer has arrived there, for example from another device.
 *
 * @module     qtype_unichem/draft
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {drop, dropAll, dropUntil, isFresh, load, put} from 'qtype_unichem/database';
import {hash, isUnsent, onAutosave} from 'qtype_unichem/received';

/** @type {Promise<void>|null} The copies from the database, put back into the storage of the tab. */
let ready = null;

/** @type {number} Largest number of answers to remember. */
const MAX_SEEN = 300;

/**
 * Start of the keys of all drafts of this site. The character at the end cannot be part of an address.
 *
 * @returns {string}
 */
const getSite = () => `qtype_unichem/${M.cfg.wwwroot}|`;

/**
 * Read a draft from the storage of the tab.
 *
 * @param {string} key Key.
 * @returns {Object|null} Null if there is none of this user, or an old one.
 */
const readTab = (key) => {
    try {
        const data = JSON.parse(window.sessionStorage.getItem(key));
        return data?.user === String(M.cfg.userId) && isFresh(data.time) ? data : null;
    } catch (error) {
        // Without storage there are no drafts.
        return null;
    }
};

/**
 * Delete drafts from the storage of the tab.
 *
 * @param {function(string): boolean} isUseless Gets a key.
 */
const cleanTab = (isUseless) => {
    try {
        Object.keys(window.sessionStorage).filter((key) => key.startsWith(getSite()) && isUseless(key))
            .forEach((key) => window.sessionStorage.removeItem(key));
    } catch (error) {
        // Without storage there are no drafts.
    }
};

/**
 * Write a draft into the storage of the tab.
 *
 * @param {string} key Key.
 * @param {Object} data Draft.
 */
const writeTab = (key, data) => {
    try {
        window.sessionStorage.setItem(key, JSON.stringify(data));
    } catch (error) {
        // The storage is full or not allowed. The answer is still in the form.
    }
};

/**
 * Put back what a new login has removed from the storage of the tab, and delete what is of no use any more. Drafts can be
 * opened afterwards. If there are two copies, the newer one counts.
 *
 * @returns {Promise<void>}
 */
export const prepare = () => {
    if (!ready) {
        cleanTab((key) => readTab(key) === null);
        ready = load(getSite(), String(M.cfg.userId)).then((entries) => entries
            .filter(([key, data]) => !(readTab(key)?.time >= data.time))
            .forEach(([key, data]) => writeTab(key, data)));
    }
    return ready;
};

/**
 * Delete the drafts of submitted attempts.
 *
 * @param {number[]} usages Ids of the question usages.
 * @returns {Promise<void>}
 */
export const forget = (usages) => {
    const starts = usages.map((usage) => `${getSite()}q${usage}:`);
    cleanTab((key) => starts.some((start) => key.startsWith(start)));
    return dropAll(starts);
};

/**
 * Draft of one answer.
 */
export class Draft {
    /**
     * Constructor.
     *
     * @param {string} name Name of the answer field, which is different in each attempt.
     */
    constructor(name) {
        this.key = getSite() + name;
        this.data = readTab(this.key) ?? {value: null, seen: []};
        onAutosave((start) => this.confirm(start));
    }

    /**
     * The draft, if the server has neither got it nor something newer.
     *
     * @param {string} answer Answer on the page.
     * @param {Array[]} received Answers that have arrived, see the module qtype_unichem/received.
     * @returns {string|null}
     */
    restore(answer, received) {
        const {value, seen, time} = this.data;
        if (value !== null && value !== answer && seen.includes(hash(answer)) && isUnsent(value, time, received)) {
            return value;
        }
        this.delete();
        this.data = {value: null, seen: [hash(answer)]};
        return null;
    }

    /**
     * Delete the draft if an automatic saving has included it.
     *
     * @param {number} start When the saving began.
     */
    confirm(start) {
        if (this.data.time <= start) {
            cleanTab((key) => key === this.key);
            dropUntil(this.key, start);
        }
    }

    /**
     * Delete the draft.
     */
    delete() {
        cleanTab((key) => key === this.key);
        drop(this.key);
    }

    /**
     * Keep an answer.
     *
     * @param {string} value Answer.
     */
    save(value) {
        const code = hash(value);
        const seen = [...this.data.seen.filter((one) => one !== code), code].slice(-MAX_SEEN);
        const user = String(M.cfg.userId);
        this.data = {value, seen, user, time: Date.now()};
        writeTab(this.key, this.data);
        put(this.key, user, this.data);
    }
}
