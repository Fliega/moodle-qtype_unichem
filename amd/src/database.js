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
 * A second copy of unsent answers in a small database of the browser.
 *
 * Moodle 5.3 empties the storage of the tab when somebody logs in. That is the moment the copy is needed after a session
 * has ended. No function throws: without the database, only the copy in the tab is left.
 *
 * @module     qtype_unichem/database
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Log from 'core/log';

const NAME = 'qtype_unichem';

const TABLE = 'answers';

/** Longest wait for the database, in milliseconds. */
const WAIT = 2000;

/** Copies are of use for one day at most. */
const LIFETIME = 86400000;

/** @type {Promise<IDBDatabase>|null} */
let database = null;

/**
 * Wait for the database.
 *
 * @param {IDBRequest} request Request.
 * @returns {Promise<*>} Result.
 */
const finish = (request) => new Promise((resolve, reject) => {
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
    window.setTimeout(() => reject(new Error('The database of the browser does not reply.')), WAIT);
});

/**
 * Open the database once.
 *
 * @returns {Promise<IDBDatabase>}
 */
const open = () => {
    if (!database) {
        const request = window.indexedDB.open(NAME, 1);
        request.onupgradeneeded = () => request.result.createObjectStore(TABLE);
        database = finish(request);
    }
    return database;
};

/**
 * Do something with the table.
 *
 * @param {function(IDBObjectStore): IDBRequest} action What to do.
 * @returns {Promise<*>} Result, or undefined after an error.
 */
const run = async(action) => {
    try {
        const opened = await open();
        return await finish(action(opened.transaction(TABLE, 'readwrite').objectStore(TABLE)));
    } catch (error) {
        Log.debug(error);
        return undefined;
    }
};

/**
 * Whether a copy is not older than one day. If the clock was set back since, the copy seems to come from the future.
 *
 * @param {number} time When it was changed.
 * @returns {boolean}
 */
export const isFresh = (time) => Math.abs(Date.now() - time) < LIFETIME;

/**
 * Keep a copy.
 *
 * @param {string} key Key.
 * @param {string} user Id of the user.
 * @param {Object} data Data with the time of the change.
 * @returns {Promise<void>}
 */
export const put = (key, user, data) => run((table) => table.put({user, data}, key));

/**
 * Delete a copy.
 *
 * @param {string} key Key.
 * @returns {Promise<void>}
 */
export const drop = (key) => run((table) => table.delete(key));

/**
 * Delete a copy, unless another tab has written a newer one.
 *
 * @param {string} key Key.
 * @param {number} time Time up to which changes are of no use any more.
 * @returns {Promise<void>}
 */
export const dropUntil = async(key, time) => {
    const entry = await run((table) => table.get(key));
    if (entry && !(entry.data.time > time)) {
        await drop(key);
    }
};

/**
 * All copies of a user. Those of others and old ones are deleted: the next person may use the same computer.
 *
 * @param {string} site Start of the keys. Other sites on the same host share the database, and their copies are left alone.
 * @param {string} user Id of the user.
 * @returns {Promise<Array>} Pairs of key and data.
 */
export const load = async(site, user) => {
    const keys = (await run((table) => table.getAllKeys()) ?? []).filter((key) => key.startsWith(site));
    const entries = await Promise.all(keys.map(async(key) => [key, await run((table) => table.get(key))]));
    const isUseful = (entry) => entry?.user === user && isFresh(entry.data.time);
    await Promise.all(entries.filter(([, entry]) => !isUseful(entry)).map(([key]) => drop(key)));
    return entries.filter(([, entry]) => isUseful(entry)).map(([key, {data}]) => [key, data]);
};

/**
 * Delete the copies whose keys have one of some starts.
 *
 * @param {string[]} starts Starts.
 * @returns {Promise<void>}
 */
export const dropAll = async(starts) => {
    const keys = await run((table) => table.getAllKeys()) ?? [];
    await Promise.all(keys.filter((key) => starts.some((start) => key.startsWith(start))).map(drop));
};
