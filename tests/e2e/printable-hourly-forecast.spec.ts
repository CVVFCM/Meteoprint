import {test, expect} from '@playwright/test';


test.describe('Printable hourly forecast view', () => {
    test('the table fills the A4 width with equal margins', async ({page}) => {
        // A4 portrait at 96 dpi. The screen's max-width used to leak onto paper and
        // leave the table short of the right margin.
        await page.setViewportSize({width: 794, height: 1123});
        await page.goto('/forecast/cvvfcm/hours');
        await page.emulateMedia({media: 'print'});

        const box = await page.locator('.hours').boundingBox();
        if (!box) {
            throw new Error('The hourly table is not rendered in print');
        }
        expect(Math.abs(box.x - (794 - box.x - box.width))).toBeLessThanOrEqual(1);
    });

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
