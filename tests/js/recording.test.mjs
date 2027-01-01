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
 * Recorded steps: sending, outages and the replay.
 *
 * @module     qtype_unichem/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {choose, key, load, refusal, seen, send, server, settle, template} from './kit/moodle.mjs';
import {attempt, attempts, browser, hide, open} from './unichem.mjs';

const STEPS = 'qtype_unichem_record_steps';
const passes = async(t, seconds) => {
    for (let second = 0; second < seconds; second++) {
        t.mock.timers.tick(1000);
        await settle(3);
    }
};
const clock = (t, now = 1767225600000) => t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date'], now});

/** A page with one recorded question. */
const recorded = async(t, {task = 'energy', from = browser(), now} = {}) => {
    clock(t, now);
    const opening = attempt(task, {attemptid: 5}, from);
    await passes(t, 1);
    return opening;
};
const sent = () => server.named(STEPS).map(({args}) => args.steps.map(({action, delta}) => [action, JSON.parse(delta)]));

test('steps are sent once, with their age', async(t) => {
    const one = await recorded(t);
    choose(one.field('c_ea'), '53 kJ/mol');
    await passes(t, 41);
    assert.deepEqual(sent(), [[['open', {}], ['change', {field: 'c_ea', value: '53 kJ/mol'}]]]);
    const [{attemptid, seq, age, pageload}] = server.named(STEPS)[0].args.steps;
    assert.deepEqual([attemptid, seq], [5, 0]);
    assert.ok(age >= 29000 && age <= 42000);
    assert.match(pageload, /^[a-z0-9]{8,16}$/);
    await passes(t, 90);
    assert.equal(sent().length, 1);
});

test('of a long drawing only the part that changed is sent', async(t) => {
    const one = await recorded(t, {task: 'butanol'});
    one.area.focus();
    [...'1111111'].forEach((name) => key(one.area, name));
    await passes(t, 41);
    const [[, ...changes]] = sent();
    const [last] = changes.slice(-1);
    assert.deepEqual(Object.keys(last[1]), ['field', 'at', 'cut', 'put', 'size']);
    let value = '';
    changes.forEach(([, step]) => {
        value = step.value ?? value.slice(0, step.at) + step.put + value.slice(step.at + step.cut);
    });
    assert.equal(value, one.field('answer').value);
});

for (const state of ['hanging', 'down', 'garbage', 'refused']) {
    test(`nothing gets lost when the server is ${state}`, async(t) => {
        const one = await recorded(t);
        server.state = state;
        choose(one.field('c_ea'), '5');
        await passes(t, 100);
        assert.ok(server.named(STEPS).length >= 1);
        assert.equal(seen.exceptions.length + seen.alerts.length, 0, 'Learners are not disturbed');
        server.state = 'ok';
        server.requests.length = 0;
        await passes(t, 100);
        assert.equal(sent().length, 1);
        assert.equal(sent()[0].length, 2);
    });
}

test('after the login has ended, a hidden page sends nothing until somebody looks at it', async(t) => {
    const one = await recorded(t);
    choose(one.field('c_ea'), '5');
    server.state = 'loggedout';
    await passes(t, 41);
    assert.equal(sent().length, 1);
    hide(true);
    await passes(t, 300);
    assert.equal(sent().length, 1);
    server.state = 'ok';
    hide(false);
    await settle();
    assert.equal(sent().length, 2);
    assert.deepEqual(sent()[1], sent()[0]);
});

test('steps that are refused for good do not hold up the others, and those of a busy server are kept', async(t) => {
    const one = await recorded(t);
    server.answers({[STEPS]: refusal('locktimeout')});
    await passes(t, 41);
    server.answers({[STEPS]: refusal('requireloginerror')});
    await passes(t, 41);
    server.answers({[STEPS]: refusal('invalidrecord')});
    server.requests.length = 0;
    await passes(t, 41);
    assert.deepEqual(sent(), [[['open', {}]]]);
    server.answers({[STEPS]: {stopped: []}});
    choose(one.field('c_ea'), '5');
    await passes(t, 41);
    assert.deepEqual(sent().at(-1), [['change', {field: 'c_ea', value: '5'}]]);
});

test('an attempt that takes no more steps does not stop the other question', async(t) => {
    clock(t);
    const opening = attempts([['energy', {attemptid: 5}], ['energy', {attemptid: 6}]]);
    await passes(t, 1);
    const [first, second] = await opening;
    server.answers({[STEPS]: {stopped: [5]}});
    await passes(t, 41);
    choose(first.field('c_ea'), '1');
    choose(second.field('c_ea'), '2');
    await passes(t, 41);
    assert.deepEqual(server.named(STEPS).at(-1).args.steps.map(({attemptid}) => attemptid), [6]);
});

test('what was not sent goes out when the page closes, and again from the next page', async(t) => {
    const from = browser();
    const beacons = [];
    const one = await recorded(t, {from});
    Object.defineProperty(navigator, 'sendBeacon', {configurable: true, value: (url, body) => beacons.push([url, body])});
    choose(one.field('c_ea'), '5');
    send(window, 'pagehide');
    const [[url, body]] = beacons;
    assert.match(url, /info=qtype_unichem_record_steps$/);
    const [{args}] = JSON.parse(await body.text());
    assert.deepEqual(args.steps.map(({action}) => action), ['open', 'change', 'leave']);
    t.mock.timers.reset();
    await recorded(t, {from, now: 1767225700000});
    await passes(t, 41);
    assert.deepEqual(sent()[0].map(([action]) => action), ['open', 'change', 'leave', 'open']);
});

const moments = [1, 2, 3].map((number) => ({
    number, time: `10:0${number}`, text: `Step <b>${number}</b> & more`, field: 'answer', late: '', url: '#', iscurrent: number === 1,
}));
const replay = async() => {
    open(template('replay', {
        id: 'replay', contextid: 9, attemptid: 5, prefix: 'q7:1_', questiontext: '', isfinished: false, hassteps: true,
        steps: moments, current: 1, total: 3, text: moments[0].text, state: '<input name="q7:1_answer" value="1">',
    }));
    server.answers({'qtype_unichem_replay': ({step}) => `<input name="q7:1_answer" value="${step}">`});
    (await load('replay')).init('replay');
    const root = document.getElementById('replay');
    return {
        root, go: (name) => root.querySelector(`[data-uch-go="${name}"]`).click(),
        shows: () => [root.querySelector('.uch-number').textContent, root.querySelector('.uch-state input').value],
    };
};

test('quick clicks in the replay end at the last step that was asked for', async() => {
    const one = await replay();
    ['on', 'on', 'on', 'back', 'on'].forEach(one.go);
    await settle();
    assert.deepEqual(one.shows(), ['3', '3']);
    assert.equal(one.root.querySelector('.uch-moment').textContent, 'Step <b>3</b> & more');
    assert.ok(one.root.querySelector('.uch-state input').matches('.uch-changed'));
});

test('a replay plays to its end, and stops when the server does not answer', async(t) => {
    clock(t);
    const one = await replay();
    one.go('play');
    await passes(t, 4);
    assert.deepEqual(one.shows(), ['3', '3']);
    const button = one.root.querySelector('[data-uch-go="play"]');
    assert.equal(button.getAttribute('aria-pressed'), 'false');
    server.answers({'qtype_unichem_replay': refusal('nopermissions', 'No')});
    one.go('play');
    await passes(t, 4);
    assert.equal(button.getAttribute('aria-pressed'), 'false');
    assert.equal(seen.exceptions.length, 1);
    assert.equal(seen.pending.length, 0);
});
