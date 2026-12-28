// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Accessibility of the map field of a database entry: automatic checks against WCAG 2.2 A and AA with axe, use
 * without a mouse, and use at 200 % zoom. An automatic check finds only part of
 * all barriers; a clean result is no statement of conformance.
 */

import AxeBuilder from '@axe-core/playwright';
import {test, expect, Page} from '@playwright/test';
import {readEnv, login, scriptsReady} from './support/env';

const REGION = '.datafield_vimipad_editor';

const env = readEnv();

/**
 * The rules a region of the page breaks, with the elements concerned.
 *
 * @param page The page.
 * @param region The region to check.
 */
async function violations(page: Page, region = '[role="main"]'): Promise<string[]> {
    const result = await new AxeBuilder({page}).include(region)
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    // Something must have been checked, or an empty list says nothing.
    expect(result.passes.length).toBeGreaterThan(5);
    return result.violations.map(v => `${v.id}: ${v.nodes.map(n => n.target.join(' ')).join(', ')}`);
}

/**
 * Add a concept without a mouse: reach the field, type, move on to the button, press it.
 *
 * @param page The page.
 * @param label The concept label.
 */
async function addByKeyboard(page: Page, label: string): Promise<void> {
    const group = page.getByRole('group', {name: /Add concept/i});
    const button = group.getByRole('button', {name: /^Add$/});
    await group.getByLabel(/Concept label/i).focus();
    await page.keyboard.type(label);
    for (let i = 0; i < 12 && !await button.evaluate(b => b === document.activeElement); i++) {
        await page.keyboard.press('Tab');
    }
    await expect(button).toBeFocused();
    // The focus can be seen.
    const marked = await button.evaluate(b => {
        const style = getComputedStyle(b);
        return style.boxShadow !== 'none' || (style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) > 0);
    });
    expect(marked).toBe(true);
    await page.keyboard.press('Enter');
}

/**
 * Open the form for a new entry with a map field.
 *
 * @param page The page.
 */
async function openMap(page: Page): Promise<void> {
    await login(page, env.baseURL, env.student);
    await page.goto(`${env.baseURL}/mod/data/edit.php?d=${env.dataId}&lang=en`);
    await scriptsReady(page);
    await expect(page.getByRole('group', {name: /Add concept/i})).toBeVisible({timeout: 30_000});
    // Moodle's own scripts move the focus while the page starts.
    await scriptsReady(page);
}

test.describe('datafield_vimipad - accessibility', () => {
    // The check must be able to fail, or the other results are worth nothing.
    test('X0 - control: a nameless button is reported', async ({page}) => {
        await openMap(page);
        await page.evaluate(region => document.querySelector(region)!.append(document.createElement('button')), REGION);
        expect((await violations(page, REGION)).join()).toContain('button-name');
    });

    test('X1 - the map field breaks no rule', async ({page}) => {
        await openMap(page);
        expect(await violations(page, REGION)).toEqual([]);
    });

    test('X2 - a concept can be added with the keyboard alone', async ({page}) => {
        await openMap(page);
        const label = 'Keyboard ' + Date.now().toString(36);
        await addByKeyboard(page, label);
        await expect(page.locator('.vimipad-canvas-node', {hasText: label})).toBeVisible();
    });

    // 1280 x 800 at 200 % leaves 640 x 400 CSS pixels.
    test('X3 - the map field stays usable at 200 % zoom', async ({page}) => {
        await page.setViewportSize({width: 640, height: 400});
        await openMap(page);
        const label = 'Zoomed ' + Date.now().toString(36);
        await addByKeyboard(page, label);
        await expect(page.locator('.vimipad-canvas-node', {hasText: label})).toBeAttached();
        const wider = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(wider).toBeLessThanOrEqual(0);
    });

    /** Keyboard alone, and what is said about it. The list is the way to read and edit a map without seeing it. */
    test('X4 - a map can be read and edited in the list', async ({page}) => {
        await openMap(page);
        await page.getByRole('button', {name: 'List', exact: true}).focus();
        await page.keyboard.press('Space');
        const spoken = page.locator('.vimipad-sr-only[role="status"]');
        const [first, second] = ['Water ', 'Steam '].map(word => word + Date.now().toString(36));
        for (const label of [first, second]) {
            await addByKeyboard(page, label);
            await expect(spoken).toHaveText(new RegExp(`Added: ${label}`));
            // The focus stays where it was while the edit was on its way.
            await expect(page.getByRole('group', {name: /Add concept/i}).getByRole('button', {name: /^Add$/})).toBeFocused();
        }
        const relation = page.getByRole('group', {name: /Add relation/i});
        await relation.getByLabel('Subject').selectOption({label: first});
        await relation.getByPlaceholder('Relation').fill('becomes');
        await relation.getByLabel('Object').selectOption({label: second});
        await relation.getByRole('button', {name: /^Add$/}).focus();
        await page.keyboard.press('Enter');
        await expect(spoken).toHaveText(new RegExp(`Added: ${first} becomes ${second}`));
        const list = page.locator('.vimipad-listview');
        await expect(list.getByRole('row', {name: new RegExp(`${first} becomes ${second}`)})).toBeVisible();
        expect(await violations(page, '.vimipad-editor')).toEqual([]);
        // Rename a concept, then delete it.
        await list.getByRole('button', {name: `Rename concept: ${first}`}).focus();
        await page.keyboard.press('Enter');
        await page.keyboard.press('ControlOrMeta+a');
        await page.keyboard.type(`${first} cold`);
        await page.keyboard.press('Enter');
        await expect(spoken).toHaveText(new RegExp(`Changed: ${first} cold`));
        await expect(list.getByRole('button', {name: `Rename concept: ${first} cold`})).toBeFocused();
        await page.keyboard.press('Tab');
        await expect(list.getByRole('button', {name: `Delete concept: ${first} cold`})).toBeFocused();
        await page.keyboard.press('Enter');
        await expect(spoken).toHaveText(new RegExp(`Deleted: ${first} cold`));
        await expect(list.getByRole('heading', {name: 'Concepts and relations'})).toBeFocused();
        await expect(list.getByRole('row', {name: new RegExp(second)})).toHaveCount(0);
    });
});
