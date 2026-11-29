import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    ratingPoints, openingPoints, family, puzzleRating, PUZZLE_START, nearestBand, signed, resultText, speedLabel, themeLabel,
} from '../../public/lib/games.js';

// Games::RATING_POINTS as the page sends it (PHP_INT_MAX becomes 99999).
const TABLE = [[50, 100], [100, 75], [150, 50], [250, 25], [400, 0], [600, -25], [99999, -50]];

test('ratingPoints: the closer the guess, the more points; far off costs points', () => {
    assert.deepEqual(ratingPoints(1812, 1812, TABLE), { off: 0, points: 100 });
    assert.equal(ratingPoints(1862, 1812, TABLE).points, 100);   // 50 off: still the top row
    assert.equal(ratingPoints(1863, 1812, TABLE).points, 75);
    assert.equal(ratingPoints(1612, 1812, TABLE).points, 25);    // 200 off
    assert.equal(ratingPoints(2212, 1812, TABLE).points, 0);     // 400 off
    assert.equal(ratingPoints(1311, 1812, TABLE).points, -25);   // 501 off
    assert.equal(ratingPoints(400, 2600, TABLE).points, -50);
});

test('openingPoints: the name, the same opening, or a different one', () => {
    const points = { name: 100, family: 25, wrong: -25 };
    const answer = 'Sicilian Defense: Najdorf Variation';
    assert.equal(openingPoints(answer, answer, points), 100);
    assert.equal(openingPoints('Sicilian Defense: Dragon Variation', answer, points), 25);
    assert.equal(openingPoints('Sicilian Defense', answer, points), 25);
    assert.equal(openingPoints('French Defense: Winawer Variation', answer, points), -25);
    assert.equal(family("Queen's Gambit Declined: Orthodox Defense"), "Queen's Gambit Declined");
});

test('puzzleRating: up after a solve, down after a miss, faster over the first 20 puzzles', () => {
    assert.equal(puzzleRating(PUZZLE_START, 1200, true, 0), 1220);
    assert.equal(puzzleRating(PUZZLE_START, 1200, false, 0), 1180);
    assert.equal(puzzleRating(1500, 1500, true, 50), 1510);
    // Missing an easy puzzle costs more than missing a hard one.
    assert.ok(1500 - puzzleRating(1500, 1100, false, 50) > 1500 - puzzleRating(1500, 1900, false, 50));
});

test('nearestBand: the band that has puzzles closest to the rating', () => {
    const bands = [400, 450, 1200, 1250, 2900];
    assert.equal(nearestBand(1200, bands), 1200);
    assert.equal(nearestBand(1230, bands), 1200);
    assert.equal(nearestBand(1280, bands), 1250);
    assert.equal(nearestBand(800, bands), 450);
    assert.equal(nearestBand(3200, bands), 2900);
});

test('labels: signed points, the shared result, the time control and puzzle themes', () => {
    assert.deepEqual([signed(75), signed(0), signed(-25)], ['+75', '0', '−25']);
    assert.equal(resultText('Caissa Codex, Guess the rating', 3, [100, -25, 0], 'https://chesscodex.org/games/guess-the-rating'),
        'Caissa Codex, Guess the rating #3: +75 points\n+100 −25 0\nhttps://chesscodex.org/games/guess-the-rating');
    assert.equal(speedLabel('blitz', '300+3'), 'Blitz 5+3');
    assert.equal(speedLabel('bullet', '45+0'), 'Bullet 0.75+0');
    assert.equal(speedLabel('classical', '1800+20'), 'Classical 30+20');
    assert.equal(themeLabel('mateIn2'), 'mate in 2');
    assert.equal(themeLabel('hangingPiece'), 'hanging piece');
});
