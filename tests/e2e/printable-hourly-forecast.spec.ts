import {test, expect} from '@playwright/test';


test.describe('Printable hourly forecast view', () => {
    test('CVVFCM hourly page is printable', async ({page}) => {
        await page.goto('/forecast/cvvfcm/hours');
        await page.emulateMedia({media: 'print'});

        await page.waitForSelector('.hour__icon');

        await expect(page).toHaveScreenshot(
            'hourly-forecast-print-cvvfcm.png',
            {
                maxDiffPixelRatio: .01,
                mask: [
                    page.locator('.hour'),
                ],
            },
        );
    });
});
