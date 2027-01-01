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
 * The reference maps of ViMi Pad as entries of a database: in the list, on their own and in the form.
 *
 * Every entry has two maps whose elements have the same ids.
 */

import {createRequire} from 'module';
import {join} from 'path';
import {expect, Locator, Page, test} from '@playwright/test';
import {login, readEnv, Reference, ReferenceMap} from './support/env';

const env = readEnv();
const {maps, deviationsOf} = createRequire(__filename)(join(env.referenceDir, 'browser.js')) as Reference;
const suite = `playwright datafield_vimipad, Moodle ${process.env.VIMIPAD_MOODLE ?? ''}`.trim();
const database = `${env.baseURL}/mod/data/view.php?d=${env.reference.id}&lang=en`;

const expectReference = async(svg: Locator, map: ReferenceMap, path: string): Promise<void> => {
    await expect(svg.locator('.vimipad-canvas-node')).toHaveCount(map.stored.nodes.length, {timeout: 30_000});
    expect.soft(await deviationsOf(svg, map, suite, path), `${map.id}, ${path}`).toEqual([]);
};
/** The drawing of a field in an entry that is shown. */
const shown = (page: Page, field: number, entry: number): Locator =>
    page.locator(`#field_${env.reference.fields[field]}_r${env.reference.entries[entry]}_editor svg.vimipad-canvas`);
const button = (scope: Page | Locator, name: string): Locator => scope.getByRole('button', {name, exact: true});

test('M1 - in the list every map is drawn once it comes into sight', async({page}) => {
    test.setTimeout(400_000);
    await login(page, env.baseURL, env.other);
    await page.goto(`${database}&mode=list&perpage=100`);
    const place = (field: number, entry: number): Locator =>
        page.locator(`#field_${env.reference.fields[field]}_r${env.reference.entries[entry]}_editor`);
    await expect(place(0, 0)).toBeAttached();
    // What is far away has not been drawn.
    await expect(page.locator('.datafield_vimipad_browse svg.vimipad-canvas').first()).toBeVisible({timeout: 30_000});
    expect(await page.locator('svg.vimipad-canvas').count()).toBeLessThan(maps.length);
    for (const [i] of maps.entries()) {
        for (const field of [0, 1]) {
            await place(field, i).scrollIntoViewIfNeeded();
            await expectReference(shown(page, field, i), maps[(i + field) % maps.length], 'list');
        }
    }
    // And once more, after all the others are there as well.
    await place(0, 0).scrollIntoViewIfNeeded();
    await expectReference(shown(page, 0, 0), maps[0], 'list, scrolled back');
    await expect(button(page, 'Tidy up')).toHaveCount(0);
});

test('M2 - an entry on its own, and in the form', async({page}) => {
    test.setTimeout(400_000);
    await login(page, env.baseURL, env.student);
    for (const [i, map] of maps.entries()) {
        await page.goto(`${database}&rid=${env.reference.entries[i]}`);
        await expectReference(shown(page, 0, i), map, 'single entry');
        await page.goto(`${env.baseURL}/mod/data/edit.php?d=${env.reference.id}&rid=${env.reference.entries[i]}&lang=en`);
        await expectReference(page.locator(`#field_${env.reference.fields[0]}_editor svg.vimipad-canvas`), map, 'form');
        expect(JSON.parse(await page.locator(`#field_${env.reference.fields[0]}_value`).inputValue()), map.id).toEqual(map.stored);
    }
});

test('M3 - looking around changes nothing, and tidying up one field leaves the other alone', async({page}) => {
    test.setTimeout(120_000);
    const entry = maps.findIndex(map => map.id === 'all-conceptmap');
    await login(page, env.baseURL, env.student);
    await page.goto(`${env.baseURL}/mod/data/edit.php?d=${env.reference.id}&rid=${env.reference.entries[entry]}&lang=en`);
    const [first, second] = env.reference.fields.map(id => page.locator(`#field_${id}_editor`));
    const values = (): Promise<string[]> =>
        Promise.all(env.reference.fields.map(id => page.locator(`#field_${id}_value`).inputValue()));
    await expect(second.locator('svg.vimipad-canvas')).toBeVisible({timeout: 30_000});
    const before = await values();
    await button(first, 'Fit to view').click();
    await button(first, '100 % (regular size)').click();
    await first.locator('svg.vimipad-canvas').focus();
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('-');
    expect(await values()).toEqual(before);

    await button(first, 'Tidy up').click();
    await first.locator('.vimipad-tidy-rebuild-all').click();
    await expect.poll(async() => (await values())[0], {timeout: 30_000}).not.toBe(before[0]);
    const after = await values();
    expect(after[1]).toBe(before[1]);
    // Places have changed. Sizes, labels, styles and what belongs to what have not.
    const [was, is] = [before[0], after[0]].map(value => JSON.parse(value));
    expect(is.nodes).toEqual(was.nodes);
    expect(is.relations).toEqual(was.relations);
    expect(JSON.parse(is.layoutjson).size).toEqual(was.layout.size);
    await button(first, 'Undo').click();
    await expectReference(first.locator('svg.vimipad-canvas'), maps[entry], 'form, tidied up and taken back');
});
