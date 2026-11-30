// Run: node --test tests/unit/
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { finalRating, gwa, tierFor, roundDiv, parseRating, project } from '../../public/assets/js/lib/honors.js';

test('spec example: 90, 92, 94, 96 → final 93', () => {
  assert.equal(finalRating([90, 92, 94, 96]), 93);
});

test('spec example: finals 93, 95, 97 → GWA 95', () => {
  assert.equal(gwa([93, 95, 97]), 95);
});

test('half-up rounding without float error', () => {
  assert.equal(finalRating([91, 92, 92, 91]), 92);   // 91.5 → 92
  assert.equal(finalRating([90, 90, 90, 91]), 90);   // 90.25 → 90
  assert.equal(finalRating([89, 90, 90, 90]), 90);   // 89.75 → 90
  assert.equal(gwa([89, 90]), 90);                   // 89.5 → 90
  assert.equal(gwa([94, 95]), 95);                   // 94.5 → 95
  assert.equal(roundDiv(567, 6), 95);                // 94.5 → 95
  assert.equal(roundDiv(1, 3), 0);
});

test('T08 tier boundaries: 89, 90, 94, 95, 97, 98, 100', () => {
  const k = (v) => tierFor(v).key;
  assert.equal(k(89), 'none');
  assert.equal(k(90), 'honors');
  assert.equal(k(94), 'honors');
  assert.equal(k(95), 'high');
  assert.equal(k(97), 'high');
  assert.equal(k(98), 'highest');
  assert.equal(k(100), 'highest');
  assert.equal(tierFor(null), null);
});

test('missing quarter → no final; incomplete subject → no GWA (T09)', () => {
  assert.equal(finalRating([90, null, 90, 90]), null);
  assert.equal(gwa([93, null, 95]), null);
  assert.equal(gwa([]), null);
  const p = project([
    { name: 'A', published: [90, 92, null, null], targets: [null, null, 94, null] },
    { name: 'B', published: [95, 95, 95, 95], targets: [null, null, null, null] },
  ]);
  assert.equal(p.complete, false);
  assert.equal(p.gwa, null);
  assert.equal(p.tier, null);
  assert.equal(p.incompleteCount, 1);
});

test('T07 projection uses published values over targets and does not mutate input', () => {
  const subjects = [
    { name: 'A', published: [90, 92, null, null], targets: [50, 50, 94, 96] },   // published Q1/Q2 win
    { name: 'B', published: [95, 95, null, null], targets: [null, null, 95, 95] },
    { name: 'C', published: [97, 97, 97, null], targets: [null, null, null, 97] },
  ];
  const snapshot = JSON.stringify(subjects);
  const p = project(subjects);
  assert.deepEqual(p.rows.map((r) => r.final), [93, 95, 97]);
  assert.equal(p.gwa, 95);
  assert.equal(p.tier.label, 'With High Honors');
  assert.equal(JSON.stringify(subjects), snapshot);
});

test('parseRating accepts integers 0..100 only', () => {
  assert.equal(parseRating('95'), 95);
  assert.equal(parseRating(' 0 '), 0);
  assert.equal(parseRating('100'), 100);
  for (const bad of ['101', '-1', '9.5', 'abc', '', null, undefined, '1e2']) assert.equal(parseRating(bad), null, String(bad));
});
