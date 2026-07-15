import {test, expect, devices} from '@playwright/test';

test.use({...devices['Pixel 5']});

test.describe('Mobile hourly forecast view', () => {
    test('CVVFCM hourly page fits a phone viewport', async ({page}) => {
        await page.goto('/forecast/cvvfcm/hours');

        await page.waitForSelector('.hour__icon');
        await expect(page.locator('h1')).toBeVisible();

        // Hide the third-party consent widget and the dev toolbar BEFORE measuring overflow:
        // the toolbar's AJAX-request table (a Mercure/Turbo request in flight) is wider than
        // a phone viewport and would flakily fail the check. Also keeps the snapshot stable
        // across environments (the consent script may not load in CI).
        await page.addStyleTag({content: 'uzu-consent, .sf-toolbar { display: none !important; }'});

        // The whole page must fit the phone width — no horizontal scroll.
        const overflow = await page.evaluate(
            () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
        );
        expect(overflow).toBeLessThanOrEqual(1);

        await expect(page).toHaveScreenshot(
            'hourly-forecast-mobile-cvvfcm.png',
            {
                maxDiffPixelRatio: .01,
                // Mask the dynamic forecast values (same as the print test).
                mask: [
                    page.locator('.hour'),
                ],
            },
        );
    });
});
