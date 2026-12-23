// The daily games (/games/guess-the-rating, /games/guess-the-opening) and /puzzles on a
// phone: an answer scrolls the view down to the "Next" button, and the next question
// must start with its board back in view and the focus on the page, not lost.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { launch, newPage, go, sleep } from './helpers.mjs';

let browser;
before(async () => { browser = await launch(); });
after(async () => { await browser.close(); });

const PHONE = { width: 375, height: 667 };

// Whole board between the row that sticks on a phone (the site's name) and the bottom of the view.
const boardInView = (sel) => {
  const r = document.querySelector(sel).getBoundingClientRect();
  return r.top >= document.querySelector('.brand').getBoundingClientRect().bottom - 1 && r.bottom <= innerHeight + 1;
};
const focused = (page) => page.evaluate(() => document.activeElement.id || document.activeElement.tagName);

test('games hub: a tap anywhere on a card opens its game', async () => {
  const page = await newPage(browser, PHONE);
  try {
    await go(page, '/games');
    await Promise.all([page.waitForNavigation(), page.click('.games-card p')]);
    assert.equal(new URL(page.url()).pathname, '/games/guess-the-rating');
    assert.deepEqual(page.problems, []);
  } finally {
    await page.close();
  }
});

test('guess the rating on a phone: the next game starts in view', async () => {
  const page = await newPage(browser, PHONE);
  try {
    await go(page, '/games/guess-the-rating');
    await page.click('#rg-form button[type=submit]');
    assert.equal(await focused(page), 'rg-next');
    await page.click('#rg-next');
    await page.waitForFunction(boardInView, { timeout: 3000 }, '#rg-board');
    assert.equal(await focused(page), 'rg-meta');
    assert.match(await page.$eval('#rg-meta', (e) => e.textContent), /^Game 2 of 5/);
    assert.deepEqual(page.problems, []);
  } finally {
    await page.close();
  }
});

test('guess the opening on a phone: the next opening starts in view', async () => {
  const page = await newPage(browser, PHONE);
  try {
    await go(page, '/games/guess-the-opening');
    await page.click('#og-options button');
    assert.equal(await focused(page), 'og-next');
    await page.click('#og-next');
    await page.waitForFunction(boardInView, { timeout: 3000 }, '#og-board');
    assert.equal(await focused(page), 'og-meta');
    assert.match(await page.$eval('#og-meta', (e) => e.textContent), /^Opening 2 of 5/);
    assert.deepEqual(page.problems, []);
  } finally {
    await page.close();
  }
});

test('puzzles on a phone: "Next puzzle" comes under the board, and the next one starts in view', async () => {
  const page = await newPage(browser, PHONE);
  const ready = () => /Find the best move/.test(document.getElementById('pz-status').textContent);
  try {
    await go(page, '/puzzles');
    await page.waitForFunction(ready, { timeout: 5000 });
    await page.click('#pz-solution');
    await page.waitForFunction(() => !document.getElementById('pz-next').hidden, { timeout: 15000 });
    assert.equal(await focused(page), 'pz-next');
    await sleep(1000);   // a smooth scroll to the focused button, if any, has ended
    assert.ok(await page.evaluate(boardInView, '#pz-board'), 'the board stays in view at the end of a puzzle');
    await page.click('#pz-next');
    await page.waitForFunction(ready, { timeout: 5000 });
    await page.waitForFunction(boardInView, { timeout: 3000 }, '#pz-board');
    assert.notEqual(await focused(page), 'BODY');
    assert.deepEqual(page.problems, []);
  } finally {
    await page.close();
  }
});
