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

namespace datafield_vimipad;

/**
 * Who gets at the maps in the entries of a database, through what the activity offers.
 *
 * The field has no pages and no services of its own. Everything goes through mod_data,
 * so that is what these tests call.
 *
 * @package    datafield_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \data_field_vimipad
 */
final class entry_access_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The database activity. */
    private \stdClass $data;

    /** @var \data_field_base[] Its fields: a map and a text. */
    private array $fields = [];

    /** @var \stdClass[] People by name. */
    private array $people = [];

    /** @var int[] Their entries. */
    private array $entries = [];

    /**
     * A map with one concept.
     *
     * @param string $label Its label.
     * @param string $profile The profile.
     * @return string
     */
    private static function map(string $label, string $profile = 'conceptmap'): string {
        return json_encode(['profile' => $profile, 'nodes' => [['stableid' => 'n1', 'label' => $label]], 'relations' => []]);
    }

    /**
     * A database with separate groups: Ann and Ben in one, Cem in the other. Each has an entry.
     *
     * @param array $settings Settings of the database.
     */
    private function prepare(array $settings = []): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/data/classes/external.php');
        require_once($CFG->dirroot . '/mod/data/locallib.php');
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course();
        $this->data = $gen->create_module('data', $settings + [
            'course' => $this->course->id, 'groupmode' => SEPARATEGROUPS, 'approval' => 0,
        ]);
        $datagen = $gen->get_plugin_generator('mod_data');
        foreach (['map' => 'vimipad', 'text' => 'text'] as $name => $type) {
            $this->fields[$name] = $datagen->create_field(
                (object) ['type' => $type, 'name' => $name, 'dataid' => $this->data->id, 'param1' => 'conceptmap'],
                $this->data
            );
        }
        $groups = [$gen->create_group(['courseid' => $this->course->id]), $gen->create_group(['courseid' => $this->course->id])];
        foreach (['Ann' => 0, 'Ben' => 0, 'Cem' => 1] as $name => $group) {
            $this->people[$name] = $gen->create_and_enrol($this->course, 'student');
            groups_add_member($groups[$group]->id, $this->people[$name]->id);
            $this->setUser($this->people[$name]);
            $this->entries[$name] = $this->add(self::map("Map of $name"), "Text of $name")['newentryid'];
        }
        $this->people['Teacher'] = $gen->create_and_enrol($this->course, 'editingteacher');
        $this->people['Stranger'] = $gen->create_user();
        $gen->create_and_enrol($gen->create_course(), 'editingteacher');
        $this->people['Guest'] = guest_user();
        $this->people['Other teacher'] = $gen->create_and_enrol($gen->create_course(), 'editingteacher');
    }

    /**
     * What the app sends for an entry.
     *
     * @param string $map The map.
     * @param string $text The text.
     * @return array[]
     */
    private function fields(string $map, string $text): array {
        return [
            ['fieldid' => $this->fields['map']->field->id, 'subfield' => '', 'value' => json_encode($map)],
            ['fieldid' => $this->fields['text']->field->id, 'subfield' => '', 'value' => json_encode($text)],
        ];
    }

    /**
     * Add an entry as the current user.
     *
     * @param string $map The map.
     * @param string $text The text.
     * @return array The answer.
     */
    private function add(string $map, string $text): array {
        return \mod_data_external::add_entry($this->data->id, 0, $this->fields($map, $text));
    }

    /**
     * Everything stored about entries.
     *
     * @return array
     */
    private function stored(): array {
        global $DB;
        return [$DB->get_records('data_records'), $DB->get_records('data_content'), $DB->get_records('data_fields')];
    }

    /**
     * Whether a call gets an answer.
     *
     * @param callable $call The call.
     * @return bool
     */
    private function works(callable $call): bool {
        try {
            $call();
            return true;
        } catch (\moodle_exception $e) {
            return false;
        }
    }

    /**
     * A map can be seen, found and changed by those who may do that with the entry, and by
     * nobody else: not across groups, not by guests, not from another course.
     */
    public function test_entries_keep_their_maps_to_themselves(): void {
        $this->prepare();
        $rights = [
            'Ann' => [['Ann', 'Ben'], ['Ann']], 'Cem' => [['Cem'], ['Cem']],
            'Teacher' => [['Ann', 'Ben', 'Cem'], ['Ann', 'Ben', 'Cem']],
            'Stranger' => [[], []], 'Guest' => [[], []], 'Other teacher' => [[], []],
        ];
        foreach ($rights as $who => [$sees, $changes]) {
            $this->setUser($this->people[$who]);
            foreach ($this->entries as $owner => $id) {
                $name = "$who: entry of $owner";
                $answer = '';
                $found = $this->works(function () use ($id, &$answer): void {
                    $answer = json_encode(\mod_data_external::get_entry($id, true));
                });
                $this->assertSame(in_array($owner, $sees), $found, $name);
                $this->assertSame($found, str_contains($answer, "Map of $owner"), $name);

                $before = $this->stored();
                $update = fn() => \mod_data_external::update_entry($id, $this->fields(self::map("Map of $owner by $who"), 'New'));
                $this->assertSame(in_array($owner, $changes), $this->works($update), $name);
                if (!in_array($owner, $changes)) {
                    $this->assertEquals($before, $this->stored(), $name);
                    $this->assertFalse($this->works(fn() => \mod_data_external::delete_entry($id)), $name);
                    $this->assertEquals($before, $this->stored(), $name);
                }
            }
            $listed = ['', '', ''];
            $this->works(function () use (&$listed): void {
                $listed = array_map(json_encode(...), [
                    \mod_data_external::get_entries($this->data->id, 0, true),
                    \mod_data_external::search_entries($this->data->id, 0, true, 'Map of'),
                    \mod_data_external::search_entries($this->data->id, 0, true, '', [
                        ['name' => 'f_' . $this->fields['map']->field->id, 'value' => json_encode('Map of')],
                    ]),
                ]);
            });
            foreach (array_keys($this->entries) as $owner) {
                $expected = array_fill(0, 3, in_array($owner, $sees));
                $this->assertSame($expected, array_map(
                    static fn(string $answer): bool => str_contains($answer, "Map of $owner"),
                    $listed
                ), "$who lists $owner");
            }
        }
    }

    /**
     * The list, as it is shown, has the maps of the entries that somebody may see at this moment: others after
     * a change of the group, and none that waits for approval.
     */
    public function test_list_after_a_change(): void {
        $this->prepare(['approval' => 1]);
        $lists = function (string $who): array {
            global $DB;
            $this->setUser($this->people[$who]);
            $answer = \mod_data_external::get_entries($this->data->id, 0, true);
            // The maps are in the page as values of the editor, once for each entry.
            preg_match_all('/<input[^>]* id="field_\d+_r(\d+)_value"[^>]* value="([^"]*)"/', $answer['listviewcontents'], $found);
            $maps = array_combine($found[1], array_map(static fn($map) => html_entity_decode($map, ENT_QUOTES), $found[2]));
            $names = array_flip($this->entries);
            foreach ($maps as $id => $map) {
                $this->assertSame($DB->get_field('data_content', 'content', [
                    'recordid' => $id, 'fieldid' => $this->fields['map']->field->id,
                ]), $map);
            }
            $this->assertSame(count($maps), substr_count($answer['listviewcontents'], 'Map of '));
            $owners = array_map(static fn($id) => $names[$id], array_keys($maps));
            sort($owners);
            return $owners;
        };
        // Nothing is approved yet, so everybody has their own only.
        $this->assertSame([['Ann'], ['Ben'], ['Cem']], [$lists('Ann'), $lists('Ben'), $lists('Cem')]);
        $this->assertSame(['Ann', 'Ben', 'Cem'], $lists('Teacher'));
        foreach (['Ben', 'Cem'] as $owner) {
            $this->setUser($this->people['Teacher']);
            \mod_data_external::approve_entry($this->entries[$owner]);
        }
        $this->assertSame([['Ann', 'Ben'], ['Ben'], ['Cem']], [$lists('Ann'), $lists('Ben'), $lists('Cem')]);

        // Ann moves to the group of Cem. Her entry stays in the group in which she made it.
        [$first, $second] = array_values(array_map('current', [
            groups_get_user_groups($this->course->id, $this->people['Ben']->id),
            groups_get_user_groups($this->course->id, $this->people['Cem']->id),
        ]));
        groups_remove_member($first[0], $this->people['Ann']->id);
        groups_add_member($second[0], $this->people['Ann']->id);
        $this->assertSame([['Cem'], ['Ben'], ['Cem']], [$lists('Ann'), $lists('Ben'), $lists('Cem')]);

        // An approval that is taken back counts at once.
        $this->setUser($this->people['Teacher']);
        \mod_data_external::approve_entry($this->entries['Cem'], false);
        $this->assertSame([[], ['Cem']], [$lists('Ann'), $lists('Cem')]);
    }

    /**
     * A field takes maps for the entries of its own database only, and an entry takes no
     * field of another one.
     */
    public function test_fields_and_entries_of_another_database(): void {
        global $DB;
        $this->prepare();
        $foreignfield = $this->fields['map']->field->id;
        $foreignentry = $this->entries['Ann'];
        $ann = $this->people['Ann'];
        $second = $this->getDataGenerator()->create_module('data', ['course' => $this->course->id]);
        $own = $this->getDataGenerator()->get_plugin_generator('mod_data')
            ->create_field((object) ['type' => 'vimipad', 'name' => 'own', 'dataid' => $second->id], $second);
        $this->setUser($ann);
        $value = fn(int $field, string $label): array
            => ['fieldid' => $field, 'subfield' => '', 'value' => json_encode(self::map($label))];

        $entry = \mod_data_external::add_entry($second->id, 0, [
            $value((int) $own->field->id, 'Mine'), $value((int) $foreignfield, 'Smuggled'),
        ])['newentryid'];
        $this->assertSame(1, $DB->count_records('data_content', ['recordid' => $entry]));
        \mod_data_external::update_entry($foreignentry, [
            $value((int) $foreignfield, 'Mine'), $value((int) $own->field->id, 'Smuggled'),
        ]);
        $this->assertSame(2, $DB->count_records('data_content', ['recordid' => $foreignentry]));
        $this->assertStringNotContainsString('Smuggled', json_encode($DB->get_fieldset('data_content', 'content', [])));
        $this->assertSame(0, substr_count(json_encode(\mod_data_external::search_entries($second->id, 0, true, '', [
            ['name' => 'f_' . $foreignfield, 'value' => json_encode('Map of')],
        ])), 'Map of'));
    }

    /**
     * A map that the field does not accept comes back with a message, and nothing of the
     * entry has changed, the other fields and its approval included.
     */
    public function test_a_refused_map_leaves_the_entry_alone(): void {
        $this->prepare(['approval' => 1]);
        $this->setUser($this->people['Teacher']);
        \mod_data_external::approve_entry($this->entries['Ann']);
        $this->setUser($this->people['Ann']);
        $before = $this->stored();
        $huge = json_encode(['x' => str_repeat('x', \mod_vimipad\api\value::MAX_BYTES)] + json_decode(self::map('x'), true));
        foreach (['text', '[1]', self::map('Other', 'mindmap'), $huge] as $map) {
            $answers = [
                $this->add($map, 'New'),
                \mod_data_external::update_entry($this->entries['Ann'], $this->fields($map, 'New')),
            ];
            foreach ($answers as $answer) {
                $this->assertSame([[
                    'fieldname' => 'map', 'notification' => get_string('invalidmap', 'datafield_vimipad'),
                ]], $answer['fieldnotifications']);
                $this->assertEquals($before, $this->stored());
            }
        }
        foreach ([self::map('Good'), ''] as $map) {
            $answer = \mod_data_external::update_entry($this->entries['Ann'], $this->fields($map, 'New'));
            $this->assertTrue($answer['updated']);
        }
    }

    /**
     * A file with entries brings maps as well. One that the field does not accept is named
     * and left out; it does not get in unchecked.
     */
    public function test_import_from_a_file(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/csvlib.class.php');
        $this->prepare();
        $this->setUser($this->people['Teacher']);
        // The importer knows the name and the type of the field only, not its profile.
        $DB->set_field('data_fields', 'param1', 'mindmap', ['id' => $this->fields['map']->field->id]);
        $good = self::map('Good', 'mindmap');
        $file = make_request_directory() . '/entries.csv';
        $handle = fopen($file, 'w');
        foreach ([['map', 'text'], [$good, 'one'], [self::map('Bad'), 'two'], ['', 'three']] as $row) {
            fputcsv($handle, $row, ',', '"', '');
        }
        fclose($handle);
        $before = array_keys($DB->get_records('data_records'));
        $importer = new \mod_data\local\importer\csv_entries_importer($file, 'entries.csv');
        $importer->import_csv(get_coursemodule_from_id('data', $this->data->cmid), $this->data, 'UTF-8', 'comma');
        $added = array_values(array_diff(array_keys($DB->get_records('data_records', null, 'id')), $before));
        $stored = [];
        foreach ($added as $id) {
            foreach ($DB->get_records('data_content', ['recordid' => $id], 'fieldid') as $content) {
                $stored[$id][] = (string) $content->content;
            }
        }
        $this->assertSame([[$good, 'one'], ['', 'two'], ['', 'three']], array_values($stored));
        $messages = \core\notification::fetch();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString("Entry $added[1] ", $messages[0]->get_message());
    }

    /**
     * A restored database has its maps. What a backup brings that is no map is shown as
     * plain data at most, and cannot be saved again as it is.
     */
    public function test_restore(): void {
        global $CFG, $DB, $PAGE, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->prepare();
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $evil = '"><script>alert(1)</script>';
        $DB->set_field('data_content', 'content', $evil, [
            'recordid' => $this->entries['Cem'], 'fieldid' => $this->fields['map']->field->id,
        ]);
        $this->setAdminUser();
        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $this->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_SAMESITE,
            $USER->id
        );
        $id = $backup->get_backupid();
        $backup->execute_plan();
        $file = $backup->get_results()['backup_destination'];
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $CFG->tempdir . "/backup/$id");
        $backup->destroy();
        $courseid = \restore_dbops::create_new_course('Copy', 'copy', $this->course->category);
        $restore = new \restore_controller(
            $id,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_SAMESITE,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();

        $data = $DB->get_record('data', ['course' => $courseid], '*', MUST_EXIST);
        $field = data_get_field($DB->get_record('data_fields', ['dataid' => $data->id, 'type' => 'vimipad']), $data);
        $this->assertSame('conceptmap', $field->field->param1);
        $maps = $DB->get_records('data_content', ['fieldid' => $field->field->id], '', 'recordid, content');
        $this->assertEqualsCanonicalizing(
            [self::map('Map of Ann'), self::map('Map of Ben'), $evil],
            array_column($maps, 'content')
        );
        $PAGE->set_url('/mod/data/view.php');
        foreach ($maps as $map) {
            $html = $field->display_browse_field($map->recordid, 'listtemplate') . $field->display_add_field($map->recordid);
            $this->assertStringNotContainsString('<script>', $html);
            $refused = $field->field_validation([(object) ['value' => $map->content]]);
            $this->assertSame($map->content === $evil, $refused !== false);
        }
    }
}
