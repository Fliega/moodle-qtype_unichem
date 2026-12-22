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
 * Goes through the recorded steps of an attempt.
 *
 * @module     qtype_unichem/replay
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Notification from 'core/notification';
import Pending from 'core/pending';
import Templates from 'core/templates';

/** @type {number} Milliseconds for which each step is shown when they are played. */
const PAUSE = 800;

/**
 * Player for the steps.
 */
class Replay {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/replay.
     */
    constructor(root) {
        this.root = root;
        this.links = [...root.querySelectorAll('[data-uch-step]')];
        this.state = root.querySelector('.uch-state');
        this.seek = root.querySelector('.uch-seek');
        this.playButton = root.querySelector('[data-uch-go="play"]');
        this.number = this.shown = Number(root.querySelector('[aria-current="step"]').dataset.uchStep);
        this.isPlaying = false;
        this.loading = null;
        this.seek.value = this.number;
        this.seek.addEventListener('input', () => this.stopAt(Number(this.seek.value)));
        const actions = {
            back: () => this.stopAt(this.number - 1),
            on: () => this.stopAt(this.number + 1),
            play: () => (this.isPlaying ? this.setPlaying(false) : this.play()),
        };
        root.querySelectorAll('[data-uch-go]').forEach((button) =>
            button.addEventListener('click', actions[button.dataset.uchGo]));
        root.querySelector('.uch-steps').addEventListener('click', (event) => {
            const link = event.target.closest('[data-uch-step]');
            if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
                event.preventDefault();
                this.stopAt(Number(link.dataset.uchStep));
            }
        });
        this.mark();
        root.querySelector('.uch-player').hidden = false;
    }

    /**
     * Stop playing and show a step.
     *
     * @param {number} number Number of the step.
     */
    stopAt(number) {
        this.setPlaying(false);
        this.show(number);
    }

    /**
     * Show a step. While one is loading, only the last one that is asked for comes next.
     *
     * @param {number} number Number of the step.
     * @returns {Promise<void>}
     */
    show(number) {
        this.number = Math.min(this.links.length, Math.max(1, number));
        this.seek.value = this.number;
        this.links.forEach((link, index) => {
            if (index + 1 === this.number) {
                link.setAttribute('aria-current', 'step');
                this.root.querySelector('.uch-moment').textContent = link.parentElement.querySelector('.uch-steptext').textContent;
            } else {
                link.removeAttribute('aria-current');
            }
        });
        this.root.querySelector('.uch-number').textContent = this.number;
        this.loading = this.loading ?? this.load();
        return this.loading;
    }

    /**
     * Load steps until the one that was asked for is shown.
     *
     * @returns {Promise<void>}
     */
    async load() {
        const pending = new Pending('qtype_unichem/replay');
        this.state.setAttribute('aria-busy', 'true');
        try {
            while (this.shown !== this.number) {
                const number = this.number;
                // Each request depends on where the user is by now.
                await this.loadStep(number);
                this.shown = number;
            }
            this.mark();
        } catch (error) {
            this.setPlaying(false);
            Notification.exception(error);
        } finally {
            this.loading = null;
            this.state.removeAttribute('aria-busy');
            pending.resolve();
        }
    }

    /**
     * Load the answer after a step.
     *
     * @param {number} step Number of the step.
     * @returns {Promise<void>}
     */
    loadStep(step) {
        const {uchContext, uchAttempt} = this.root.dataset;
        const args = {attempt: uchAttempt, step};
        // The promise of the fragment has two results, so it cannot be awaited.
        return new Promise((resolve, reject) => {
            Fragment.loadFragment('qtype_unichem', 'replay', Number(uchContext), args).then((html, js) => {
                Templates.replaceNodeContents(this.state, html, js);
                resolve();
                return html;
            }).catch(reject);
        });
    }

    /**
     * Mark the field that changed.
     */
    mark() {
        const field = this.links[this.shown - 1].dataset.uchField;
        const input = field && this.state.querySelector(`[name="${this.root.dataset.uchPrefix}${field}"]`);
        if (input) {
            (input.closest('.uch-canvas') ?? input).classList.add('uch-changed');
        }
    }

    /**
     * Change whether the steps are played.
     *
     * @param {boolean} isPlaying Whether they are.
     */
    setPlaying(isPlaying) {
        this.isPlaying = isPlaying;
        this.playButton.setAttribute('aria-pressed', String(isPlaying));
        this.playButton.classList.toggle('active', isPlaying);
    }

    /**
     * Show one step after the other, from the start if the last one is shown.
     *
     * @returns {Promise<void>}
     */
    async play() {
        this.setPlaying(true);
        let next = this.number === this.links.length ? 1 : this.number + 1;
        while (this.isPlaying && next <= this.links.length) {
            // The steps are shown one by one on purpose.
            await this.show(next);
            await new Promise((resolve) => window.setTimeout(resolve, PAUSE));
            next = this.number + 1;
        }
        this.setPlaying(false);
    }
}

/**
 * Start the player.
 *
 * @param {string} id Id of the element.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (root) {
        new Replay(root);
    }
};
