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
 * Prepares questions for the Moodle App. The variable texts is set by the class qtype_unichem\output\mobile.
 *
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global texts */

const app = this;

const result = {
    componentInit: function() {
        if (!this.question) {
            return app.CoreQuestionHelperProvider.showComponentError(app.onAbort);
        }
        const root = document.createElement('div');
        root.innerHTML = this.question.html;
        const task = root.querySelector('.formulation');
        if (!task) {
            return app.CoreQuestionHelperProvider.showComponentError(app.onAbort);
        }

        const replace = (selector, text) => task.querySelectorAll(selector).forEach((element) => {
            const hint = document.createElement('p');
            hint.className = 'uch-apphint';
            hint.textContent = text;
            // An answer that was drawn in the browser must not get lost.
            element.replaceWith(hint, ...element.querySelectorAll('input[type="hidden"][name]'));
        });
        replace('.uch-canvas', texts.drawing);
        replace('.uch-plot, .uch-complexpicture', texts.picture);
        // Tools need the modules of the site, and the app adds the check of the sequence itself.
        task.querySelectorAll('.uch-ligands, .uch-tools, script, noscript, [name$=":sequencecheck"]').forEach((element) => element.remove());

        this.question.text = '<div class="que unichem">' + task.innerHTML + '</div>';
        return true;
    },
};

result;
