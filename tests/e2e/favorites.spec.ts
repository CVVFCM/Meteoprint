import {test, expect} from '@playwright/test';

// localStorage + fetch flows are browser-independent; one engine is enough.
test.skip(({browserName}) => browserName !== 'chromium', 'covered on Chromium only');

test.describe('Favorites', () => {
    test('starring a spot persists across reloads and shows on the homepage', async ({page}) => {
        await page.goto('/forecast/cvvfcm');
        await page.waitForSelector('.slot__icon');

        const star = page.locator('.forecast__favorite');
        await expect(star).toHaveAttribute('aria-pressed', 'false');

        // Listen for the server write BEFORE clicking (the response can win the race).
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/api/favorites') && 'POST' === response.request().method() && response.ok()),
            star.click(),
        ]);
        await expect(star).toHaveAttribute('aria-pressed', 'true');

        await page.reload();
        await page.waitForSelector('.slot__icon');
        await expect(page.locator('.forecast__favorite')).toHaveAttribute('aria-pressed', 'true');

        // domcontentloaded: the full "load" event can hang on the third-party consent
        // script under parallel test load; the favorites fetch only needs the DOM.
        await page.goto('/', {waitUntil: 'domcontentloaded'});
        const item = page.locator('.home__favorites-link');
        await expect(item).toHaveText('CVVFCM');

        // Un-star from the forecast page; the homepage list empties.
        await page.goto('/forecast/cvvfcm');
        await page.waitForSelector('.forecast__favorite[aria-pressed="true"]');
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/api/favorites') && 'DELETE' === response.request().method() && response.ok()),
            page.locator('.forecast__favorite').click(),
        ]);

        await page.goto('/', {waitUntil: 'domcontentloaded'});
        await expect(page.locator('.home__favorites-empty')).toBeVisible();
    });
});
