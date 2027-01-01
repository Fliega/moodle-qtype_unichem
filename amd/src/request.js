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
 * Requests of the editing form.
 *
 * The module core/ajax leads to the login page when the session has ended, and everything typed into the form is lost.
 * Here the request fails with a message, and the form stays open.
 *
 * @module     qtype_unichem/request
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Config from 'core/config';
import Fragment from 'core/fragment';
import Log from 'core/log';
import Notification from 'core/notification';
import {prefetchStrings} from 'core/prefetch';
import {getStrings} from 'core/str';

/** Longest wait for a reply, in milliseconds. */
const TIMEOUT = 60000;

// Without a connection, the texts about it could not be loaded any more.
prefetchStrings('qtype_unichem', ['noconnection', 'noconnectiontitle']);

/**
 * Calls a web service.
 *
 * @param {String} methodname Name of the function.
 * @param {Object} args Arguments.
 * @returns {Promise<Object>} Result.
 */
export const callService = async(methodname, args) => {
    const abort = new AbortController();
    const timer = setTimeout(() => abort.abort(), TIMEOUT);
    try {
        const response = await fetch(`${Config.wwwroot}/lib/ajax/service.php?sesskey=${Config.sesskey}&info=${methodname}`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify([{index: 0, methodname, args}]),
            signal: abort.signal,
        });
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        const reply = await response.json();
        const result = Array.isArray(reply) ? reply[0] : reply;
        if (result.error) {
            throw result.exception ?? result;
        }
        return result.data;
    } finally {
        clearTimeout(timer);
    }
};

/**
 * Loads a fragment of the plugin.
 *
 * @param {String} callback Name of the fragment.
 * @param {Number} contextid Context.
 * @param {Object} params Parameters.
 * @returns {Promise<Object>} The html, and the js that belongs to it.
 */
export const requestFragment = async(callback, contextid, params) => {
    const args = Object.entries(params).map(([name, value]) => ({name, value}));
    const data = await callService('core_get_fragment', {component: 'qtype_unichem', callback, contextid, args});
    return {html: data.html, js: Fragment.processCollectedJavascript(data.javascript)};
};

/**
 * Tell why a request failed.
 *
 * Moodle explains its own errors. Everything else, such as no connection, a server that is down or a page instead of data, has
 * only a technical text, so people get a plain one.
 *
 * @param {Error|Object} error What callService() has thrown.
 */
export const showError = async(error) => {
    Log.error(error);
    if (error.errorcode) {
        Notification.exception(error);
        return;
    }
    const keys = ['noconnectiontitle', 'noconnection'];
    const [title, message] = await getStrings(keys.map((key) => ({key, component: 'qtype_unichem'})));
    Notification.alert(title, message);
};
