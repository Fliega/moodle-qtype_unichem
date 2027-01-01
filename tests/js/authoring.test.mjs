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
 * Writing questions: the visual editor, drawings of the key and random variants.
 *
 * @module     qtype_unichem/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {choose, key, refusal, seen, server, settle} from './kit/moodle.mjs';
import {TASKS, dialogue, form} from './unichem.mjs';

const CHECK = 'qtype_unichem_check_definition';
const TEMPLATE = 'qtype_unichem_read_template';
const STRUCTURE = 'qtype_unichem_read_structure';
const SPECTRUM = 'qtype_unichem_read_spectrum';
const FRAGMENT = 'core_get_fragment';
const {ice, structure, spectra} = TASKS.definitions;
const ARRHENIUS = {mode: 'kinetics', arrhenius: {temperatures: [300, 310], constants: [1, 2]}};
const drawing = (...elements) => JSON.stringify({
    atoms: elements.map((element, index) => ({id: `a${index + 1}`, element, x: 100 + 40 * index, y: 100})), bonds: [],
});
const passes = async(t, seconds) => {
    for (let second = 0; second < seconds; second++) {
        t.mock.timers.tick(1000);
        await settle(3);
    }
};
const clock = (t) => t.mock.timers.enable({apis: ['setTimeout', 'setInterval']});

test('numbers with a decimal comma stay the numbers that were typed', async() => {
    const page = await form(ARRHENIUS);
    const field = page.field('arrhenius', 'constants');
    assert.equal(field.value, '1, 2');
    for (const [typed, numbers] of [
        ['0,5 1 2,5', [0.5, 1, 2.5]],
        ['0,5; 1; 2,5', [0.5, 1, 2.5]],
        ['1, 2, 5', [1, 2, 5]],
        ['1,2,5', [1, 2, 5]],
        ['0.5, 1, 2.5', [0.5, 1, 2.5]],
        ['1,500 2', ['1,500', 2]],
        ['1e-3, {{k}}', [0.001, '{{k}}']],
    ]) {
        choose(field, typed);
        assert.deepEqual(page.saved().arrhenius.constants, numbers, typed);
    }
    const weight = page.field('arrhenius', 'ask', 'energy-weight');
    for (const [typed, number] of [['1,5', 1.5], ['0,125', 0.125], ['1,500', '1,500'], ['-2', -2], ['x,5', 'x,5']]) {
        choose(weight, typed);
        assert.equal(page.saved().arrhenius.ask.energy, number, typed);
    }
});

test('another kind of task: closed, no and yes', async() => {
    const page = await form(ARRHENIUS);
    const modes = page.field('mode') ?? page.studio.querySelector('.uch-mode');
    for (const leave of [() => dialogue().hide(), () => dialogue().press('cancel')]) {
        choose(modes, 'structure');
        await settle();
        leave();
        await settle();
        assert.equal(modes.value, 'kinetics');
        assert.deepEqual(page.saved(), ARRHENIUS);
    }
    choose(modes, 'structure');
    await settle();
    dialogue().press('save');
    await settle();
    assert.equal(page.saved().mode, 'structure');
    assert.ok(!('arrhenius' in page.saved()));
    page.studio.querySelector('[data-uch-do="undo"]').click();
    assert.deepEqual(page.saved(), ARRHENIUS);
});

test('a template that cannot be loaded leaves the task, and says why in plain words', async(t) => {
    clock(t);
    const page = await form(ice);
    const button = page.studio.querySelector('[data-uch-entry="weak_acid"]');
    assert.deepEqual(seen.prefetched.filter((name) => name.includes('noconnection')).sort(),
        ['qtype_unichem/noconnection', 'qtype_unichem/noconnectiontitle']);
    for (const state of ['refused', 'down', 'garbage', 'hanging']) {
        server.state = state;
        button.click();
        await settle();
        dialogue().press('save');
        await passes(t, 62);
        assert.equal(seen.alerts.pop()?.title, 'No connection', state);
        assert.deepEqual(page.saved(), ice);
    }
    server.state = 'loggedout';
    button.click();
    await settle();
    dialogue().press('save');
    await settle();
    assert.equal(seen.exceptions.pop().errorcode, 'servicerequireslogin');
    assert.equal(seen.signin.length, 0, 'The form stays open');
    server.state = 'ok';
    server.answers({[TEMPLATE]: {definition: JSON.stringify(structure), procedural: ''}});
    button.click();
    await settle();
    dialogue().press('save');
    await settle();
    assert.deepEqual(page.saved(), structure);
    await passes(t, 1);
    assert.equal(seen.pending.length, 0);
});

test('an example of random variants is taken only after a clear yes', async() => {
    const page = await form(ice);
    const button = page.variants.querySelector('.uch-variant-example');
    button.click();
    await settle();
    dialogue().hide();
    await settle();
    assert.deepEqual(page.saved(), ice);
    assert.ok(document.activeElement === button);
    button.click();
    await settle();
    dialogue().press('save');
    await settle();
    assert.deepEqual(page.saved(), {mode: 'stoichiometry'});
    assert.equal(document.querySelector('[name="procedural"]').value, '{"a": 1}');
});

test('problems of a task are shown as they are written, and only those of the last change', async(t) => {
    clock(t);
    const page = await form(ice);
    const waiting = [];
    server.answers({[CHECK]: () => new Promise((resolve) => {
        waiting.push(resolve);
    })});
    const place = page.studio.querySelector('.uch-check');
    for (const label of ['p<0.05', 'A & B']) {
        page.definition.value = JSON.stringify({...ice, 'reaction_display': label});
        page.definition.dispatchEvent(new Event('change', {bubbles: true}));
        await passes(t, 1);
    }
    waiting[1]({errors: ['Cell "<img src=x onerror=alert(1)>" and p<0.05']});
    await settle();
    waiting[0]({errors: []});
    await settle();
    assert.match(place.textContent, /Cell "<img src=x onerror=alert\(1\)>" and p<0\.05/);
    assert.equal(place.querySelectorAll('img').length, 0);
});

test('variants: a failed request can be repeated, and the newest request counts', async(t) => {
    clock(t);
    const page = await form(ice);
    const list = page.variants.querySelector('.uch-variant-list');
    const button = page.variants.querySelector('.uch-variant-show');
    server.state = 'hanging';
    button.click();
    await passes(t, 62);
    assert.equal(seen.alerts.length, 1);
    assert.equal(list.hasAttribute('aria-busy'), false);
    server.state = 'ok';
    server.answers({[FRAGMENT]: {html: '<p class="uch-variants-shown" data-uch-next="6">1 <b>to</b> 5</p>', javascript: ''}});
    button.click();
    await settle();
    assert.equal(list.textContent, '1 to 5');
});

test('a structure that arrives late does not end up in another drawing', async() => {
    const own = JSON.parse(drawing('N'));
    const page = await form({...structure, drawing: {...structure.drawing, structures: ['CCO', own]}});
    const target = page.keys.querySelector('.uch-target');
    const input = page.keys.querySelector('.uch-canvas input[type="hidden"]');
    let reply = null;
    server.answers({[STRUCTURE]: () => new Promise((resolve) => {
        reply = resolve;
    })});
    choose(target, 'drawing structures 0');
    await settle();
    choose(target, 'drawing structures 1');
    await settle();
    reply({drawing: drawing('O', 'O'), error: ''});
    await settle();
    assert.deepEqual(JSON.parse(input.value).atoms.map(({element}) => element), ['N']);
    key(page.keys.querySelector('.uch-area'), 'o');
    assert.equal(page.saved().drawing.structures[0], 'CCO');
});

test('a spectrum is added once, and one that cannot be read is named as in the file', async() => {
    const page = await form(spectra);
    const source = page.keys.querySelector('.uch-source');
    const button = page.keys.querySelector('.uch-read');
    source.value = '##TITLE= x';
    server.answers({[SPECTRUM]: {spectrum: '', error: 'This file holds: UV <220 nm'}});
    button.click();
    await settle();
    assert.equal(page.keys.querySelector('.uch-error').textContent, 'This file holds: UV <220 nm');
    server.answers({[SPECTRUM]: {spectrum: '{"type": "MS", "peaks": []}', error: ''}, [STRUCTURE]: {drawing: drawing('C'), error: ''}});
    button.click();
    button.click();
    await settle();
    assert.equal(page.saved().spectra.length, spectra.spectra.length + 1);
    server.answers({[SPECTRUM]: refusal('nopermissions', 'You cannot do that.')});
    source.value = '##TITLE= y';
    button.click();
    await settle();
    assert.equal(seen.exceptions.pop().message, 'You cannot do that.');
    assert.equal(source.value, '##TITLE= y');
});

test('names with signs stay as they are in the table', async() => {
    const page = await form(ice);
    const [first] = page.studio.querySelectorAll('.uch-studio-table th input');
    choose(first, '<b>Ann</b> & p<0.05');
    await settle();
    assert.equal(page.studio.querySelector('.uch-studio-table th input').value, '<b>Ann</b> & p<0.05');
    assert.equal(page.studio.querySelectorAll('.uch-studio-table b').length, 0);
    assert.ok(page.saved().ice_table_cells.some((cell) => Object.values(cell).includes('<b>Ann</b> & p<0.05')));
});
