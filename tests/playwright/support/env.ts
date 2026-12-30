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

/** Environment for the datafield_vimipad Playwright user stories. */

export interface TestUser { username: string; password: string; fullname: string; }

export interface DatafieldEnv {
    baseURL: string;
    /** The database activity view path, e.g. /mod/data/view.php?id=42. */
    dataPath: string;
    /** The database activity course module id. */
    dataCmid: string;
    /** The database instance id, for the fields page. */
    dataId: string;
    teacher: TestUser;
    student: TestUser;
    /** Another student of the course, for the question what others can do. */
    other: TestUser;
    /** The ViMi Pad field and the entry the seed created with it. */
    fieldId: string;
    /** A database in which every entry needs a map, with the ids of its two fields. */
    required: {id: string; map: string; title: string};
    recordId: string;
    /** The folder of the reference maps, and the database that holds them. */
    referenceDir: string;
    reference: {id: string; fields: string[]; entries: string[]};
}

/**
 * Read the environment, throwing a clear error if the seed step has not run.
 *
 * @returns The resolved environment.
 */
export function readEnv(): DatafieldEnv {
    const need = (name: string): string => {
        const value = process.env[name];
        if (!value) {
            throw new Error(`Missing ${name}. Run tests/playwright/seed.php first (see README.md).`);
        }
        return value;
    };
    return {
        baseURL: process.env.VIMIDATAFIELD_BASE_URL ?? 'http://localhost:8000',
        dataPath: need('VIMIDATAFIELD_DATA_PATH'),
        dataCmid: need('VIMIDATAFIELD_DATA_CMID'),
        dataId: need('VIMIDATAFIELD_DATA_ID'),
        teacher: {
            username: need('VIMIDATAFIELD_TEACHER'),
            password: need('VIMIDATAFIELD_TEACHER_PASS'),
            fullname: process.env.VIMIDATAFIELD_TEACHER_NAME ?? 'Tay Teacher',
        },
        other: {username: need('VIMIDATAFIELD_OTHER'), password: need('VIMIDATAFIELD_OTHER_PASS'), fullname: 'Ola Other'},
        referenceDir: need('VIMIPAD_REFERENCE_DIR'),
        reference: {
            id: need('VIMIDATAFIELD_REFERENCE_ID'), fields: need('VIMIDATAFIELD_REFERENCE_FIELDS').split(','),
            entries: need('VIMIDATAFIELD_REFERENCE_ENTRIES').split(','),
        },
        fieldId: need('VIMIDATAFIELD_FIELD_ID'),
        required: {
            id: need('VIMIDATAFIELD_REQUIRED_ID'),
            map: need('VIMIDATAFIELD_REQUIRED_MAP'),
            title: need('VIMIDATAFIELD_REQUIRED_TITLE'),
        },
        recordId: need('VIMIDATAFIELD_RECORD_ID'),
        student: {
            username: need('VIMIDATAFIELD_STUDENT'),
            password: need('VIMIDATAFIELD_STUDENT_PASS'),
            fullname: process.env.VIMIDATAFIELD_STUDENT_NAME ?? 'Sam Student',
        },
    };
}

/**
 * Log a user in through the standard Moodle login form.
 *
 * @param page The Playwright page.
 * @param baseURL The site base URL.
 * @param user The user to log in as.
 */
export async function login(page: import('@playwright/test').Page, baseURL: string, user: TestUser): Promise<void> {
    for (let attempt = 1; attempt <= 3; attempt++) {
        await page.goto(`${baseURL}/login/index.php`);
        // The login page's own script empties the password field when it starts, so
        // typing before it has run submits a blank password.
        await scriptsReady(page);
        await page.locator('#username').fill(user.username);
        await page.locator('#password').fill(user.password);
        // Sometimes that script starts later still, and Moodle answers a blank password
        // with its error message. So look for either outcome, and try again at once.
        await page.locator('#loginbtn').click();
        await page.locator('#loginerrormessage, body:not(.pagelayout-login)').first()
            .waitFor({state: 'attached', timeout: 30_000});
        if (await page.locator('#loginerrormessage').count() === 0) {
            return;
        }
    }
    throw new Error(`Moodle refused to log in ${user.username}.`);
}

/**
 * Wait until Moodle's scripts have started, so that buttons they bind react.
 *
 * @param page The Playwright page.
 */
export async function scriptsReady(page: import('@playwright/test').Page): Promise<void> {
    await page.waitForFunction(() => {
        const pending = (window as unknown as {M?: {util?: {pending_js?: unknown[]}}}).M?.util?.pending_js;
        return document.readyState === 'complete' && Array.isArray(pending) && pending.length === 0;
    }, undefined, {timeout: 30_000});
}

/** A reference map of ViMi Pad, and how to compare a drawing with it. See its tests/fixtures/representation/browser.js. */
export interface ReferenceMap {id: string; profile: string; stored: {nodes: object[]}}
export interface Reference {
    maps: ReferenceMap[];
    deviationsOf: (svg: import('@playwright/test').Locator, map: ReferenceMap, suite: string, path: string) => Promise<string[]>;
}
