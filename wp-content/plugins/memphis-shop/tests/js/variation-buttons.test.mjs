import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
const { optionStates, pickMessage } = createRequire(import.meta.url)('../../assets/variation-buttons-core.js');

const v = (size, colour, inStock = true) => ({
  attributes: { attribute_pa_size: size, attribute_pa_colour: colour },
  is_in_stock: inStock,
});
const variations = [v('39', 'mpez'), v('40', 'mpez', false), v('40', 'mporntο'), v('41', 'mpez')];

test('a size sold out in the chosen colour is unavailable', () => {
  const states = optionStates(variations, 'attribute_pa_size', ['39', '40', '41'], { attribute_pa_colour: 'mpez' });
  assert.deepEqual(states, [
    { value: '39', available: true },
    { value: '40', available: false },
    { value: '41', available: true },
  ]);
});

test('with no colour chosen a size is available if any colour has it', () => {
  const states = optionStates(variations, 'attribute_pa_size', ['40'], {});
  assert.deepEqual(states, [{ value: '40', available: true }]);
});

test('a variation with an empty attribute matches any value', () => {
  const any = [{ attributes: { attribute_pa_size: '', attribute_pa_colour: 'mpez' }, is_in_stock: true }];
  assert.deepEqual(optionStates(any, 'attribute_pa_size', ['44'], { attribute_pa_colour: 'mpez' }), [{ value: '44', available: true }]);
});

test('a value with no variation at all is unavailable', () => {
  assert.deepEqual(optionStates(variations, 'attribute_pa_size', ['46'], {}), [{ value: '46', available: false }]);
});

test('the attribute being chosen is ignored in the other selections', () => {
  const states = optionStates(variations, 'attribute_pa_size', ['41'], { attribute_pa_size: '39', attribute_pa_colour: 'mpez' });
  assert.deepEqual(states, [{ value: '41', available: true }]);
});

test('missing size only: asks for the size, in Greek and English', () => {
  assert.equal(pickMessage(['attribute_pa_size'], false), 'Παρακαλώ επιλέξτε νούμερο');
  assert.equal(pickMessage(['attribute_pa_size'], true), 'Please pick a size');
});

test('missing colour only: asks for the colour', () => {
  assert.equal(pickMessage(['attribute_pa_colour'], false), 'Παρακαλώ επιλέξτε χρώμα');
  assert.equal(pickMessage(['attribute_pa_color'], true), 'Please pick a colour');
});

test('both missing: asks for colour and size together', () => {
  assert.equal(pickMessage(['attribute_pa_size', 'attribute_pa_colour'], false), 'Παρακαλώ επιλέξτε χρώμα και νούμερο');
  assert.equal(pickMessage(['attribute_pa_colour', 'attribute_pa_size'], true), 'Please pick a colour and a size');
});

test('another option uses its own label', () => {
  assert.equal(pickMessage(['attribute_pa_material'], false, { attribute_pa_material: 'Υλικό' }), 'Παρακαλώ επιλέξτε υλικό');
  assert.equal(pickMessage(['attribute_pa_material'], true, { attribute_pa_material: 'Material' }), 'Please pick a material');
});

test('nothing missing: no message', () => {
  assert.equal(pickMessage([], false), '');
});
