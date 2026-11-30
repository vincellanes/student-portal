// Pure, DOM-free honors math (unit-tested in tests/unit/honors.test.mjs).
// Mirrors app/Services/HonorsCalculator.php.
// Proposed assumptions (confirm with the school): equal subject weighting and
// GWA rounded half-up to a whole number for tier display.

export const TIERS = Object.freeze([
  { key: 'highest', label: 'With Highest Honors', min: 98, max: 100 },
  { key: 'high', label: 'With High Honors', min: 95, max: 97 },
  { key: 'honors', label: 'With Honors', min: 90, max: 94 },
]);

/** Integer half-up rounding of sum/count without floating-point error. */
export function roundDiv(sum, count) {
  if (!Number.isInteger(sum) || !Number.isInteger(count) || count <= 0) throw new RangeError('invalid input');
  return Math.floor((2 * sum + count) / (2 * count));
}

/** Valid integer rating 0..100 (proposed technical range). */
export function isRating(v) {
  return Number.isInteger(v) && v >= 0 && v <= 100;
}

/** Parse user input into a rating or null (blank / invalid → null). */
export function parseRating(raw) {
  if (raw === null || raw === undefined) return null;
  const s = String(raw).trim();
  if (!/^\d{1,3}$/.test(s)) return null;
  const n = Number(s);
  return isRating(n) ? n : null;
}

/** Final rating = round((Q1+Q2+Q3+Q4)/4) or null if any quarter is missing. */
export function finalRating(quarters) {
  if (!Array.isArray(quarters) || quarters.length !== 4 || !quarters.every(isRating)) return null;
  return roundDiv(quarters.reduce((a, b) => a + b, 0), 4);
}

/** GWA = mean of subject finals, half-up; null when any subject is incomplete or there are none. */
export function gwa(finals) {
  if (!Array.isArray(finals) || finals.length === 0 || !finals.every(isRating)) return null;
  return roundDiv(finals.reduce((a, b) => a + b, 0), finals.length);
}

/** Tier for a whole-number GWA; {key:'none'} below 90; null when GWA is null. */
export function tierFor(value) {
  if (value === null || value === undefined) return null;
  return TIERS.find((t) => value >= t.min && value <= t.max) ?? { key: 'none', label: 'No projected honors tier' };
}

/**
 * Full projection.
 * @param {Array<{name:string, published:(number|null)[], targets:(number|null)[]}>} subjects
 *   published[i] — official published rating for quarter i (read-only) or null
 *   targets[i]   — learner's hypothetical target for an unpublished quarter or null
 */
export function project(subjects) {
  const rows = subjects.map((s) => {
    const quarters = [0, 1, 2, 3].map((i) => (isRating(s.published[i]) ? s.published[i] : (isRating(s.targets[i]) ? s.targets[i] : null)));
    const missing = quarters.filter((q) => q === null).length;
    return { name: s.name, quarters, final: finalRating(quarters), missing };
  });
  const complete = rows.length > 0 && rows.every((r) => r.final !== null);
  const value = complete ? gwa(rows.map((r) => r.final)) : null;
  return {
    rows,
    complete,
    incompleteCount: rows.filter((r) => r.final === null).length,
    gwa: value,
    tier: tierFor(value),
  };
}
