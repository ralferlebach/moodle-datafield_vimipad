# datafield_vimipad — load tests (JMeter / k6)

The field exposes no web service, so the load runs are session-based: they log in
and request the database activity's **list view** and a single view.

The list view is the interesting one. `mod_data` renders every visible entry with
the field's `display_browse_field()`, and each one writes its map into the page.
`PERPAGE` therefore drives the page weight directly, and raising it is the fastest
way to see how the list view scales.

## Quick start

```
make load-seed        # 100 entries x 150 nodes, 25 students
make jmeter           # or: make load-k6
```

`make load-seed` writes `BASE_URL`, `CMID`, `DATAID`, `USERNAMES` and `PASSWORD`
to `tests/load/.load-env`, read automatically by both runners. Each virtual user
logs in with its own account (Moodle's one-time `logintoken` is extracted from the
login page first).

## Sizing the fixture

```
make load-seed SEEDARGS="500 300 50"   # entries, nodes per map, students
make load-k6 PERPAGE=50
```

Compare `PERPAGE=10` against `PERPAGE=50`: `datafield_vimipad_page_bytes` should
grow roughly linearly with the number of maps on the page. That is expected — it
is what the review flagged as the field's structural cost, and it is the number to
watch if the list view ever moves to summaries with lazy detail.

## What is measured

| Metric | Meaning |
| --- | --- |
| `datafield_vimipad_page_bytes` | HTML shipped per page, tagged by page |
| `datafield_vimipad_login_errors` | zero tolerance: a failed login is a defect |
| `datafield_vimipad_http_errors` | zero tolerance: a non-200 is a defect |

## Figures for the list of entries (2026-12-29, #17)

Moodle 4.5.17, PHP 8.3, PostgreSQL 16, Chromium, everything on one computer, so without the time a network takes.
A fixture of 100 entries for each size of map, made with `seed_large.php`. "Usable" is when the first map is drawn.

| Concepts per map | Shown | Page | Reads | Server | Memory on the server | Usable after |
|---|---|---|---|---|---|---|
| 10 | list of 10 / 50 / 100 | 0.2 / 0.5 / 0.9 MB | 87 / 167 / 267 | 0.15 / 0.26 / 0.39 s | 7 / 7 / 8 MB | 0.4 / 0.4 / 1.1 s |
| 100 | list of 10 / 50 / 100 | 0.4 / 1.5 / 2.9 MB | 87 / 167 / 267 | 0.20 / 0.28 / 0.38 s | 7 / 8 / 11 MB | 0.4 / 0.5 / 1.0 s |
| 1000 (the limit) | list of 10 / 50 / 100 | 2.5 / 11.9 / 23.7 MB | 87 / 167 / 267 | 0.23 / 0.41 / 0.70 s | 10 / 28 / 51 MB | 0.6 / 1.1 / 1.5 s |
| 10 / 100 / 1000 | search, 10 found | 0.2 / 0.4 / 2.5 MB | 87 | 0.14 / 0.17 / 0.31 s | 7 / 7 / 10 MB | 0.3 / 0.3 / 0.6 s |
| 10 / 100 / 1000 | single view | 0.2 / 0.2 / 0.4 MB | 59 | 0.12 / 0.12 / 0.12 s | 6 / 6 / 8 MB | 0.3 / 0.3 / 0.5 s |

Only maps near the visible part of the page are drawn, 3 of 50 here, and the others when somebody scrolls to them
(0.1 to 0.5 s). The page grows with the maps, the work hardly does. Over a network the size counts as well: without
compression, 10 MB take about 1.6 seconds at 50 Mbit/s. That matters only for many maps of the largest kind, and Moodle
shows 10 entries unless somebody asks for more. So the maps stay in the page: fetching each one separately would cost
a request and a check of rights for every entry.

## Not part of CI

These runs need a live, seeded site and create courses, users and database
entries. `/tests/load` is `export-ignore` in `.gitattributes` and never ships in a
release package; the downloaded JMeter distribution, the k6 binary and `.jtl`
results are gitignored.

## People at work

```bash
php mod/data/field/vimipad/tests/load/entries.php 10 100 60 > /tmp/fixture.json   # people, entries, concepts
k6 run -e FIXTURE=/tmp/fixture.json -e DURATION=60s \
    mod/data/field/vimipad/tests/load/datafield_vimipad-entries.k6.js
```

Everybody browses, adds an entry, finds it by a word in its map, and changes it. Everybody also tries to
change the entry of somebody else, and looks for one that has not been approved (`leaks`). Errors and
leaks have no tolerance; 95 % of the requests of each kind have to stay below `MAXMS` (3000). What an
entry may cost in queries and page size is fixed in `tests/field_test.php`.
