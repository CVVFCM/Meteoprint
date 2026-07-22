import {test, expect, Page} from '@playwright/test';

// page.pdf() is Chromium-only; the orientation logic is browser-independent CSS.
test.skip(({browserName}) => browserName !== 'chromium', 'page.pdf() requires Chromium');

/**
 * Reads the first /MediaBox from the PDF (plain text in Chromium output) and
 * returns [width, height] in points.
 */
async function pdfPageSize(page: Page): Promise<[number, number]> {
    const buffer = await page.pdf({preferCSSPageSize: true});
    const match = buffer.toString('latin1').match(/\/MediaBox\s*\[\s*[\d.]+\s+[\d.]+\s+([\d.]+)\s+([\d.]+)\s*\]/);
    if (!match) {
        throw new Error('No /MediaBox found in PDF');
    }

    return [parseFloat(match[1]), parseFloat(match[2])];
}

test.describe('Print orientation', () => {
    test('two-day bulletin prints A4 landscape', async ({page}) => {
        await page.goto('/forecast/cvvfcm');
        await page.waitForSelector('.slot__icon');

        const [width, height] = await pdfPageSize(page);
        expect(width).toBeGreaterThan(height);
    });

    test('hourly bulletin prints A4 portrait', async ({page}) => {
        await page.goto('/forecast/cvvfcm/hours');
        await page.waitForSelector('.hour__icon');

        const [width, height] = await pdfPageSize(page);
        expect(height).toBeGreaterThan(width);
    });

    test('two-day bulletin still prints landscape after a Turbo visit to the hourly view', async ({page}) => {
        // Regression: Turbo Drive merges <head> across visits; without
        // data-turbo-track="dynamic" the hourly sheet's @page a4 portrait rule
        // leaked onto the daily page after in-app navigation.
        await page.goto('/forecast/cvvfcm/hours');
        await page.waitForSelector('.hour__icon');

        await page.click('.forecast__view-switch');
        await page.waitForSelector('.forecast__grid .slot__icon');

        const [width, height] = await pdfPageSize(page);
        expect(width).toBeGreaterThan(height);
    });

    test('hourly bulletin prints portrait after a Turbo visit from the daily view', async ({page}) => {
        await page.goto('/forecast/cvvfcm');
        await page.waitForSelector('.slot__icon');

        await page.click('.forecast__view-switch');
        await page.waitForSelector('.hour__icon');

        const [width, height] = await pdfPageSize(page);
        expect(height).toBeGreaterThan(width);
    });
});
