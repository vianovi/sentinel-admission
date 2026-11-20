export const PRAYER_MOVEMENT_COUNT = 17;
export const PRAYER_MAX_SCORE = PRAYER_MOVEMENT_COUNT * 2;

export function calculatePrayerScore(points: (number | null)[]) {
    const filled = points.filter((point) => point !== null).length;
    const score = points.reduce<number>(
        (total, point) => total + (point ?? 0),
        0,
    );

    return {
        filled,
        score,
        value:
            filled === PRAYER_MOVEMENT_COUNT
                ? (score / PRAYER_MAX_SCORE) * 100
                : null,
    };
}
