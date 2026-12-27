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
 * Decides whether a copy of an answer in the browser is still of use.
 *
 * It is if the answer never arrived at the server, and nothing newer did, for example from another device. The clocks of two
 * machines can differ, so ages are compared: how long ago the server got an answer, and how long ago the copy was changed.
 *
 * @module     qtype_unichem/received
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* eslint-disable no-bitwise */

/**
 * An answer on the server has to be this much newer than the copy to replace it, in seconds. A slow server may date an answer
 * later than the changes that were made while it was on its way.
 */
const MARGIN = 30;

/** Address of the automatic saving of a quiz. */
const AUTOSAVE = '/mod/quiz/autosave.ajax.php';

/** @type {Array} Functions to call after an automatic saving. */
const listeners = [];

/** Both ages are rounded, and the page took some time. In seconds. */
const ROUNDING = 2;

/**
 * Short hash of a text, the same as in the class browser_copies.
 *
 * @param {string} text Text.
 * @returns {string}
 */
export const hash = (text) => {
    let code = 0x811c9dc5;
    for (let index = 0; index < text.length; index++) {
        code = Math.imul(code ^ text.charCodeAt(index), 0x01000193);
    }
    return (code >>> 0).toString(16);
};

/**
 * When this page was requested, by the clock of the browser.
 *
 * @returns {number|null} Null if the page is an old one from the cache, whose ages are of no use.
 */
const getRequestTime = () => {
    const entry = window.performance.getEntriesByType('navigation')[0];
    return !entry || entry.transferSize === 0 ? null : window.performance.timeOrigin + entry.requestStart;
};

/**
 * Whether a copy has something the server never got, and nothing newer has arrived there.
 *
 * @param {string} text Answer in the copy.
 * @param {number} time When the copy was changed, by the clock of the browser.
 * @param {Array[]} received Hashes and ages of the answers on the server, the latest first.
 * @returns {boolean}
 */
export const isUnsent = (text, time, received) => {
    const requested = getRequestTime();
    if (!received.length || requested === null) {
        return true;
    }
    const age = (requested - time) / 1000;
    const code = hash(text);
    // A negative age says nothing, as the clock was set back. Then an answer that has ever arrived is not sent again.
    const arrived = received.some(([one, seconds]) => one === code && (age < 0 || seconds <= age + ROUNDING));
    return !arrived && received[0][1] + MARGIN >= age;
};

/**
 * Listen to the automatic saving of a quiz. Moodle forgets an answer that was only saved automatically as soon as the next one
 * is the last regular one again, so later nobody could tell that it had arrived.
 *
 * @param {function(number): void} listener Gets the time when the saving began; what was changed before has arrived.
 */
export const onAutosave = (listener) => {
    listeners.push(listener);
    if (listeners.length > 1 || !window.Y?.on) {
        return;
    }
    const starts = new Map();
    window.Y.on('io:start', (id) => starts.set(id, Date.now()));
    window.Y.on('io:success', (id, response) => {
        const start = starts.get(id);
        starts.delete(id);
        if (start && response?.responseURL?.includes(AUTOSAVE) && /"status":\s*"OK"/.test(response.responseText)) {
            listeners.forEach((one) => one(start));
        }
    });
};
