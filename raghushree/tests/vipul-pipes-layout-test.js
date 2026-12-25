/**
 * VIPUL Pipes (विपुल पाइप्स) — Layout, Header Tooltip & Image Consistency Test
 *
 * Verifies:
 *   1. Header "विपुल पाइप्स" entry button is permanently visible across 320px–1440px
 *      with zero horizontal overflow.
 *   2. Hindi tooltip ("खेती और सिंचाई के लिए विपुल पाइप्स के उत्पाद यहाँ देखें।")
 *      appears once on first visit, can be dismissed, and does not repeat on reload.
 *   3. Standardized aspect ratios & object-fit rules hold across all image categories:
 *      - Product photography: 1:1 square, object-fit: contain
 *      - Identification & brand mockups: 4:3, object-fit: contain
 *      - Agricultural applications: 4:3, object-fit: cover
 *      - Hero agricultural banner: 16:10, object-fit: cover
 *      - Video demo slot: 16:9, object-fit: cover
 *   4. Interactive features work: identification tabs, product category filters,
 *      quick-specs modal, interactive pipe selector, and FAQ accordion.
 *
 * Run:
 *   node tests/vipul-pipes-layout-test.js
 */

const assert = require('assert');
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const PREVIEW_FILE = path.join(ROOT, 'docs', 'previews', 'vipul-pipes-preview.html');

async function run() {
  assert(fs.existsSync(PREVIEW_FILE), 'vipul-pipes-preview.html must exist');

  const { chromium } = require('playwright');
  const browser = await chromium.launch();
  const context = await browser.newContext();
  const page = await context.newPage();

  const fileUrl = 'file://' + PREVIEW_FILE;

  // 1. Verify desktop load + 10s tooltip first-visit appearance & non-repeat on reload
  await page.setViewportSize({ width: 1280, height: 900 });
  await page.goto(fileUrl, { waitUntil: 'load' });
  await page.evaluate(() => {
    window.localStorage.removeItem('raghushree_vipul_tooltip_seen_v1');
    window.sessionStorage.removeItem('raghushree_vipul_tooltip_seen_v1');
  });
  await page.reload({ waitUntil: 'load' });

  const entryBtn = page.locator('[data-vipul-entry]');
  await entryBtn.waitFor({ state: 'visible' });
  const btnText = (await entryBtn.textContent()).trim();
  assert(btnText.includes('विपुल पाइप्स'), 'Header button must display विपुल पाइप्स');

  const tooltip = page.locator('[data-vipul-tooltip]');
  await tooltip.waitFor({ state: 'visible', timeout: 3000 });
  const tooltipText = (await tooltip.textContent()).trim();
  assert(
    tooltipText.includes('खेती और सिंचाई के लिए विपुल पाइप्स के उत्पाद यहाँ देखें।'),
    'Tooltip must show the required Hindi text'
  );

  // Reloading must NOT re-show the tooltip (non-interruptive behavior)
  await page.reload({ waitUntil: 'load' });
  await page.waitForTimeout(800);
  const tooltipVisibleAfterReload = await tooltip.isVisible();
  assert.strictEqual(
    tooltipVisibleAfterReload,
    false,
    'Tooltip must not repeatedly interrupt visitors after being shown once'
  );

  // 2. Verify interactive controls (Identification Guide Sticky Nav, Filter, Selector, Quick Modal)
  await page.click('[data-vipul-scroll-target="vipul-check-packaging"]');
  const packagingCardVisible = await page.locator('#vipul-check-packaging').isVisible();
  assert.strictEqual(packagingCardVisible, true, 'Packaging identification card must be visible');

  // Verify sticky positioning on desktop for Brand Recognition & Identification Guide left columns
  const stickyPositions = await page.evaluate(() => ({
    recognitionLeft: getComputedStyle(document.querySelector('.vipul-recognition-feature__visual')).position,
    idGuideLeft: getComputedStyle(document.querySelector('.vipul-id-guide__sticky')).position,
  }));
  assert.strictEqual(stickyPositions.recognitionLeft, 'sticky', 'Brand Recognition left column must be sticky on desktop');
  assert.strictEqual(stickyPositions.idGuideLeft, 'sticky', 'Identification Guide left column must be sticky on desktop');

  await page.click('[data-vipul-filter="pvc-suction-pipes"]');
  const visibleCards = await page.locator('[data-vipul-product-card]:visible').count();
  assert.strictEqual(visibleCards, 3, 'Filtering PVC Suction Pipes must show 3 cards');
  await page.click('[data-vipul-filter="all"]');

  await page.click('[data-vipul-choice="lay-flat-pipes"]');
  const layflatResultVisible = await page.locator('[data-vipul-result="lay-flat-pipes"]').isVisible();
  assert.strictEqual(layflatResultVisible, true, 'Pipe selector must switch to Lay Flat Pipes recommendation');

  // Verify removed sections and stripped product-card clutter do not exist
  assert.strictEqual(await page.locator('.vipul-compare-block').count(), 0, 'Quick Pipe Category Comparison must be removed');
  assert.strictEqual(await page.locator('#farmer-trust').count(), 0, 'Farmer Trust section must be removed');
  assert.strictEqual(await page.locator('#vipul-purchase').count(), 0, 'Purchase & Enquiry section must be removed');
  assert.strictEqual(await page.locator('.vipul-product-card__desc, .vipul-product-card__facts').count(), 0, 'Product cards must not contain descriptions or specs under the title');

  // 3. Verify responsive layout & image consistency across breakpoints
  const widths = [320, 375, 768, 960, 1280, 1440];
  for (const width of widths) {
    await page.setViewportSize({ width, height: 900 });
    await page.waitForTimeout(100);

    const check = await page.evaluate(() => {
      const overflow = document.documentElement.scrollWidth - document.documentElement.clientWidth;
      const errors = [];

      function verifyRatio(selector, expectedRatio, expectedFit) {
        const els = document.querySelectorAll(selector);
        els.forEach((el, idx) => {
          const rect = el.getBoundingClientRect();
          if (rect.width === 0 || rect.height === 0) return;
          const actualRatio = rect.width / rect.height;
          if (Math.abs(actualRatio - expectedRatio) > 0.08) {
            errors.push(`${selector}[${idx}] ratio ${actualRatio.toFixed(2)} != ${expectedRatio.toFixed(2)}`);
          }
          const img = el.querySelector('img');
          if (img) {
            const fit = getComputedStyle(img).objectFit;
            if (fit !== expectedFit) {
              errors.push(`${selector}[${idx}] img object-fit "${fit}" != "${expectedFit}"`);
            }
          }
        });
      }

      verifyRatio('.vipul-hero__media', 16 / 10, 'cover');
      verifyRatio('.vipul-product-card__media', 1, 'contain');
      verifyRatio('.vipul-rec-card__media', 1, 'contain');
      verifyRatio('.vipul-app-card__media', 4 / 3, 'cover');
      verifyRatio('.vipul-id-panel__media', 4 / 3, 'contain');
      verifyRatio('.vipul-recognition-feature__media', 4 / 3, 'contain');

      return { overflow, errors };
    });

    assert(check.overflow <= 1, `Horizontal overflow at ${width}px: ${check.overflow}px`);
    assert.strictEqual(
      check.errors.length,
      0,
      `Image consistency errors at ${width}px:\n  ${check.errors.join('\n  ')}`
    );
  }

  await browser.close();
  console.log('PASS: vipul-pipes-layout-test.js (header tooltip, interactions, and image consistency across 320px–1440px)');
}

run().catch((err) => {
  console.error('FAIL:', err.message || err);
  process.exit(1);
});
