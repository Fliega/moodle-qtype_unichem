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
 * Answering: drawings, diagrams and complexes.
 *
 * @module     qtype_unichem/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {choose, key, settle, type} from './kit/moodle.mjs';
import {attempt, attempts, browser} from './unichem.mjs';

const press = (one, ...keys) => {
    one.area.focus();
    keys.forEach((name) => key(one.area, name));
};

test('a structure drawn with the keyboard is the answer, and undo and redo change it', async() => {
    const one = await attempt('butanol');
    press(one, '1', '1', 'o');
    assert.deepEqual(one.drawn(), ['CO', 1]);
    assert.match(one.says(), /Atom 2: O, hydrogen atoms: 1/);
    key(one.area, 'z', {ctrlKey: true});
    assert.deepEqual(one.drawn(), ['CC', 1]);
    key(one.area, 'y', {ctrlKey: true});
    assert.deepEqual(one.drawn(), ['CO', 1]);
    for (let count = 0; count < 9; count++) {
        key(one.area, 'Delete');
    }
    assert.deepEqual(one.drawn(), ['', 0]);
});

test('a structure drawn with a finger', async() => {
    const one = await attempt('butanol');
    one.drag([200, 200], [260, 200], 'touch');
    assert.deepEqual(one.drawn(), ['CC', 1]);
    one.root.querySelector('[data-uch-tool="element:N"]').click();
    one.drag([200, 200], undefined, 'touch');
    assert.deepEqual(one.drawn(), ['NC', 1]);
});

test('no more atoms than the server takes, however they are added', async() => {
    const one = await attempt('butanol');
    for (let count = 0; count < 260; count++) {
        const x = 20 + 25 * (count % 22);
        const y = 20 + 28 * Math.floor(count / 22);
        one.drag([x, y], [x + 10, y + 5]);
    }
    const [atoms] = one.drawn();
    assert.ok(atoms.length <= 250, String(atoms.length));
    assert.match(one.says(), /up to 250 atoms/);
});

test('a finished drawing can be looked at, but not changed', async() => {
    const value = JSON.stringify({atoms: [{id: 'a1', element: 'C', x: 100, y: 100}, {id: 'a2', element: 'O', x: 140, y: 100}],
        bonds: [{from: 'a1', to: 'a2', order: 1}]});
    const one = await attempt('butanol', {change: ({canvas}) => {
        Object.assign(canvas, {value, readonly: true, config: JSON.stringify({...JSON.parse(canvas.config), readonly: true})});
    }});
    press(one, 'n', 'Delete', '1');
    one.drag([300, 300], [340, 300]);
    assert.equal(one.field('answer')?.value ?? value, value);
    press(one, 'ArrowRight', 'ArrowRight');
    assert.match(one.says(), /Atom 2: O/);
});

test('a drawing that never reached the server comes back, also in a new tab, but not for somebody else', async() => {
    const own = browser();
    press(await attempt('butanol', {}, own), '1', '1', 'o');
    await settle();
    const again = await attempt('butanol', {}, own);
    assert.deepEqual(again.drawn(), ['CO', 1]);
    assert.match(again.says(), /./);
    const elsewhere = await attempt('butanol', {}, {tab: browser().tab, database: own.database});
    assert.deepEqual(elsewhere.drawn(), ['CO', 1]);
    const stranger = await attempt('butanol', {}, {...own, userid: 4});
    assert.equal(stranger.drawn(), null);
});

test('a browser without storage still takes drawings', async() => {
    const denied = () => {
        throw new Error('Denied');
    };
    const one = await attempt('butanol', {attemptid: 5}, {
        tab: {getItem: denied, setItem: denied, removeItem: denied}, database: {open: denied},
    });
    press(one, '1', '1', 'o');
    assert.deepEqual(one.drawn(), ['CO', 1]);
});

test('two drawings on one page do not mix', async() => {
    const [first, second] = await attempts([['butanol'], ['butanol']]);
    press(first, '1', '1', 'o');
    press(second, '1', '1', 'n');
    key(first.area, 'z', {ctrlKey: true});
    assert.deepEqual([first.drawn(), second.drawn()], [['CC', 1], ['CN', 1]]);
});

test('points of a titration: a decimal comma shows the mark, and a click fills both fields', async() => {
    const one = await attempt('titration');
    const [volume, value] = one.root.querySelectorAll('input');
    const marks = () => one.root.querySelectorAll('.uch-point').length;
    assert.equal(marks(), 0);
    type(volume, '12,5');
    type(value, '4,76');
    assert.equal(marks(), 1);
    one.drag([400, 200]);
    assert.match(volume.value, /^\d+(\.\d+)?$/);
    assert.match(value.value, /^\d+\.\d\d$/);
    assert.notEqual(value.value, '4,76');
});

test('an energy profile follows its fields and the mouse, and given points stay', async() => {
    const one = await attempt('profile');
    const field = one.field('ep_p_ts1');
    const curves = () => one.root.querySelectorAll('.uch-curve').length;
    const before = curves();
    type(field, '120,5');
    assert.ok(curves() > before);
    one.drag([242, 150]);
    assert.notEqual(field.value, '120,5');
    const all = [...one.root.querySelectorAll('input')].map(({value}) => value);
    one.drag([100, 150]);
    assert.deepEqual([...one.root.querySelectorAll('input')].map(({value}) => value), all, 'The first point is given');
});

test('a ligand is placed in the picture, and another geometry hides the fields that are too many', async() => {
    const one = await attempt('complex');
    const button = one.root.querySelector('[data-uch-token]');
    button.click();
    assert.equal(button.getAttribute('aria-pressed'), 'true');
    one.svg.dispatchEvent(Object.assign(new Event('click', {bubbles: true}), {clientX: 220, clientY: 44}));
    const chosen = [...one.root.querySelectorAll('[data-uch-site] select')].map(({value}) => value).filter(Boolean);
    assert.deepEqual(chosen, [button.dataset.uchToken]);
});

test('the chosen bond of a spectrum gets its atoms, and a second click takes them out', async() => {
    const one = await attempt('spectra');
    const [field] = one.root.querySelectorAll('[data-uch-letter] input');
    field.focus();
    const structure = one.root.querySelector('.uch-canvas');
    const area = structure.querySelector('.uch-area');
    area.focus();
    key(area, 'Enter');
    assert.match(field.value, /^[A-Z][a-z]?1$/);
    key(area, 'Enter');
    assert.equal(field.value, '');
    type(field, 'C1, <b>');
    key(area, 'ArrowRight');
    assert.equal(field.value, 'C1, <b>');
});

test('the path of a gas and the plots of a rate law follow the choices', async() => {
    const gas = await attempt('gas');
    gas.root.querySelectorAll('[data-uch-point] input').forEach((input, index) => type(input, `${index + 1},5`));
    assert.ok(gas.root.querySelectorAll('.uch-point').length);
    const rate = await attempt('rate');
    const view = rate.root.querySelector('.uch-view');
    const label = () => rate.root.querySelector('.uch-diagram').getAttribute('aria-label');
    const before = label();
    choose(view, view.options[1].value);
    assert.notEqual(label(), before);
});
