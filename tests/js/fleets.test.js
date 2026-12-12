// scripts/fleets.js: values recorded from the version before the refactoring (characterization),
// plus the fixes (no global variables, no error on the ship choice page).
import { describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { page } from './helpers.js';
import { STORAGE_FACTOR, destination, mission, shipChoice } from './fixtures.js';

const open = (html) => {
    const window = page(html, { scripts: ['fleets.js'] });
    window.eval(STORAGE_FACTOR);
    return window;
};
const computed = (window) => [window.distance(), window.duration(), window.maxspeed(), window.consumption(), window.storage()];
const html = (window, id) => window.document.getElementById(id).innerHTML;
const values = (window) => [1, 2, 3].map((i) => window.document.getElementsByName(`resource${i}`)[0].value);

describe('flight values', () => {
    const cases = [
        ['other planet', {}, [1020, 5009, 5000, 12, 49989]],
        ['other planet with flight time rounded to zero', { speedfactor: 20000 }, [1020, 0, 5000, 12, 49989]],
        ['other system', { to: [1, 120, 9] }, [4600, 10626, 5000, 53, 49948]],
        ['other galaxy', { to: [3, 100, 5] }, [40000, 31315, 5000, 461, 49543]],
        ['same position', { to: [1, 100, 5] }, [5, 360, 5000, 1, 50000]],
        ['speed 50 %, game speed 2', { speed: 5, speedfactor: 2 }, [1020, 5004, 5000, 7, 49994]],
        ['two ship types', { counts: { 202: 10, 203: 4 } }, [1020, 5009, 5000, 31, 149969]],
        ['no ship', { counts: {} }, [1020, 21, 1000000000, 1, -1]],
    ];
    for (const [name, options, expected] of cases) {
        test(name, () => assert.deepEqual(computed(open(destination(options))), expected));
    }
});

describe('shortInfo', () => {
    test('writes the values with dots between thousands', () => {
        const window = open(destination());
        window.shortInfo();
        assert.equal(html(window, 'distance'), '1.020');
        assert.equal(html(window, 'duration'), '1:23:29 h');
        assert.equal(html(window, 'maxspeed'), '5.000');
        assert.equal(html(window, 'consumption'), '<font color="lime">12</font>');
        assert.equal(html(window, 'storage'), '<font color="lime">49.989</font>');
    });

    test('shows consumption and storage in red when the cargo is too small', () => {
        const window = open(destination({ heavy: true, counts: { 202: 1 }, to: [5, 1, 1] }));
        window.shortInfo();
        assert.equal(html(window, 'consumption'), '<font color="red">36.572</font>');
        assert.equal(html(window, 'storage'), '<font color="red">-31.572</font>');
    });

    test('does nothing on the ship choice page, which has no target fields', () => {
        const window = open(shipChoice({ 202: 1 }));
        assert.doesNotThrow(() => window.shortInfo());
    });
});

test('tsdpkt puts dots between thousands', () => {
    const window = open('');
    assert.deepEqual([0, 5, 999, 1000, 1005, 1234567, -1234567, 1000000].map(window.tsdpkt),
        ['0', '5', '999', '1.000', '1.005', '1.234.567', '-1.234.567', '1.000.000']);
});

test('maxShips and noShips fill and empty every ship field', () => {
    const window = open(destination({ counts: {} }));
    const ships = () => [202, 203, 210].map((id) => window.document.getElementsByName(`ship${id}`)[0].value);
    window.maxShips();
    assert.deepEqual(ships(), ['30', '8', '40']);
    window.noShips();
    assert.deepEqual(ships(), ['0', '0', '0']);
});

describe('resources to load (fleet_mission.tpl)', () => {
    test('maxResource loads as much metal as fits', () => {
        const window = open(mission());
        window.maxResource('1');
        assert.deepEqual(values(window), ['49989', '0', '0']);
        assert.equal(html(window, 'remainingresources'), '<font color="lime">0</font>');
    });

    test('maxResource keeps the fuel for the flight', () => {
        const window = open(mission());
        window.maxResource('3');
        assert.deepEqual(values(window), ['0', '0', '19988']);
        assert.equal(html(window, 'remainingresources'), '<font color="lime">30001</font>');
    });

    test('maxResource fills the space left by the other resources', () => {
        const window = open(mission({ counts: { 202: 30 } }));
        window.maxResource('1');
        window.maxResource('2');
        window.maxResource('3');
        assert.deepEqual(values(window), ['100000', '49965', '0']);
    });

    test('maxResources loads metal first when the cargo is too small', () => {
        const window = open(mission());
        window.maxResources();
        assert.deepEqual(values(window), ['49989', '0', '0']);
    });

    test('maxResources loads everything when it fits', () => {
        const window = open(mission({ counts: { 203: 8, 202: 30 } }));
        window.maxResources();
        assert.deepEqual(values(window), ['100000', '50000', '19926']);
        assert.equal(html(window, 'remainingresources'), '<font color="lime">180000</font>');
    });

    test('calculateTransportCapacity counts negative amounts as positive, in red when over', () => {
        const window = open(mission());
        window.document.getElementsByName('resource1')[0].value = '-60000';
        assert.equal(window.calculateTransportCapacity(), -10011);
        assert.equal(html(window, 'remainingresources'), '<font color="red">-10011</font>');
    });

    test('the mission page gives the speed factor: the buttons work', () => {
        const window = open(mission());
        assert.doesNotThrow(() => window.maxResource('2'));
        assert.doesNotThrow(() => window.calculateTransportCapacity());
    });
});

test('leaves no global variable behind', () => {
    const window = open(destination());
    window.shortInfo();
    const leaked = ['i', 'msp', 'sp', 'dist', 'dur', 'spd', 'shipspeed', 'ret', 'speedfactor', 'r', 'vz', 'k1', 'transportCapacity']
        .filter((name) => Object.hasOwn(window, name));
    assert.deepEqual(leaked, []);
});

test('tsdpkt keeps the decimals as the former version did', () => {
    const window = open('');
    assert.deepEqual([12.5, 1234.5, 1005.5].map(window.tsdpkt), ['12.5', '1.234.5', '1.005.5']);
});

test('the helpers stay private: no new global name', () => {
    const window = open('');
    for (const name of ['field', 'value', 'flight', 'fuel', 'cargoLeft', 'setText', 'setColored', 'clock', 'amount', 'showRemaining']) {
        assert.equal(window.eval(`typeof ${name}`), 'undefined', name);
    }
});

test('setTarget fills the target of a shortcut', () => {
    const window = open(destination());
    window.setTarget(4, 210, 12, 3);
    assert.deepEqual(['galaxy', 'system', 'planet', 'planettype'].map((name) => window.document.getElementsByName(name)[0].value), ['4', '210', '12', '3']);
});

test('only the functions of the pages are global', () => {
    const window = open('');
    for (const name of ['setUnions', 'fleetInfo', 'setShips', 'showCoords', 'consumption2', 'min', 'abs', 'speed', 'target']) {
        assert.equal(window.eval(`typeof ${name}`), 'undefined', name);
    }
});
