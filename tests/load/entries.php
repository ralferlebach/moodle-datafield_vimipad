<?php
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
 * Prepares a database with ViMi Pad entries for datafield_vimipad-entries.k6.js.
 *
 *     php mod/data/field/vimipad/tests/load/entries.php [people] [entries] [concepts] > fixture.json
 *
 * Intended for a disposable site. Never point it at production.
 *
 * @package    datafield_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState

// A tool for the command line only. This stands before everything else, so a copy
// in a site installed from a Git checkout neither runs nor says anything on the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../../config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/enrollib.php');

$peoplecount = max(2, (int) ($argv[1] ?? 10));
$entries = max(1, (int) ($argv[2] ?? 100));
$concepts = max(2, (int) ($argv[3] ?? 60));

$now = time();
$password = 'Vimi!load_1';
\core\session\manager::set_user(get_admin());
$course = create_course((object) ['fullname' => 'Load ' . $now, 'shortname' => 'dfentries' . $now, 'category' => 1]);
$manual = enrol_get_plugin('manual');
$enrol = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
$person = function (string $role) use ($DB, $CFG, $manual, $enrol, $password, $now): stdClass {
    static $count = 0;
    $name = 'dfvp_' . $now . '_' . $count++;
    $user = (object) [
        'username' => $name, 'firstname' => 'Load', 'lastname' => 'Tester ' . $count, 'email' => $name . '@example.invalid',
        'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id, 'auth' => 'manual', 'password' => $password,
    ];
    $user->id = user_create_user($user, true, false);
    $manual->enrol_user($enrol, $user->id, $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST));
    return $user;
};
$activity = function (string $name, array $settings) use ($DB, $course): stdClass {
    return add_moduleinfo((object) ($settings + [
        'modulename' => $name, 'module' => $DB->get_field('modules', 'id', ['name' => $name], MUST_EXIST),
        'course' => $course->id, 'section' => 1, 'visible' => 1, 'name' => 'Load ' . $name, 'intro' => '',
        'introformat' => FORMAT_HTML, 'cmidnumber' => '', 'groupmode' => NOGROUPS, 'groupingid' => 0,
    ]), $course);
};
$map = function (int $concepts, string $label): string {
    $nodes = [];
    $relations = [];
    for ($i = 0; $i < $concepts; $i++) {
        $nodes[] = ['stableid' => 'n' . $i, 'label' => $label . ' ' . $i];
        if ($i > 0) {
            $relations[] = ['stableid' => 'r' . $i, 'sourceid' => 'n' . ($i - 1), 'targetid' => 'n' . $i, 'label' => 'leads to'];
        }
    }
    return json_encode(['profile' => 'conceptmap', 'nodes' => $nodes, 'relations' => $relations]);
};

$data = $activity('data', ['approval' => 1, 'manageapproved' => 1]);
$fieldid = $DB->insert_record('data_fields', (object) [
    'dataid' => $data->instance, 'type' => 'vimipad', 'name' => 'Map', 'description' => '', 'param1' => 'conceptmap',
]);
$owner = $person('student');
$entry = function (string $content, int $approved) use ($DB, $data, $fieldid, $owner, $now): int {
    $id = $DB->insert_record('data_records', (object) [
        'dataid' => $data->instance, 'userid' => $owner->id, 'groupid' => 0, 'timecreated' => $now, 'timemodified' => $now,
        'approved' => $approved,
    ]);
    $DB->insert_record('data_content', (object) ['fieldid' => $fieldid, 'recordid' => $id, 'content' => $content]);
    return $id;
};
for ($i = 0; $i < $entries; $i++) {
    $foreign = $entry($map($concepts, 'Entry ' . $i), 1);
}
$secret = 'secret' . $now;
$entry($map(2, $secret), 0);

$people = [];
for ($i = 0; $i < $peoplecount; $i++) {
    $people[] = ['username' => $person('student')->username];
}
echo json_encode([
    'baseurl' => $CFG->wwwroot, 'password' => $password, 'people' => $people, 'cmid' => (int) $data->coursemodule,
    'dataid' => (int) $data->instance, 'fieldid' => (int) $fieldid, 'foreignentry' => $foreign, 'secret' => $secret,
]) . "\n";
