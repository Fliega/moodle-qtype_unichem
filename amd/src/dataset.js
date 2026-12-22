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
 * Diagrams of a table with values, of which one at a time is shown.
 *
 * @module     qtype_unichem/dataset
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {init as initPlot} from 'qtype_unichem/plot';

/**
 * Start the diagrams.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<void>}
 */
export const init = async(id) => {
    const plot = await initPlot(`${id}-plot`);
    const select = document.getElementById(id)?.querySelector('.uch-view');
    if (!plot || !select) {
        return;
    }
    const show = () => {
        const [option] = select.selectedOptions;
        plot.change(JSON.parse(option.dataset.uchConfig), option.textContent);
    };
    select.addEventListener('change', show);
    // Browsers can keep the choice after a reload.
    show();
};
