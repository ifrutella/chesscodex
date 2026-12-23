// Trainer (/train/<slug>) and the play page (/play/<slug>), which loads Stockfish in a worker.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { Chess } from '../../vendor/chess.min.js';
import { launch, newPage, go, expectBoard, movePiece, sleep } from './helpers.mjs';

let browser;
before(async () => { browser = await launch(); });
after(async () => { await browser.close(); });

const status = (page) => page.$eval('#train-status', (e) => e.textContent);

test('trainer: a correct move is accepted, a wrong one is rejected', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/train/sicilian-defense-najdorf-variation');
    const cfg = await page.$eval('#train-data', (e) => JSON.parse(e.textContent));
    const line = new Chess();
    line.load_pgn(cfg.lines[0].pgn, { sloppy: true });
    const sans = line.history();
    const mine = (i) => (i % 2 === 0) === (cfg.color === 'white');
    const first = sans.findIndex((_, i) => mine(i));
    assert.ok(first >= 0 && first < sans.length - 1, 'the line has a move for the user with another after it');

    // The opponent's moves before the user's first one are played for them.
    const game = new Chess();
    sans.slice(0, first).forEach((s) => game.move(s));
    await expectBoard(page, '#train-board', game);
    assert.match(await status(page), /^You play /);

    // A wrong move: any legal move but the line's own.
    const wrong = game.moves({ verbose: true }).find((m) => m.san.replace(/[+#]/g, '') !== sans[first].replace(/[+#]/g, ''));
    await movePiece(page, '#train-board', wrong.from, wrong.to);
    await page.waitForFunction(() => /not this line/.test(document.getElementById('train-status').textContent));
    await expectBoard(page, '#train-board', game);

    // The right one.
    const right = game.move(sans[first]);
    await movePiece(page, '#train-board', right.from, right.to);
    await page.waitForFunction(() => document.getElementById('train-status').textContent === 'Right.');
    assert.deepEqual(page.problems, []);
  } finally { await page.close(); }
});

test('trainer: "Show move" names the next move of the line', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/train/sicilian-defense');
    await page.waitForFunction(() => /^You play/.test(document.getElementById('train-status').textContent));
    await sleep(600); // the opponent's first move is played after 350 ms
    await page.click('#train-hint');
    await page.waitForFunction(() => /^The move is /.test(document.getElementById('train-status').textContent));
  } finally { await page.close(); }
});

test('play: a move on the board shows in the game list and the Lichess link', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/play/sicilian-defense');
    await page.waitForSelector('.play-engine-state[data-state="ready"]', { timeout: 20000 });
    // The Sicilian is Black's opening: the page puts the user on Black and the engine moves first.
    assert.ok(await page.$eval('#play-board', (e) => e.classList.contains('orientation-black')));
    await page.waitForFunction(() => document.querySelectorAll('#play-moves li:last-child span:not(.move-no)').length >= 1
      && document.querySelectorAll('#play-moves .move-book').length === 2
      && document.querySelectorAll('#play-moves li').length >= 2);
    const before = await page.$$eval('#play-moves li span:not(.move-no)', (s) => s.map((x) => x.textContent));
    assert.deepEqual(before.slice(0, 2), ['e4', 'c5']);
    assert.equal(before.length, 3, 'one engine move after the book line');

    await movePiece(page, '#play-board', 'd7', 'd6');
    await page.waitForFunction(() => [...document.querySelectorAll('#play-moves li span:not(.move-no)')].some((s) => s.textContent === 'd6'));
    const after = await page.$$eval('#play-moves li span:not(.move-no)', (s) => s.map((x) => x.textContent));
    assert.equal(after[3], 'd6');
    assert.ok((await page.$eval('#play-lichess', (a) => a.href)).includes('d6'));

    // Mid-game, New game asks before it throws the game away.
    page.once('dialog', (d) => d.accept());
    await page.click('#play-new');
    await page.waitForFunction(() => document.querySelectorAll('#play-moves li span:not(.move-no)').length <= 3);
    assert.deepEqual(page.problems, []);
  } finally { await page.close(); }
});

test('on a laptop screen the trainer and play buttons stay above the fold', async () => {
  const page = await newPage(browser, { width: 1440, height: 760 });
  try {
    for (const [path, sel] of [['/train/london-system', '#train-restart'], ['/play/london-system', '.play-board-wrap .board-controls button']]) {
      await go(page, path);
      const bottom = await page.$eval(sel, (b) => b.getBoundingClientRect().bottom);
      assert.ok(bottom <= 760, `${path}: ${sel} ends at ${bottom}px`);
    }
  } finally { await page.close(); }
});

test('trainer: after a finished line, "Next line" stands out and gives the most played new one', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/train/italian-game');
    await page.waitForFunction(() => /^You play/.test(document.getElementById('train-status').textContent));
    const lines = await page.$eval('#train-data', (e) => JSON.parse(e.textContent).lines);
    assert.equal(lines[0].slug, 'italian-game');
    for (const san of ['e4', 'Nf3', 'Bc4']) {
      await page.waitForFunction(() => !document.getElementById('train-move').disabled);
      await page.type('#train-move', san);
      await page.keyboard.press('Enter');
      await sleep(600);
    }
    await page.waitForFunction(() => /^Line complete/.test(document.getElementById('train-status').textContent));
    assert.ok(await page.$eval('#train-hint', (b) => b.disabled));
    assert.ok(await page.$eval('#train-next', (b) => b.classList.contains('is-next-step')));
    // Twice in a row: the second and the third line, not back and forth.
    for (const n of [1, 2]) {
      await page.click('#train-next');
      assert.ok((await page.$eval('#train-line', (a) => a.href)).endsWith('/' + lines[n].slug));
    }
    assert.equal(await page.$eval('#train-hint', (b) => b.disabled), false);
    assert.deepEqual(page.problems, []);
  } finally { await page.close(); }
});

test('trainer: the "drill all" box says this line plus the lines that continue it', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/train/london-system');
    const n = (await page.$eval('#train-data', (e) => JSON.parse(e.textContent))).lines.length;
    assert.match(await page.$eval('#train-all-label', (e) => e.textContent),
      new RegExp(`^Drill all ${n} lines: this one and the ${n - 1 === 1 ? 'named line that continues' : (n - 1) + ' named lines that continue'} it\\. `));
  } finally { await page.close(); }
});

test('play: Stockfish starts at Casual (~1500); a saved level wins', async () => {
  const page = await newPage(browser);
  try {
    await go(page, '/play/london-system');
    const checked = () => page.$eval('#play-difficulty [aria-checked="true"]', (b) => b.dataset.level);
    assert.equal(await checked(), '5');
    await page.evaluate(() => localStorage.setItem('codex-engine-level', '15:1500:0'));
    await go(page, '/play/london-system');
    assert.equal(await checked(), '15');
  } finally { await page.close(); }
});
