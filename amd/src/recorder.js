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
 * Records the steps in which a student works on an answer and sends them to the server from time to time.
 *
 * Nothing here may disturb the attempt: steps that cannot be sent wait in the storage of the browser tab, and errors stay silent.
 *
 * @module     qtype_unichem/recorder
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';

/** @type {number} Milliseconds between two requests, plus up to a third so that a class does not send all at once. */
const INTERVAL = 30000;

/** @type {number} Largest number of steps in one request, as on the server. */
const MAX_BATCH = 100;

/** @type {number} Largest size of a request that a browser sends while the page closes. */
const MAX_BEACON = 60000;

/** @type {number} Largest size of the steps in the storage. Unsent drawings need room as well. */
const MAX_STORED = 1000000;

/** @type {number} Longest answer that is always sent as a whole. */
const SHORT = 200;

/** @type {number} After so many changes a long answer is sent as a whole, in case a step got lost. */
const WHOLE_AFTER = 40;

/** @type {number} Longest wait for a reply, in milliseconds. */
const TIMEOUT = 50000;

/** @type {string[]} Errors that say that the login has ended. */
const LOGGED_OUT = ['servicerequireslogin', 'requireloginerror', 'invalidsesskey'];

/** @type {string[]} Errors that go away, besides those. */
const TEMPORARY = ['locktimeout', 'sitemaintenance', 'dmlwriteexception', 'dmlreadexception', 'ddlexception', 'dbconnectionfailed'];

/**
 * What changed in an answer. The texts of long answers have to be plain ASCII, as PHP counts bytes.
 *
 * @param {string} before Answer before.
 * @param {string} after Answer after.
 * @returns {Object} The new value, or the part that was replaced with the size of the result.
 */
const compare = (before, after) => {
    if (after.length <= SHORT || !/^[\x20-\x7e]*$/.test(before + after)) {
        return {value: after};
    }
    const shorter = Math.min(before.length, after.length);
    let at = 0;
    while (at < shorter && before[at] === after[at]) {
        at++;
    }
    let same = 0;
    while (same < shorter - at && before[before.length - 1 - same] === after[after.length - 1 - same]) {
        same++;
    }
    return {at, cut: before.length - at - same, put: after.slice(at, after.length - same), size: after.length};
};

/**
 * Steps that wait to be sent, of all questions in this browser tab.
 */
class Queue {
    /**
     * Constructor.
     */
    constructor() {
        this.key = `qtype_unichem/${M.cfg.wwwroot}/steps`;
        this.steps = [];
        this.stopped = new Set();
        this.isSending = false;
        this.isLoggedOut = false;
        try {
            this.steps = JSON.parse(window.sessionStorage.getItem(this.key)) ?? [];
        } catch (error) {
            // Without storage, only the steps of this page are sent.
        }
        window.setInterval(() => this.send(), INTERVAL * (1 + Math.random() / 3));
        document.addEventListener('visibilitychange', () => {
            if (this.isLoggedOut && !document.hidden) {
                this.send();
            }
        });
    }

    /**
     * Keep the steps in the browser.
     */
    store() {
        try {
            let json = JSON.stringify(this.steps);
            while (json.length > MAX_STORED) {
                this.steps = this.steps.slice(Math.ceil(this.steps.length / 2));
                json = JSON.stringify(this.steps);
            }
            window.sessionStorage.setItem(this.key, json);
        } catch (error) {
            // The steps are still in memory.
        }
    }

    /**
     * Add a step.
     *
     * @param {Object} step Step with attemptid, pageload, seq, time, action and delta.
     */
    add(step) {
        if (!this.stopped.has(step.attemptid)) {
            this.steps.push(step);
            this.store();
        }
    }

    /**
     * Address of the web service.
     *
     * @returns {string}
     */
    getUrl() {
        return `${M.cfg.wwwroot}/lib/ajax/service.php?sesskey=${M.cfg.sesskey}&info=qtype_unichem_record_steps`;
    }

    /**
     * Request with some steps. The server gets their age because the clock of the computer can be wrong.
     *
     * @param {Object[]} batch Steps.
     * @returns {string}
     */
    write(batch) {
        const now = Date.now();
        const steps = batch.map(({time, ...step}) => ({...step, age: Math.max(0, now - time)}));
        return JSON.stringify([{index: 0, methodname: 'qtype_unichem_record_steps', args: {steps}}]);
    }

    /**
     * Send the oldest steps. If that fails, they are sent again later. The server ignores those that it already has.
     *
     * The module core/ajax is not used because it can leave the page when the session is over.
     *
     * @returns {Promise<void>}
     */
    async send() {
        // While somebody logs in again in another tab, a request with the old session would end the new one: Moodle answers it
        // with a cookie of an empty session. So a page that nobody sees waits.
        if (this.isSending || !this.steps.length || (this.isLoggedOut && document.hidden)) {
            return;
        }
        const pending = new Pending('qtype_unichem/recorder');
        this.isSending = true;
        const batch = this.steps.slice(0, MAX_BATCH);
        // Without an end, one request that gets no reply would stop all others.
        const abort = new AbortController();
        const timer = window.setTimeout(() => abort.abort(), TIMEOUT);
        try {
            const headers = {'Content-Type': 'application/json'};
            const response = await window.fetch(this.getUrl(), {
                method: 'POST', headers, body: this.write(batch), signal: abort.signal,
            });
            this.settle(batch, await response.json());
        } catch (error) {
            // No connection. The steps stay in the queue.
        } finally {
            window.clearTimeout(timer);
            this.isSending = false;
            pending.resolve();
        }
    }

    /**
     * Take the steps that need not be sent again out of the queue.
     *
     * @param {Object[]} batch Steps that were sent.
     * @param {Object|Object[]} reply Reply of the server. An error that concerns the whole request comes without a list.
     */
    settle(batch, reply) {
        const [result] = [reply].flat();
        const code = result?.exception?.errorcode ?? result?.errorcode;
        this.isLoggedOut = LOGGED_OUT.includes(code);
        if (result?.error === false) {
            result.data.stopped.forEach((id) => this.stopped.add(id));
        } else if (!code || this.isLoggedOut || TEMPORARY.includes(code)) {
            return;
        }
        // Steps that the server refuses for good, such as those for a quiz that is hidden by now, must not hold up the others.
        this.steps = this.steps.filter((step) => !batch.includes(step) && !this.stopped.has(step.attemptid));
        this.store();
    }

    /**
     * Send steps while the page closes. Nobody can wait for the answer, so they also stay in the queue.
     */
    sendLast() {
        let batch = this.steps.slice(0, MAX_BATCH);
        let body = this.write(batch);
        while (body.length > MAX_BEACON && batch.length > 1) {
            batch = batch.slice(0, Math.floor(batch.length / 2));
            body = this.write(batch);
        }
        if (batch.length && !this.isLoggedOut) {
            navigator.sendBeacon?.(this.getUrl(), new Blob([body], {type: 'application/json'}));
        }
    }
}

/** @type {Queue|null} Queue for all questions of the page. */
let queue = null;

/**
 * Records the steps in one question.
 */
class Recorder {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/task.
     * @param {number} attemptid Id of the question attempt.
     * @param {string} prefix Start of the field names.
     */
    constructor(root, attemptid, prefix) {
        this.attemptid = attemptid;
        this.prefix = prefix;
        this.seq = 0;
        this.time = 0;
        this.changes = 0;
        this.pageload = [...window.crypto.getRandomValues(new Uint32Array(3))]
            .map((number) => number.toString(36)).join('').padEnd(8, '0').slice(0, 16);
        this.values = {};
        root.querySelectorAll('[name]').forEach((input) => {
            if (input.name.startsWith(prefix)) {
                this.values[input.name.slice(prefix.length)] = input.value;
            }
        });
        this.log('open', Object.fromEntries(Object.entries(this.values).filter(([, value]) => value !== '')));
        root.addEventListener('change', (event) => this.handleChange(event.target));
        window.addEventListener('pagehide', () => {
            this.log('leave', {});
            // The last question of the page sends the steps of all.
            queue.sendLast();
        });
    }

    /**
     * Add a step.
     *
     * @param {string} action What happened.
     * @param {Object} delta Change of the answer.
     */
    log(action, delta) {
        // The clock can be set back.
        this.time = Math.max(this.time, Date.now());
        const {attemptid, pageload, time} = this;
        queue.add({attemptid, pageload, seq: this.seq, time, action, delta: JSON.stringify(delta)});
        this.seq++;
    }

    /**
     * A field changed.
     *
     * @param {HTMLInputElement|HTMLSelectElement} input Field.
     */
    handleChange(input) {
        const field = input.name?.startsWith(this.prefix) ? input.name.slice(this.prefix.length) : '';
        const before = this.values[field];
        if (!field || before === input.value) {
            return;
        }
        this.values[field] = input.value;
        this.changes++;
        const isWhole = before === undefined || this.changes % WHOLE_AFTER === 0;
        this.log('change', {field, ...(isWhole ? {value: input.value} : compare(before, input.value))});
    }
}

/**
 * Start to record a question.
 *
 * @param {string} id Id of the element.
 * @param {number} attemptid Id of the question attempt.
 * @param {string} prefix Start of the field names.
 */
export const init = (id, attemptid, prefix) => {
    const root = document.getElementById(id);
    if (root) {
        queue = queue ?? new Queue();
        new Recorder(root, attemptid, prefix);
    }
};
