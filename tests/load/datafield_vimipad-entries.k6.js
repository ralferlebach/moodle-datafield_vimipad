// People at work in a database with a ViMi Pad field (k6): browse, search, add an entry,
// change it. Nobody may change the entry of somebody else or see one not yet approved.
//
//     php mod/data/field/vimipad/tests/load/entries.php > fixture.json
//     k6 run -e FIXTURE=fixture.json -e DURATION=60s datafield_vimipad-entries.k6.js
import http from 'k6/http';
import exec from 'k6/execution';
import {Counter, Trend} from 'k6/metrics';

const fixture = JSON.parse(open(__ENV.FIXTURE || 'fixture.json'));
const base = __ENV.BASE_URL || fixture.baseurl;
const people = Number(__ENV.VUS || fixture.people.length);
const kinds = ['list', 'single', 'search', 'form', 'save', 'change'];
const time = {};
const size = {};
for (const kind of kinds) {
    time[kind] = new Trend(`datafield_vimipad_${kind}`, true);
    size[kind] = new Trend(`datafield_vimipad_${kind}_bytes`);
}
const errors = new Counter('datafield_vimipad_errors');
// Something shown that this person may not see.
const leaks = new Counter('datafield_vimipad_leaks');

const limits = {'datafield_vimipad_errors': ['count==0'], 'datafield_vimipad_leaks': ['count==0']};
for (const kind of kinds) {
    limits[`datafield_vimipad_${kind}`] = [`p(95)<${__ENV.MAXMS || 3000}`];
}
export const options = {
    scenarios: {people: {executor: 'constant-vus', vus: people, duration: __ENV.DURATION || '60s'}},
    // One person stays logged in for the whole run.
    noCookiesReset: true,
    thresholds: limits,
};

// Logs in once per virtual user; k6 keeps the cookies.
function login(name) {
    const form = http.get(`${base}/login/index.php`);
    const token = String(form.body).match(/name="logintoken"\s+value="([^"]+)"/);
    const page = http.post(`${base}/login/index.php`, {
        username: name, password: fixture.password, logintoken: token ? token[1] : '',
    });
    if (String(page.body).includes('name="logintoken"')) {
        errors.add(1);
        exec.test.abort(`Login failed: ${name}`);
    }
}

// Opens a page, keeps its time and size, and counts everything that is not a page.
function openPage(kind, url, body = null) {
    const page = body ? http.post(url, body) : http.get(url);
    time[kind].add(page.timings.duration);
    size[kind].add(String(page.body).length);
    if (page.status !== 200 || /class="[^"]*(errorbox|alert-danger)/.test(String(page.body))) {
        errors.add(1);
        console.error(`${kind}: HTTP ${page.status} ${url} ${String(page.body).replace(/\s+/g, ' ').match(/errorbox.{0,200}/) || ''}`);
    }
    return String(page.body);
}

const map = (label) => JSON.stringify({
    profile: 'conceptmap', nodes: [{stableid: 'n1', label}, {stableid: 'n2', label: 'end'}],
    relations: [{stableid: 'r1', sourceid: 'n1', targetid: 'n2', label: 'to'}],
});

let person = null;

export default function () {
    if (!person) {
        person = fixture.people[(exec.vu.idInTest - 1) % fixture.people.length];
        login(person.username);
    }
    const data = `${base}/mod/data`;
    const list = openPage('list', `${data}/view.php?id=${fixture.cmid}&perpage=20&mode=list`);
    if (list.includes(fixture.secret)) {
        leaks.add(1);
        console.error('list: an entry not yet approved');
    }
    openPage('single', `${data}/view.php?id=${fixture.cmid}&mode=single`);

    // Add an entry, find it by a word in its map, change it.
    const word = `w${exec.vu.idInTest}x${exec.vu.iterationInScenario}x`;
    const form = openPage('form', `${data}/edit.php?d=${fixture.dataid}`);
    const sesskey = (form.match(/name="sesskey"[^>]*value="([^"]+)"/) || form.match(/"sesskey":"([^"]+)"/) || [])[1];
    const post = (rid, label, key) => ({
        d: fixture.dataid, rid, sesskey: key, [`field_${fixture.fieldid}`]: map(label), saveandview: 'Save',
    });
    const saved = openPage('save', `${data}/edit.php`, post(0, word, sesskey));
    const rid = (saved.match(/rid=(\d+)/) || [])[1];
    if (!saved.includes(word) || !rid) {
        errors.add(1);
        console.error(`save: ${word} is not there`);
        return;
    }
    const found = openPage('search', `${data}/view.php?id=${fixture.cmid}&mode=list&filter=1&advanced=1&f_${fixture.fieldid}=${word}&perpage=20`);
    if ((found.match(/datafield_vimipad_browse"/g) || []).length < 1 || !found.includes(word)) {
        errors.add(1);
        console.error(`search: ${word} not found`);
    }
    const changed = openPage('change', `${data}/edit.php`, post(rid, `${word}changed`, sesskey));
    if (!changed.includes(`${word}changed`)) {
        errors.add(1);
        console.error(`change: ${word} is still the old one`);
    }
    http.post(`${data}/edit.php`, post(fixture.foreignentry, 'taken over', sesskey));
    if (String(http.get(`${data}/view.php?d=${fixture.dataid}&rid=${fixture.foreignentry}`).body).includes('taken over')) {
        leaks.add(1);
        console.error('change: the entry of somebody else');
    }
    http.get(`${data}/view.php?id=${fixture.cmid}&mode=list&filter=0&resetadv=1`);
}

// What is kept of a run, for people and for comparing.
export function handleSummary(data) {
    const value = (name, key) => (data.metrics[name] ? Math.round(data.metrics[name].values[key] || 0) : 0);
    const summary = {people, errors: value('datafield_vimipad_errors', 'count'), leaks: value('datafield_vimipad_leaks', 'count'),
        requests: value('http_reqs', 'count'), pages: {}};
    for (const kind of kinds) {
        summary.pages[kind] = {p95ms: value(`datafield_vimipad_${kind}`, 'p(95)'),
            bytes: value(`datafield_vimipad_${kind}_bytes`, 'avg')};
    }
    return {[__ENV.SUMMARY || 'summary.json']: `${JSON.stringify(summary, null, 2)}\n`, stdout: `${JSON.stringify(summary, null, 2)}\n`};
}

