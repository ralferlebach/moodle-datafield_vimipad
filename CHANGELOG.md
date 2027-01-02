# Changelog

All notable changes to datafield_vimipad are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/) and the project adheres to
semantic-ish plain patch numbering.



## 1.2.0, build 2027010200

Needs mod_vimipad 2027010200. A candidate for 1.2.0, still MATURITY_ALPHA. The plugin itself works as in build 2027010100.

### Development
- A release now needs one start: the workflow "Release orchestrator" takes a tag, uses or starts the required checks on its commit, and publishes
  only if all of them are green. Files that are already published are never replaced. CONTRIBUTING.md describes it.
- Releases come with a bill of materials in the format CycloneDX 1.6.
- The test tools use glob 15, as versions before 15.0.14 have two known weaknesses. They are not part of the package.

### Documentation
- The README is shorter. It no longer repeats which combinations the pipeline tests, and no longer explains how to verify signed packages that are
  not there yet. It says where releases are published. The text of a signed release will have the command to verify it.

## 1.2.0-dev, build 2027010100

Needs mod_vimipad 2027010100. A state for development, not for real use.

### Changed
- In an entry, the copy of a concept stays in the containers of its original. If they are full, there is no copy but a message. This comes with
  mod_vimipad, and a browser story tests it here as well. (ralferlebach/moodle-mod_vimipad#60)

## 1.2.0-dev, build 2026123100

Needs mod_vimipad 2026123100. A state for development, not for real use.

### Changed
- In an entry, new and copied concepts get a free place. (ralferlebach/moodle-mod_vimipad#60)

## 1.2.0-dev, build 2026123002

Needs mod_vimipad 2026123002. A state for development, not for real use.

### Changed
- The form of an entry has the canvas without an end and tidying up for the whole map or a part of it, gently or anew. The list and the
  single view have buttons to show the whole map and for the regular size of 100 %, and none for changes. (#18)
- A map is drawn by its own diagram form, also if the field has another one by now. (#18)

### Build and tests
- Browser stories show the 20 reference maps of mod_vimipad in the list, on their own and in the form, with two fields in every entry. (#18)

## 1.2.0-dev, build 2026123000

No changes to the plugin itself. The number of the build is the one of the whole family.

## 1.2.0-dev, build 2026122907

No changes to the plugin itself. A state for development, not for real use.

### Build and tests
- A test for the list as it is shown: after a change of the group and while an entry waits for approval it has the maps
  that somebody may see at this moment. (#17)

### Documentation
- tests/load/README.md also has the figures for 100 of the largest maps, for the time on the server and for a search. (#17)

## 1.2.0-dev, build 2026122906

No changes to the plugin itself. A state for development, not for real use.

### Documentation
- tests/load/README.md has figures for the list of entries. Nothing had to be changed: the first map can be used
  after about a second, with 50 of the largest maps as well. (#17)

## 1.2.0-dev, build 2026122905

No changes to the plugin itself. A state for development, not for real use.

### Documentation
- GOVERNANCE.md says who decides, who has which role and who has access. CODE_OF_CONDUCT.md says how
  people treat each other here. (mod_vimipad #32)
- Commits have to be signed off, see CONTRIBUTING.md. It also says how dependencies are chosen. (mod_vimipad #32)
- docs/architecture.md describes the parts and interfaces, docs/security.md what is protected and how.
- The README has a quick start and says how to verify a download.

### Build and tests
- A release is signed: a statement by Sigstore says from which commit and by which workflow the ZIP was
  built. (mod_vimipad #32)

## 1.1.1, build 2026122904

A maintenance release after an external review. Works with mod_vimipad from build 2026122800.

### Fixed
- The settings of a field have the option "Required field". Until now a field could not be
  made required, and one that was, from a preset or a backup, lost this when its settings were
  saved. (#15)
- A required field is not filled in by spaces, nor by a map from which everything has been
  deleted again.
- The search finds the texts that people have written into their maps, with all characters. It
  no longer finds the names that the stored format uses itself.
- The import of a file with entries names those that got no map although the field is required. It
  adds them all the same, as it does for the fields of Moodle.
- A search term with special characters is shown as it was typed.

### Changed
- The settings use a template, as the fields of Moodle do. `mod.html` is gone.

### Build and tests
- The form for entries is tested with a required map, in PHPUnit and as a browser story.
- Updates of the test tools and the GitHub actions.

## 1.1.0, build 2026122800

The first stable release after 1.0.0. The entries below, from "1.1.0-dev", say in detail what
has changed since then. Needs mod_vimipad 2026122800.

### Added
- A switch between canvas and list, in the form and in entries. The list shows the map in
  words, and everything can be done there with the keyboard. Until now a map could not be read
  without seeing it.

### Documentation
- SECURITY.md promises a first response to a report within seven calendar days. (#4)

### Build and tests
- Checked once with the screen reader Orca. The same way is a browser story.
- The browser stories read a stored map in the list as well, where nothing can be changed.

## 1.1.0-dev, build 2026122502

### Build and tests
- A pull request from development to main is tested with mod_vimipad as it is on
  development. After the merge main is checked against main.

## 1.1.0-dev, build 2026122501

### Build and tests
- No known vulnerability of any level in the packages for testing. parse5 is at 8.1.1, so
  that no exception is left. Findings of a lower level are named in the log. (#4)

## 1.1.0-dev, build 2026122402

### Changed
- A map that the field does not accept comes back with a message in the form, and nothing
  of the entry is changed. Until now the other fields of the entry were stored.
- Entries imported from a file are checked as well. A value that is no map is left out, and
  a message names the entry.

### Build and tests
- New tests for the way of a map through the database activity: who can see, find, change
  and delete it, across groups, databases and courses, by import and by restore.
- A coverage figure that has a floor and is missing, or that has nothing to count, now fails
  the check, and so does code without a floor. Exceptions need a written reason.
- After each measurement the pipeline checks that every test file has run.

## 1.1.0-dev, build 2026122401

### Fixed
- Moving one element of a map dropped the stored places and sizes of all others. Needs
  mod_vimipad 2026122401.

### Build and tests
- Every coverage figure is at least 90 %, and the pipelines fail below that. This holds
  for lines and branches, code that decides about access, AMD modules and changed lines.
- The measurement no longer crashes with Xdebug 3.5: only files of the plugin are
  measured, not what the tests put in place of the database.
- The browser stories run when somebody starts them, no longer at every push. They must
  have run on the commit before a release.
- The browser stories log in again at once if Moodle has emptied the password field.

## 1.1.0-dev, build 2026122400

### Build and tests
- The pipelines wait up to ten minutes for a branch of mod_vimipad that is behind,
  and then say which build is missing. Every job of a run uses the same commit.
- Coverage has separate figures for the code that decides about access and stored
  data.

## 1.1.0-dev, build 2026122301

### Build and tests
- Coverage counts lines and branches, separately for PHP and JavaScript, and shows
  the changed lines on their own. A missing report, one from another commit, or one
  that leaves out a file of the plugin stops the pipeline. The floors in
  .github/coverage.json warn until the maintainer confirms them.
- PHPCompatibility for PHP 8.2 to 8.4, and Semgrep with own rules for the ways data
  enters and leaves a Moodle plugin. Both are tried on examples first.
- The browser stories run on development as well, on Moodle 4.5 and 5.3.
- A release also needs the security workflow and the browser stories of both
  Moodle versions. A skipped PHP unit test fails the run.
- The two Behat scenarios of the list view run on Moodle 5.3 again. They had been
  left out there since a fault in an early state of 5.3.
- Load test for browsing, searching, adding and changing entries:
  tests/load/entries.php.

## 1.1.0-dev, build 2026122300

### Build and tests
- PHP 8.1 is no longer tested. The supported Moodle range is unchanged.
- The pipelines pin their actions, moodle-plugin-ci and PHPStan, keep coverage
  reports for PHP and JavaScript, and have a separate security workflow (npm
  audit, workflow checks, CodeQL, Scorecard) and Dependabot.
- mod_vimipad is resolved once per run, to one commit, for every job. The release
  check refuses runs with different commits, or a commit without a tag.
- A tagged release needs every check in .github/release-requirements.json,
  successful and on the commit that is packed. Missing, skipped or neutral checks
  stop it, and the published ZIP must be the one that was installed for the test.
- Developer scripts answer the web with 404 and an empty page, and are tested for
  it. Development files stay out of the release ZIP.
- PHPStan (level 5, with a baseline of reviewed findings) runs against a real
  Moodle code base.
- Accessibility stories: WCAG 2.2 A and AA rules with axe, use by keyboard alone,
  and use at 200 % zoom.
- Browser stories for the locked profile, the list view, and reopening, searching
  and editing an entry; JavaScript unit tests for the field.
- SECURITY.md and CONTRIBUTING.md; the README names the tested combinations, and
  its badge shows the release pipeline of main.

## 1.1.0-dev, builds up to 2026100601

- Development line after 1.0.0: MATURITY_ALPHA, release 1.1.0-dev. Version
  numbers now advance with every delivered build.

### Added
- Browser stories for editing a map in an entry: two concepts added through
  the form both appear, are in the submitted value and come back after saving
  (S3); a concept can be dragged (S4); Arrange keeps every concept on screen
  (S5). The earlier stories only checked that the editor appears.

### Fixed
- The field's icon in mod_data's "Create a field" menu. Moodle 5.0 and later
  take it from the field's own pix/icon, which this plugin ships. Moodle 4.5
  asks for an image in mod_data's own pix folder instead; a plugin may not
  supply one there, and mapping it through get_fontawesome_icon_map() is
  refused by core because a plugin may only map its own icons. The README
  describes the 4.5 site customisation that adds it, and a test renders the
  real menu and checks the right route on each version.

### Added
- Plugin logo added as pix/datafield_vimipad-icon-color-200.png and .svg. The
  monochrome icon now matches mod_vimipad's: pix/monologo.svg, and pix/icon.svg
  with the same drawing, because mod_data shows a field type's "icon" - the
  monologo fallback applies to activity modules only.
- On Moodle 5.3 every JavaScript page of mod_data's list view times out under
  Behat, with the modules 5.3 loads through its ESM bridge left pending. A
  control run with a database without this field failed identically, so the
  cause is in Moodle 5.3, not here. The two list-view JavaScript scenarios are
  tagged @data_listview_js and excluded on 5.3 only; the server-side regression
  they guard is still covered there by the non-JavaScript list-view scenarios.

## 1.0.0 (2026-10-05)

### Changed
- First stable release: MATURITY_STABLE, release 1.0.0, build 2026100500. The
  whole ViMi Pad family moves to stable together and carries the same build.
- Declared and tested Moodle support extended to 5.3 ($plugin->supported =
  [405, 503]). Moodle 5.3 is now part of every PHPUnit, Behat and release matrix,
  excluded on PHP 8.1 and 8.2 because its composer.json requires PHP >= 8.3.
- README rewritten along the plugin template, with the family overview, the
  capabilities and scheduled tasks each plugin actually ships, and a badge
  linking to the project site.

## 1.0.0-RC1 - 2026-09-11

First release candidate. Maturity raised to MATURITY_RC.




### Added
- PHPUnit privacy tests (tests/privacy_provider_test.php). The plugin declared a
  privacy provider but had no test for it, so a broken reason string or a
  mismatched provider signature would only have surfaced when an administrator
  actually ran a data subject request.
### Fixed
- The database activity's browse page died with "Call to undefined method
  data_field_vimipad::display_search_field()" whenever a ViMi Pad field was
  present. data_field_base provides no default for the search API, but mod_data
  calls it on every field when building the search form. display_search_field(),
  parse_search_field() and generate_sql() are now implemented; search matches the
  map's node and relation labels.

### Added
- PHPUnit tests (tests/search_contract_test.php) and Behat scenarios
  (tests/behat/browse.feature) that exercise the browse and search paths through
  mod_data itself. The earlier tests only called the plugin directly, which is
  why this regression went unnoticed.
- Playwright user-story suite (Teacher, Student) with a seed, a workflow and a
  video recorded on every run. See tests/playwright.
- Moodle 5.1 in development and release CI.
- The release workflow can pin the mod_vimipad dependency to an immutable tag or
  SHA and records the qualified SHA in the job summary; development runs still
  float on development.

## 0.2.7 - 2026-08-13

### Fixed
- The entry scenario used a link and a page type that mod_data does not provide:
  "Add entry" is not a link, and "fields" is not a recognised page type. It now
  uses mod_data's own "Add entry" page, which is the route to the editor anyway.

## 0.2.6 - 2026-08-12

### Changed
- The diagram profile can no longer be changed once entries hold maps. Every
  stored map carries its own profile, and values are validated against the
  field's profile on save: after a silent change a learner reopening an untouched
  entry could no longer save it, refused because of a profile they never chose.
  Migrating the stored maps instead would mean rewriting other people's work
  server-side. On an empty field the profile stays freely changeable, and other
  settings such as the name remain editable either way.

## 0.2.5 - 2026-08-12

### Fixed
- Added the missing CamelCaseNamespace exclusion to phpmd.xml. The plugin now
  reports zero findings.

### Changed
- The AMD target can refresh the browserslist database with
  BROWSERSLIST_UPDATE=1 (off by default).

## 0.2.4 - 2026-08-12

### Fixed
- Removed a leftover docblock above validated_value() and the unused stubhint
  string from the preview version.
- Changelog entries are now in descending version order.

## 0.2.3 - 2026-08-12

### Changed
- Added phpmd.xml, a curated PHPMD ruleset; the plugin reports zero findings
  against it.

### Fixed
- update_content() assigned inside an if condition, which hides the assignment
  from readers; the lookup is now a separate statement.

## 0.2.2 - 2026-08-12

### Fixed
- The load seed pointed one directory too high when including config.php, so it
  could never bootstrap Moodle from mod/data/field/vimipad/tests/load.
- The load targets in the makefile carried doubled line-continuation backslashes,
  which made the shell fail with "unexpected end of file".
- `make load-seed` now fails when the seed script fails, instead of reporting
  success and writing an empty .load-env.

## 0.2.1 - 2026-08-12

### Added
- Load-test harness (tests/load): seed, JMeter plan and k6 script, plus a README.
  This plugin exposes no web service, so the runs are session-based: they log in
  (handling Moodle one-time logintoken) and request the pages a learner actually
  meets. Not distributed (export-ignore), downloads and results gitignored.

## 0.2.0 - 2026-08-12

First beta. Maturity raised from ALPHA to BETA.

### Tests
- Boundary coverage for stored values: valid map, empty value allowed, oversized
  refused, malformed refused, profile mismatch refused, and nothing written when
  a value is refused.
- A behat scenario covering the entry form showing the embedded editor.

## 0.1.8 - 2026-08-12

### Fixed
- Field values are validated against the public ViMi Pad map policy, with the
  configured field profile as the expected profile. A forged record POST could
  previously write an arbitrarily large or structurally invalid document, or one
  from a different diagram profile, straight into data_content.
- Corrected the docblock that still described a plain-text input with the editor
  arriving later.

## 0.1.7 - 2026-08-10

### Changed
- Browse view mounts the read-only editor lazily (IntersectionObserver): each
  entry's editor is created only when it scrolls near the viewport, keeping
  entry lists with many ViMi Pad fields light. The editable add/edit form still
  mounts immediately. Falls back to an immediate mount where IntersectionObserver
  is unavailable.

## 0.1.6 - 2026-08-10

### Fixed
- Behat: tagged tests/behat/field.feature with the plugin-type tag @datafield so
  moodle-plugin-ci validate passes (it requires @datafield in addition to
  @datafield_vimipad).

## 0.1.5 - 2026-08-10

### Added
- Browsing a database entry now renders the stored map as a read-only embedded
  editor (mod_vimipad mountValue, readonly) instead of a text summary; the plain
  summary remains as a no-JS <noscript> fallback. Covered by a new PHPUnit test.

## 0.1.4 - 2026-08-10

### Added
- Behat scenario (tests/behat/field.feature): a ViMi Pad field created via the
  generator is listed in the database field management. Fills the previously
  empty behat CI job.

## 0.1.3 - 2026-08-10

### Fixed
- The embedded editor now receives the profile form config (via the new
  mod_vimipad 0.9.4 embed), so nodes and relations can be created and the arrange
  action no longer pushes new nodes off the canvas.
- The learner journal is hidden in the embedded editor; every edit is
  auto-captured as the field value (no separate snapshot step).
- Dependency raised to mod_vimipad 2026080804 (0.9.4).

## 0.1.1 - 2026-08-10

### Fixed
- Added the missing `fieldtypelabel` language string; the field edit page no
  longer shows the raw `[[fieldtypelabel]]` placeholder.
- The field now ships and renders its own type icon (via an `image()` override),
  so the ViMi Pad glyph appears next to the field name in the field list and on
  the field edit page.

### Changed
- Field-type icon redrawn as a neutral monochrome glyph.

## 0.1.0 — 2026-08-10

First stub of the ViMi Pad database field.

### Added

- Field-type skeleton `data_field_vimipad` (extends `data_field_base`): value
  entry, storage into core `{data_content}`, browse display, text export and
  simple search.
- Field-definition form (`mod.html`) offering the full ViMi Pad diagram-profile
  list, sourced from the `mod_vimipad` public profile API
  (`\mod_vimipad\profile\profiles`).
- Privacy provider implementing `null_provider` and mod_data's
  `datafield_provider` (the map lives in core-owned tables).
- English and German language packs at key parity.
- PHPUnit tests for the cross-plugin profile-API contract, profile clamping, the
  map summary, and an `update_content` round-trip against a real Database
  activity.
- Declared dependency on `mod_vimipad` (>= 0.9.0 / 2026080800).

### Known limitations

- The value area is a plain-text field carrying the serialised map. The
  interactive editor embed (a ViMi Pad transport bound to the field value) is
  the next step.
