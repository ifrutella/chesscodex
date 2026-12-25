// Opening page: board, move controls, keyboard, move list, stats, sub-variation tree.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { Chess } from '../../vendor/chess.min.js';
import { launch, newPage, go, expectBoard, movePiece } from './helpers.mjs';

let browser;
before(async () => { browser = await launch(); });
after(async () => { await browser.close(); });

// Sicilian Defense is 1.e4 c5: three positions (start, after e4, after c5).
const at = (...sans) => { const c = new Chess(); sans.forEach((s) => c.move(s)); return c; };
const active = (page) => page.$$eval('#move-list button.is-active', (bs) => bs.map((b) => b.textContent));

test('the board renders the final position and the move list marks the last move', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/openings/sicilian-defense');
    await expectBoard(page, '#board', at('e4', 'c5'));
    assert.deepEqual(await page.$$eval('#move-list button', (bs) => bs.map((b) => b.textContent)), ['e4', 'c5']);
    assert.deepEqual(await active(page), ['c5']);
    assert.equal(await page.$eval('#board-next', (b) => b.disabled), true);
    assert.equal(await page.$eval('#board-prev', (b) => b.disabled), false);
    assert.deepEqual(page.problems, []);
  } finally { await page.close(); }
});

test('away from the last position the statistics say which position they are for', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/openings/sicilian-defense');
    const note = () => page.$eval('#stats-elsewhere', (e) => e.hidden);
    assert.equal(await note(), true);
    await page.click('#board-prev');
    assert.equal(await note(), false);
    assert.match(await page.$eval('#stats-elsewhere', (e) => e.textContent), /after\s+1…c5, the line's last move/);
    await page.click('#stats-back');
    await expectBoard(page, '#board', at('e4', 'c5'));
    assert.equal(await note(), true);

    // One move past the line's end is a move of the statistics table: no note.
    // The text under the board does not contradict itself.
    const explored = async (re) => {
      await page.waitForFunction((src) => new RegExp(src).test(document.querySelector('#board-explore').textContent), { timeout: 5000 }, re.source)
        .catch(() => {});
      assert.match(await page.$eval('#board-explore', (e) => e.textContent), re);
    };
    await movePiece(page, '#board', 'g1', 'f3');
    await explored(/^Off this page's line: 2\. Nf3\. (These moves reach .+\.|No named line goes this far)/);
    assert.equal(await note(), true);

    // Off the line from an earlier position: the note.
    await page.click('#board-prev');
    await page.click('#board-prev');
    await movePiece(page, '#board', 'e7', 'e5');
    await explored(/^Off this page's line: 1… e5\. These moves reach .+\.$/);
    assert.equal(await note(), false);
    assert.deepEqual(page.problems, []);
  } finally { await page.close(); }
});

test('previous, next, first and the move list change the position', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/openings/sicilian-defense');
    await page.click('#board-prev');
    await expectBoard(page, '#board', at('e4'));
    assert.deepEqual(await active(page), ['e4']);
    assert.equal(await page.$eval('#board-next', (b) => b.disabled), false);

    await page.click('#board-next');
    await expectBoard(page, '#board', at('e4', 'c5'));
    assert.deepEqual(await active(page), ['c5']);

    await page.click('#board-reset');
    await expectBoard(page, '#board', new Chess());
    assert.deepEqual(await active(page), []);
    assert.equal(await page.$eval('#board-prev', (b) => b.disabled), true);

    await page.click('#move-list button[data-idx="2"]');
    await expectBoard(page, '#board', at('e4', 'c5'));
    await page.click('#move-list button[data-idx="1"]');
    await expectBoard(page, '#board', at('e4'));
    assert.deepEqual(await active(page), ['e4']);
  } finally { await page.close(); }
});

test('the left and right arrow keys step through the line', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/openings/sicilian-defense');
    await page.keyboard.press('ArrowLeft');
    await expectBoard(page, '#board', at('e4'));
    await page.keyboard.press('ArrowLeft');
    await expectBoard(page, '#board', new Chess());
    await page.keyboard.press('ArrowRight');
    await expectBoard(page, '#board', at('e4'));
  } finally { await page.close(); }
});

test('the statistics and answers blocks are on the page', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/openings/sicilian-defense');
    assert.ok(await page.$('#opening-stats .stats-bar'));
    await page.waitForFunction(() => document.querySelectorAll('#opening-stats .stats-moves tbody tr').length > 0);
    assert.ok(await page.$('#opening-answers-title'));
    assert.ok(await page.$('#the-numbers'));
  } finally { await page.close(); }
});

test('a move in the statistics table is shown on the board', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/openings/sicilian-defense');
    await page.waitForSelector('#opening-stats .stats-move-btn');
    const san = await page.$eval('#opening-stats .stats-move-btn', (b) => b.dataset.san);
    await page.click('#opening-stats .stats-move-btn');
    await expectBoard(page, '#board', at('e4', 'c5', san));
  } finally { await page.close(); }
});

test('the sub-variation tree loads on first open and its filter narrows it', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/openings/sicilian-defense');
    assert.ok(await page.$('.opening-subtree details[data-lazy]'), 'sicilian-defense has a lazy subtree');
    await page.$eval('.opening-subtree details[data-lazy] summary', (s) => s.click());
    await page.waitForFunction(() => document.querySelectorAll('.opening-subtree-list li').length > 5);
    const all = await page.$$eval('.opening-subtree-list li', (l) => l.length);
    await page.type('.opening-subtree-filter', 'najdorf');
    const shown = await page.$$eval('.opening-subtree-list li:not([hidden])', (l) => l.length);
    assert.ok(shown > 0 && shown < all, `${shown} of ${all}`);
    assert.deepEqual(page.problems, []);
  } finally { await page.close(); }
});

test('an opened opening appears under "pick up where you left off" on the home page', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/');
    assert.equal(await page.$eval('#home-recent', (s) => s.hidden), true);
    await go(page, '/openings/sicilian-defense');
    await go(page, '/');
    assert.equal(await page.$eval('#home-recent', (s) => s.hidden), false);
    assert.match(await page.$eval('#home-recent-list', (l) => l.textContent), /Sicilian Defense/);
    await page.click('#home-recent-clear');
    assert.equal(await page.$eval('#home-recent', (s) => s.hidden), true);
  } finally { await page.close(); }
});

test('the copy buttons work with the clipboard API and, where it is refused, without it', async () => {
  for (const denied of [false, true]) {
    const page = await newPage(browser);
    try {
      await page.evaluateOnNewDocument((no) => {
        window.copied = [];
        Object.defineProperty(navigator, 'clipboard', { value: { writeText: async (t) => { if (no) throw new Error('denied'); window.copied.push(t); } } });
        document.execCommand = () => { window.copied.push(document.activeElement.value); return true; };
      }, denied);
      await go(page, '/openings/sicilian-defense');
      for (const btn of ['[data-share-copy]', '[data-tool-copy-pgn]', '[data-tool-copy-fen]', '[data-cite-copy]']) {
        const before = await page.evaluate((sel) => { const n = window.copied.length; document.querySelector(sel).click(); return n; }, btn);
        await page.waitForFunction((n) => window.copied.length > n, {}, before);
      }
      const [link, pgn, fen, cite] = await page.evaluate(() => window.copied);
      assert.match(link, /\/openings\/sicilian-defense$/);
      assert.equal(pgn.trim(), '1. e4 c5');
      assert.equal(fen, at('e4', 'c5').fen());
      assert.match(cite, /Sicilian Defense/);
      await go(page, '/play/sicilian-defense');
      await page.click('#play-copy-pgn');
      await page.waitForFunction(() => document.getElementById('play-copy-pgn').textContent === 'Copied');
      assert.match((await page.evaluate(() => window.copied))[0], /^1\. e4 c5/);
    } finally { await page.close(); }
  }
});
