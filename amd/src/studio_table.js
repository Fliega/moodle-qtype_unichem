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
 * Table of cells in the visual editor, for ICE tables and similar tasks.
 *
 * @module     qtype_unichem/studio_table
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fill, getFreeName, make, makeButton, write} from 'qtype_unichem/studio_dom';

/** @type {string[]} Properties of cells that students fill in. */
const KEY_PROPERTIES = ['expected', 'unit', 'unit_shown', 'sigfigs', 'weight', 'tolerance', 'feedback'];

/**
 * Names of the rows or columns, in the order in which they come first.
 *
 * @param {Object[]} cells Cells.
 * @param {string} key Property with the name: row or column.
 * @returns {string[]}
 */
const getNames = (cells, key) => [...new Set(cells.filter((cell) => cell?.row && cell?.column).map((cell) => cell[key]))];

/**
 * Build the table.
 *
 * @param {Fields} fields Builder of fields.
 * @param {Object} field Field of the cells.
 * @param {Object} owner Object with the cells.
 * @param {Object} context Context of the field.
 * @returns {HTMLElement}
 */
export const renderTable = (fields, field, owner, context) => {
    const {texts} = fields;
    const cells = Array.isArray(owner[field.key]) ? owner[field.key] : [];
    const names = {row: getNames(cells, 'row'), column: getNames(cells, 'column')};
    const other = {row: 'column', column: 'row'};
    const getId = (...path) => fields.getId([...context.path, 'table', ...path]);

    const makeCell = (row, column) => ({
        'cell_id': getFreeName('c1', cells, 'cell_id'), row, column, expected: '', unit: 'M', 'unit_shown': true, weight: 1,
    });

    const add = (key) => {
        const name = getFreeName(`${texts['studio' + key]} 1`, names[key].map((one) => ({name: one})), 'name');
        const others = names[other[key]].length ? names[other[key]] : [`${texts['studio' + other[key]]} 1`];
        context.change(() => {
            others.forEach((one) => cells.push(makeCell(...(key === 'row' ? [name, one] : [one, name]))));
            owner[field.key] = cells;
        }, true, getId(key, names[key].length));
    };

    const makeHeader = (key, name, index) => {
        const input = make('input', {
            type: 'text', id: getId(key, index), 'class': 'form-control', autocomplete: 'off',
            'aria-label': fill(texts.studionameof, {a: `${texts['studio' + key]} ${index + 1}`}),
        });
        input.value = name;
        input.addEventListener('change', () => {
            const value = input.value.trim();
            // Two rows or columns with the same name would become one.
            if (!value || names[key].includes(value)) {
                input.value = name;
                return;
            }
            context.change(() => cells.filter((cell) => cell?.[key] === name).forEach((cell) => {
                cell[key] = value;
            }), true);
        });
        const remove = makeButton('\u00d7', () => context.change(() => {
            cells.splice(0, cells.length, ...cells.filter((cell) => cell?.[key] !== name));
        }, true, getId('add', key)), {
            'class': 'btn btn-outline-danger btn-sm', 'aria-label': fill(texts.studioremovename, {a: name}),
        });
        return make('th', {scope: key === 'row' ? 'row' : 'col'}, make('div', {'class': 'uch-studio-header'}, input, remove));
    };

    const makeField = (row, column, rowindex, columnindex) => {
        const cell = cells.find((one) => one?.row === row && one?.column === column);
        const isGiven = cell?.given !== undefined;
        const id = getId('cell', rowindex, columnindex);
        const place = `${row}, ${column}`;
        const input = make('input', {type: 'text', id, 'class': 'form-control', autocomplete: 'off', 'aria-label': place});
        input.value = write(cell?.given ?? cell?.expected);
        const box = make('input', {
            type: 'checkbox', id: id + '-given', 'class': 'form-check-input', 'aria-label': `${place}: ${texts.studiogiven}`,
        });
        box.checked = isGiven;
        const store = () => context.change(() => {
            const target = cell ?? makeCell(row, column);
            if (!cell) {
                cells.push(target);
            }
            const unit = target.unit ? ` ${target.unit}` : '';
            if (box.checked && !isGiven) {
                // What students see has its unit in the text.
                target.given = input.value.trim() + (input.value.trim() && target.unit_shown ? unit : '');
                KEY_PROPERTIES.forEach((key) => delete target[key]);
            } else if (box.checked) {
                target.given = input.value.trim();
            } else {
                delete target.given;
                const [, number, rest] = input.value.trim().match(/^(\S*)\s*(.*)$/);
                target.expected = number;
                target.unit = isGiven ? rest || 'M' : target.unit;
                Object.assign(target, {'unit_shown': target.unit_shown ?? (isGiven || undefined)});
            }
        }, true);
        input.addEventListener('change', store);
        box.addEventListener('change', store);
        return make('td', {}, input, make('label', {'class': 'small', 'for': id + '-given'}, box, ' ', texts.studiogiven));
    };

    const headers = names.column.map((name, index) => makeHeader('column', name, index));
    const table = names.row.length ? make(
        'div', {'class': 'table-responsive', tabindex: '0', role: 'region', 'aria-label': texts.studiotable},
        make(
            'table', {'class': 'table table-sm uch-studio-table'},
            make('thead', {}, make('tr', {}, make('td', {}), ...headers)),
            make('tbody', {}, ...names.row.map((row, rowindex) => make(
                'tr', {},
                makeHeader('row', row, rowindex),
                ...names.column.map((column, index) => makeField(row, column, rowindex, index))
            )))
        )
    ) : null;
    return fields.frame(
        texts.studiotable,
        table,
        makeButton(texts.studioaddrow, () => add('row'), {id: getId('add', 'row')}),
        ' ',
        makeButton(texts.studioaddcolumn, () => add('column'), {id: getId('add', 'column')})
    );
};
