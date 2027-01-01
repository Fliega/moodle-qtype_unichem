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
 * A question with the answers yes and no.
 *
 * @module     qtype_unichem/confirm
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Log from 'core/log';
import ModalEvents from 'core/modal_events';
import Notification from 'core/notification';

/**
 * Asks before something happens.
 *
 * Closing the window with Escape or with the cross means no. saveCancelPromise() of core/notification gives no answer then in
 * some versions of Moodle, and whoever waits for it waits for ever.
 *
 * @param {string} title Title of the window.
 * @param {string} question Question.
 * @param {string} yes Button that agrees.
 * @param {HTMLElement|null} triggerElement Element that gets the focus afterwards.
 * @returns {Promise<boolean>}
 */
export const confirm = (title, question, yes, triggerElement = null) => new Promise((resolve) => {
    // Only the first answer counts: the window is also hidden after a yes.
    Notification.saveCancel(title, question, yes, () => resolve(true), () => resolve(false), {triggerElement})
        .then((modal) => modal.getRoot().on(ModalEvents.hidden, () => resolve(false)))
        .catch((error) => {
            Log.error(error);
            resolve(false);
        });
});
