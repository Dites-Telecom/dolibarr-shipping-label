/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { match, choose } = require('../../js/rolls.js');

const rolls = { 259: { id: 259 }, 279: { id: 259 }, 272: { id: 272 }, 258: { id: 258 } };

test('compares the loaded roll with the one of a template', () => {
	assert.equal(match(rolls, 259, 259), 'same');
	assert.equal(match(rolls, 259, 279), 'same', 'label in 2 strips');
	assert.equal(match(rolls, 272, 259), 'different');
	assert.equal(match(rolls, 0, 259), 'none');
	assert.equal(match(rolls, 999, 259), 'unknown');
	assert.equal(match(rolls, 272, 999), 'unknown');
	assert.equal(match(rolls, 272, 0), 'unknown');
	assert.equal(match(rolls, 999, 999), 'same');
});

test('chooses the template of the roll', () => {
	const config = {
		byRoll: true, rolls, template: 'General', rollDefaults: { 259: 'Tape2' },
		formats: { General: 259, Tape2: 279, Small: 272, Off: 258, Odd: 999 }, enabled: ['General', 'Tape2', 'Small', 'Odd'],
	};
	assert.equal(choose(config, 259), 'Tape2', 'default of the roll');
	assert.equal(choose(config, 272), 'Small', 'the only one that fits');
	assert.equal(choose({ ...config, rollDefaults: {} }, 259), '', 'several fit');
	assert.equal(choose(config, 258), '', 'none fits: the general default is no fallback');
	assert.equal(choose(config, 0), '', 'no roll');
	assert.equal(choose(config, 999), 'Odd', 'unknown roll, same number');
	assert.equal(choose({ ...config, rollDefaults: { 272: 'General' } }, 272), 'Small', 'a default that does not fit is ignored');
	for (const roll of [0, 259, 272]) assert.equal(choose({ ...config, byRoll: false }, roll), 'General');
});
