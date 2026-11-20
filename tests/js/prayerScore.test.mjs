import assert from 'node:assert/strict';
import test from 'node:test';
import { calculatePrayerScore, PRAYER_MAX_SCORE, PRAYER_MOVEMENT_COUNT } from '../../resources/js/Pages/Dashboard/Staff/PracticalExam/prayerScore.ts';

test('17 movements scored 0 through 2 produce a value out of 100', () => {
    assert.equal(PRAYER_MAX_SCORE, 34);
    assert.deepEqual(calculatePrayerScore(Array(PRAYER_MOVEMENT_COUNT).fill(2)), { filled: 17, score: 34, value: 100 });
    assert.deepEqual(calculatePrayerScore(Array(PRAYER_MOVEMENT_COUNT).fill(0)), { filled: 17, score: 0, value: 0 });
    assert.deepEqual(calculatePrayerScore(Array(PRAYER_MOVEMENT_COUNT).fill(1)), { filled: 17, score: 17, value: 50 });
});

test('an unfilled movement keeps the final value pending', () => {
    assert.deepEqual(calculatePrayerScore([...Array(16).fill(2), null]), { filled: 16, score: 32, value: null });
});
