import {test, expect} from '@playwright/test';

// A Stimulus action, independent of the engine; one browser is enough.
test.skip(({browserName}) => browserName !== 'chromium', 'covered on Chromium only');

test.describe('Print button', () => {
    for (const path of ['/forecast/cvvfcm', '/forecast/cvvfcm/hours']) {
        test(`opens the print dialog on ${path}`, async ({page}) => {
            await page.addInitScript(() => {
                window.print = () => {
                    document.documentElement.dataset.printed = 'true';
                };
            });
            await page.goto(path);

            const button = page.locator('.forecast__print');
            await expect(button).toBeVisible();
            // Stimulus controllers load lazily: retry until the action is bound.
            await expect(async () => {
                await button.click();
                await expect(page.locator('html')).toHaveAttribute('data-printed', 'true', {timeout: 250});
            }).toPass();
        });
    }

    test('never reaches the paper', async ({page}) => {
        await page.goto('/forecast/cvvfcm');
        await page.emulateMedia({media: 'print'});

        await expect(page.locator('.forecast__print')).toBeHidden();
        await expect(page.locator('.lake').first()).toBeHidden();
    });
});
