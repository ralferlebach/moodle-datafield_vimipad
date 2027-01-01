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
 * User-story browser tests for datafield_vimipad, grouped by role. Each test
 * records a video on every run - see playwright.config.ts. Requires a seeded,
 * running site (see seed.php).
 */

import {test, expect, Page} from '@playwright/test';
import {readEnv, login, scriptsReady} from './support/env';

const env = readEnv();

test.describe('datafield_vimipad - Teacher stories', () => {
    // T1: the ViMi Pad field is listed in the database's field management.
    test('T1 - the ViMi Pad field is listed', async ({page}) => {
        await login(page, env.baseURL, env.teacher);
        await page.goto(`${env.baseURL}/mod/data/field.php?d=${env.dataId}&lang=en`);
        // The field's name is shown in the field list.
        await expect(page.getByText('Map', {exact: false}).first()).toBeVisible({timeout: 20_000});
        // The field type also appears, but "ViMi Pad" additionally occurs inside
        // the collapsed action menu of each row, which is hidden. Assert the type
        // is present in the document rather than visible, so the hidden menu copy
        // does not decide the outcome.
        await expect(page.getByText(/ViMi Pad/i).first()).toBeAttached({timeout: 20_000});
    });

    // T2: with an entry already holding a map, changing the profile is refused;
    // everything else about the field can still be changed.
    test('T2 - the profile is locked once entries hold maps', async ({page}) => {
        await login(page, env.baseURL, env.teacher);
        const openField = async(): Promise<void> => {
            await page.goto(`${env.baseURL}/mod/data/field.php?d=${env.dataId}&lang=en`);
            await scriptsReady(page);
            const row = page.getByRole('row', {name: /ViMi Pad/});
            await row.getByRole('button').first().click();
            await page.getByRole('menuitem', {name: 'Edit'}).click();
            await expect(page.locator('select[name="param1"]')).toBeVisible();
        };
        const profile = page.locator('select[name="param1"]');
        const description = page.locator('input[name="description"]');

        await openField();
        await expect(profile).toHaveValue('conceptmap');
        expect(await profile.locator('option').count()).toBeGreaterThan(5);
        await profile.selectOption('flow');
        await page.getByRole('button', {name: 'Save', exact: true}).click();
        await expect(page.getByText(/profile cannot be changed/i).first()).toBeVisible();
        await openField();
        await expect(profile).toHaveValue('conceptmap');

        const text = 'Described ' + Date.now();
        await description.fill(text);
        await page.getByRole('button', {name: 'Save', exact: true}).click();
        await openField();
        await expect(description).toHaveValue(text);
        await expect(profile).toHaveValue('conceptmap');
    });
});

test.describe('datafield_vimipad - Student stories', () => {
    // S2: the list view draws the stored map and offers no way to change it.
    test('S2 - a stored map is drawn read-only in the list view', async ({page}) => {
        await login(page, env.baseURL, env.other);
        await page.goto(`${env.baseURL}/mod/data/view.php?d=${env.dataId}&mode=list&lang=en`);
        const map = page.locator(`#field_${env.fieldId}_r${env.recordId}_editor`);
        await map.scrollIntoViewIfNeeded();
        await expect(map.locator('.vimipad-canvas-node', {hasText: 'Cat'})).toHaveCount(1, {timeout: 30_000});
        await expect(map.locator('.vimipad-canvas-node', {hasText: 'Animal'})).toHaveCount(1);
        await expect(map.locator('.vimipad-canvas-node')).toHaveCount(2);
        await expect(map).toContainText('is a');
        await expect(map.getByRole('group', {name: /Add concept/i})).toHaveCount(0);

        // The list says the same in words and offers no way to change it either.
        const value = page.locator(`#field_${env.fieldId}_r${env.recordId}_value`);
        const stored = await value.inputValue();
        await map.getByRole('button', {name: 'List', exact: true}).click();
        const list = map.locator('.vimipad-listview');
        await expect(list.locator('.vimipad-node-chips li')).toHaveText(['Cat', 'Animal']);
        await expect(list.getByRole('row', {name: /Cat is a Animal/})).toHaveCount(1);
        await expect(list.getByRole('button', {disabled: false})).toHaveCount(0);
        await expect(list.getByRole('button', {name: /concept/i})).toHaveCount(0);
        await expect(value).toHaveValue(stored);
        // The value is there to be shown, not to be submitted.
        await expect(page.locator(`#field_${env.fieldId}_r${env.recordId}_value`)).not.toHaveAttribute('name');
    });
});

/**
 * Add a concept through the editor's add form - the keyboard route a learner
 * uses in an entry form.
 *
 * @param page The page.
 * @param label The concept label.
 */
async function addConcept(page: Page, label: string): Promise<void> {
    const group = page.getByRole('group', {name: /Add concept/i});
    await group.getByLabel(/Concept label/i).fill(label);
    await group.getByRole('button', {name: /^Add$/}).click();
}

/**
 * The canvas node showing a label.
 *
 * @param page The page.
 * @param label The label.
 * @returns The node locator.
 */
function node(page: Page, label: string) {
    return page.locator('.vimipad-canvas-node', {hasText: label}).first();
}

/**
 * Open a fresh entry form and wait until the editor can take input.
 *
 * @param page The page.
 */
async function openEntryForm(page: Page): Promise<void> {
    await login(page, env.baseURL, env.student);
    await page.goto(`${env.baseURL}/mod/data/edit.php?d=${env.dataId}&lang=en`);
    await expect(page.getByRole('group', {name: /Add concept/i})).toBeVisible({timeout: 30_000});
}

test.describe('datafield_vimipad - editing a map in an entry', () => {
    // A learner builds a map through the form, saves the entry, and finds the
    // map again. Guards the regression where the value transport minted no ids:
    // the first node showed only as a preview, the second never appeared, and
    // the entry was saved with an empty map.
    test('S3 - two concepts both appear, are saved and come back', async ({page}) => {
        await openEntryForm(page);

        await addConcept(page, 'Evaporation');
        await addConcept(page, 'Condensation');
        await expect(node(page, 'Evaporation')).toBeVisible();
        await expect(node(page, 'Condensation')).toBeVisible();

        // What the form will submit: the hidden field must already hold both.
        // display_add_field() names the pair <field>_editor and <field>_value.
        const editorId = await page.locator('.datafield_vimipad_editor').first().getAttribute('id');
        const value = await page.locator(`#${editorId!.replace(/_editor$/, '_value')}`).inputValue();
        const saved = JSON.parse(value);
        expect(saved.nodes.map((n: {label: string}) => n.label).sort()).toEqual(['Condensation', 'Evaporation']);
        for (const n of saved.nodes) {
            expect(n.stableid).toMatch(/^node_[0-9a-f]{12}$/);
        }

        // A copy lies on nothing, neither here nor in the saved entry.
        await node(page, 'Evaporation').click();
        await page.locator('.vimipad-node-dock').getByRole('button', {name: 'Duplicate node'}).click();
        const all = page.locator('.vimipad-canvas-node', {hasText: /Evaporation|Condensation/});
        const free = async (): Promise<void> => {
            await expect(all).toHaveCount(3, {timeout: 30_000});
            const boxes = await Promise.all([0, 1, 2].map(async i => (await all.nth(i).boundingBox())!));
            boxes.forEach((a, i) => boxes.slice(i + 1).forEach(b => {
                expect(a.x < b.x + b.width && b.x < a.x + a.width && a.y < b.y + b.height && b.y < a.y + a.height).toBe(false);
            }));
        };
        await free();
        const places = await all.evaluateAll(nodes => nodes.map(one => one.getAttribute('transform')).sort());

        await page.getByRole('button', {name: 'Save', exact: true}).click();

        // The saved entry shows the same concepts read-only.
        await expect(page.getByRole('button', {name: 'Save', exact: true})).toHaveCount(0, {timeout: 30_000});
        await free();
        expect(await all.evaluateAll(nodes => nodes.map(one => one.getAttribute('transform')).sort())).toEqual(places);
    });

    // Guards the regression where every lock request was answered with an
    // empty object, read as "refused", so each drag was dropped at once.
    test('S4 - a concept can be dragged', async ({page}) => {
        await openEntryForm(page);
        await addConcept(page, 'Precipitation');
        const target = node(page, 'Precipitation');
        await expect(target).toBeVisible();

        // Hovering waits until the page has stopped scrolling and the concept is under the pointer.
        await target.hover();
        const before = (await target.boundingBox())!;
        await page.mouse.down();
        await page.mouse.move(before.x + before.width / 2 + 160, before.y + before.height / 2 + 60, {steps: 12});
        await page.mouse.up();

        const after = (await target.boundingBox())!;
        expect(after.x - before.x).toBeGreaterThan(80);
    });

    // Guards the regression where tidying up started a map without stored
    // positions at the canvas origin and pushed it off the canvas.
    test('S5 - tidying up keeps every concept on screen', async ({page}) => {
        await openEntryForm(page);
        for (const label of ['Sun', 'Ocean', 'Cloud', 'River']) {
            await addConcept(page, label);
        }
        await expect(node(page, 'River')).toBeVisible();

        await page.getByRole('button', {name: 'Tidy up', exact: true}).click();
        await page.locator('.vimipad-tidy-rebuild-all').click();
        await expect(page.getByRole('button', {name: 'Undo', exact: true})).toBeEnabled();
        await page.getByRole('button', {name: 'Fit to view', exact: true}).click();

        const canvas = (await page.locator('svg.vimipad-canvas').first().boundingBox())!;
        for (const label of ['Sun', 'Ocean', 'Cloud', 'River']) {
            const box = await node(page, label).boundingBox();
            expect(box, `${label} must still be drawn`).not.toBeNull();
            expect(box!.x + box!.width / 2).toBeGreaterThan(canvas.x);
            expect(box!.x + box!.width / 2).toBeLessThan(canvas.x + canvas.width);
            expect(box!.y + box!.height / 2).toBeGreaterThan(canvas.y);
            expect(box!.y + box!.height / 2).toBeLessThan(canvas.y + canvas.height);
        }
    });

    // An entry through its whole life: positions are kept, others may look but
    // not touch, the search finds it by a label, and a second edit is stored.
    test('S6 - an entry keeps its map through reopening, search and editing', async ({browser}) => {
        test.setTimeout(120_000);
        const page = await (await browser.newContext()).newPage();
        // Whatever a learner writes, it is text for those who read it and search for it.
        const label = 'Zürich <img src="x" onerror="window.vimiattack = 1"> & "a<b" ' + Date.now();
        const harmless = async (p: Page) => {
            await expect(node(p, label)).toBeVisible({timeout: 30_000});
            await expect(p.locator('img[src="x"]')).toHaveCount(0);
            expect(await p.evaluate(() => (window as unknown as {vimiattack?: number}).vimiattack)).toBeUndefined();
        };
        await openEntryForm(page);
        await addConcept(page, label);
        const value = page.locator(`#field_${env.fieldId}_value`);
        const target = node(page, label);
        // Hovering waits until the page has stopped scrolling and the concept is under the pointer.
        await target.hover();
        const from = (await target.boundingBox())!;
        await page.mouse.down();
        await page.mouse.move(from.x + from.width / 2 + 150, from.y + from.height / 2 + 50, {steps: 10});
        await page.mouse.up();
        const drawn = JSON.parse(await value.inputValue());
        expect(Object.keys(JSON.parse(drawn.layoutjson).pos)).toEqual([drawn.nodes[0].stableid]);
        await page.getByRole('button', {name: 'Save', exact: true}).click();
        await expect(node(page, label)).toBeVisible({timeout: 30_000});
        const rid = /rid=(\d+)/.exec(page.url())?.[1]
            ?? /_r(\d+)_editor/.exec((await page.locator('.datafield_vimipad_browse', {hasText: label}).getAttribute('id'))!)![1];

        const edit = `${env.baseURL}/mod/data/edit.php?d=${env.dataId}&rid=${rid}&lang=en`;
        await page.goto(edit);
        await expect(node(page, label)).toBeVisible({timeout: 30_000});
        const reopened = JSON.parse(await value.inputValue());
        expect(reopened.nodes).toEqual(drawn.nodes);
        await harmless(page);
        expect(JSON.parse(reopened.layoutjson)).toEqual(JSON.parse(drawn.layoutjson));
        await addConcept(page, 'Second thought');
        await page.getByRole('button', {name: 'Save', exact: true}).click();
        await expect(node(page, 'Second thought')).toBeVisible({timeout: 30_000});
        await expect(node(page, label)).toBeVisible();

        const other = await (await browser.newContext()).newPage();
        await login(other, env.baseURL, env.other);
        const search = (term: string) => `${env.baseURL}/mod/data/view.php?d=${env.dataId}&mode=list&advanced=1`
            + `&f_${env.fieldId}=${encodeURIComponent(term)}&filter=1&lang=en`;
        await other.goto(search(label));
        await expect(other.locator(`#field_${env.fieldId}_r${rid}_editor`)).toHaveCount(1);
        await expect(other.locator('.datafield_vimipad_browse')).toHaveCount(1);
        // A map in a list is only drawn when it comes into view.
        await other.locator(`#field_${env.fieldId}_r${rid}_editor`).scrollIntoViewIfNeeded();
        await harmless(other);
        // Neither other words nor the names of the format itself find it.
        for (const term of ['nothing like this', 'stableid']) {
            await other.goto(search(term));
            await expect(other.locator('.datafield_vimipad_browse')).toHaveCount(0);
        }
        // Somebody else's entry cannot be opened for editing.
        await other.goto(edit);
        await expect(other.locator('.datafield_vimipad_editor')).toHaveCount(0);
        await other.context().close();
        await page.context().close();
    });

    // Where every entry needs a map, one whose last concept has been deleted again is none. The
    // form comes back with everything else that was typed, and the stored entry stays as it is.
    test('S7 - a required map cannot be left empty, in a new entry or later', async ({page}) => {
        await login(page, env.baseURL, env.student);
        const form = `${env.baseURL}/mod/data/edit.php?d=${env.required.id}&lang=en`;
        const title = page.locator(`[name="field_${env.required.title}"]`);
        const value = page.locator(`#field_${env.required.map}_value`);
        const removeAll = async() => {
            await page.getByRole('button', {name: 'List', exact: true}).click();
            await page.getByRole('button', {name: /^Delete concept/}).first().click();
            await expect.poll(async() => JSON.parse(await value.inputValue()).nodes).toEqual([]);
            await page.getByRole('button', {name: 'Canvas', exact: true}).click();
        };
        const save = () => page.getByRole('button', {name: 'Save', exact: true}).click();
        await page.goto(form);
        await title.fill('First & "best"');
        await addConcept(page, 'Short-lived');
        await expect(node(page, 'Short-lived')).toBeVisible();
        await removeAll();
        await save();
        await expect(page.locator('body')).toContainText('You must supply a value here.');
        await expect(title).toHaveValue('First & "best"');
        await addConcept(page, 'Permanent');
        await save();
        await expect(page).toHaveURL(/view\.php/);
        await expect(node(page, 'Permanent')).toBeVisible({timeout: 30_000});
        const rid = /rid=(\d+)/.exec(page.url())![1];

        await page.goto(`${form}&rid=${rid}`);
        await expect(node(page, 'Permanent')).toBeVisible({timeout: 30_000});
        await title.fill('Second');
        await removeAll();
        await save();
        await expect(page.locator('body')).toContainText('You must supply a value here.');
        await expect(title).toHaveValue('Second');
        await page.goto(`${env.baseURL}/mod/data/view.php?d=${env.required.id}&rid=${rid}&lang=en`);
        await expect(node(page, 'Permanent')).toBeVisible({timeout: 30_000});
        await expect(page.locator('#region-main')).toContainText('First & "best"');
    });

    // S8: a copy belongs to the container of its original, here as in the activity. Where there is no room, nothing
    // gets into the entry.
    test('S8 - a copy stays in the container of its original, or there is none', async ({page}) => {
        await login(page, env.baseURL, env.student);
        const form = `${env.baseURL}/mod/data/edit.php?d=${env.required.id}&lang=en`;
        const value = page.locator(`#field_${env.required.map}_value`);
        let rid = '';
        const again = async (): Promise<void> => {
            await page.getByRole('button', {name: 'Save', exact: true}).click();
            await expect(page).toHaveURL(/view\.php/);
            rid = rid || /rid=(\d+)/.exec(page.url())![1];
            await page.goto(`${form}&rid=${rid}`);
        };
        await page.goto(form);
        await page.locator(`[name="field_${env.required.title}"]`).fill('Containers');
        await expect(page.getByRole('group', {name: /Add concept/i})).toBeVisible({timeout: 30_000});
        const nodes = (label: string) => page.locator('.vimipad-canvas-node', {hasText: label});
        const box = (x: number, y: number, w: number, h: number): string => JSON.stringify({x, y, w, h});
        const map = {
            profile: 'conceptmap', revision: 1, relations: [],
            nodes: [
                {stableid: 'node_000000000001', type: 'concept', label: 'Tight', metadatajson: '{"locked":true}'},
                {stableid: 'node_000000000002', type: 'concept', label: 'Roomy', metadatajson: ''},
            ],
            containers: [
                {stableid: 'cont_000000000001', type: 'group', label: '', geometryjson: box(930, 560, 140, 80), metadatajson: ''},
                {stableid: 'cont_000000000002', type: 'group', label: 'Large', geometryjson: box(1150, 400, 400, 400), metadatajson: ''},
            ],
            layoutjson: '{"v":1,"pos":{"node_000000000001":{"x":1000,"y":600},"node_000000000002":{"x":1350,"y":600}},"size":{}}',
        };
        // Drawn by somebody earlier: stored with the entry, and opened again.
        await value.evaluate((input, json) => { (input as HTMLInputElement).value = json; }, JSON.stringify(map));
        await again();
        await expect(nodes('Roomy')).toHaveCount(1, {timeout: 30_000});
        const copy = async (label: string): Promise<void> => {
            await nodes(label).first().click();
            await page.locator('.vimipad-node-dock').getByRole('button', {name: 'Duplicate node'}).click();
        };
        const before = await value.inputValue();
        await copy('Tight');
        await expect(page.locator('.alert-danger')).toContainText('There is no room for a copy of “Tight” in its container');
        await expect(nodes('Tight')).toHaveCount(1);
        expect(await value.inputValue()).toBe(before);
        await expect(page.getByRole('button', {name: 'Undo', exact: true})).toBeDisabled();

        // Another press on the same node soon after would open the text, so the other one is taken.
        await copy('Roomy');
        await expect(nodes('Roomy')).toHaveCount(2);
        const places = () => nodes('Roomy').evaluateAll(all => all.map(one => one.getAttribute('transform')).sort());
        const shown = await places();
        for (const place of shown) {
            const [x, y] = place!.match(/-?[\d.]+/g)!.map(Number);
            expect(x > 1150 && x < 1550 && y > 400 && y < 800).toBe(true);
        }
        await again();
        await expect(nodes('Roomy')).toHaveCount(2, {timeout: 30_000});
        expect(await places()).toEqual(shown);
        await expect(nodes('Tight')).toHaveCount(1);
    });
});
