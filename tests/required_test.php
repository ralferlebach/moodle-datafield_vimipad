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

use mod_data\manager;
use mod_data\preset;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/data/lib.php');
require_once($CFG->dirroot . '/mod/data/locallib.php');
require_once($CFG->dirroot . '/mod/data/classes/external.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * A field that must be filled in: how a teacher says so, and what it means for learners.
 *
 * @package    datafield_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \data_field_vimipad
 */
final class required_test extends \advanced_testcase {
    /** @var string A map. */
    private const MAP = '{"profile":"mindmap","nodes":[{"stableid":"n1","label":"R&D <b> 水"}],"relations":[]}';

    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The database. */
    private \stdClass $data;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->data = $this->getDataGenerator()->create_module('data', ['course' => $this->course->id]);
    }

    /**
     * Open one of Moodle's pages for the database.
     *
     * @param array $params What is in the address, or what the form sends.
     * @param bool $post Whether it is the form.
     * @param string $name The page: the one for the fields, or edit.php for an entry.
     * @return string What it prints, or nothing if it leads to another page.
     */
    private function page(array $params, bool $post = false, string $name = 'field.php'): string {
        global $CFG, $OUTPUT, $PAGE;
        $params += ['sesskey' => sesskey()];
        [$_GET, $_POST] = $post ? [[], $params] : [$params, []];
        $PAGE = new \moodle_page();
        $OUTPUT = new \core\output\bootstrap_renderer();
        // The page finds the configuration from where it is.
        $directory = getcwd();
        chdir($CFG->dirroot . '/mod/data');
        ob_start();
        try {
            // Outside of this class, as a web server does it.
            \Closure::bind(static function (string $vimipage): void {
                global $CFG, $COURSE, $DB, $OUTPUT, $PAGE, $SESSION, $SITE, $USER;
                include($vimipage);
            }, null, null)($CFG->dirroot . '/mod/data/' . $name);
            return ob_get_contents();
        } catch (\moodle_exception $e) {
            if ($e->errorcode === 'redirecterrordetected') {
                return '';
            }
            throw $e;
        } finally {
            ob_end_clean();
            chdir($directory);
            [$_GET, $_POST] = [[], []];
        }
    }

    /**
     * What a browser would send if nobody touched the form with the settings of a field.
     *
     * @param array $params What is in the address of the page.
     * @return array
     */
    private function settings(array $params): array {
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">' . $this->page($params));
        $xpath = new \DOMXPath($document);
        $sent = [];
        foreach ($xpath->query('//form[@id="editfield"]//input[@name and not(@type="submit")]') as $input) {
            if ($input->getAttribute('type') !== 'checkbox' || $input->hasAttribute('checked')) {
                $sent[$input->getAttribute('name')] = $input->getAttribute('value') ?: 'on';
            }
        }
        $this->assertCount(1, $xpath->query('//form[@id="editfield"]//input[@type="checkbox" and @name="required"]'));
        $this->assertCount(1, $xpath->query('//label[@for="param1"]'));
        $options = $xpath->query('//select[@name="param1" and @id="param1"]/option');
        $this->assertCount(count(\mod_vimipad\profile\profiles::all()), $options);
        foreach ($options as $option) {
            if ($option->hasAttribute('selected')) {
                $this->assertArrayNotHasKey('param1', $sent);
                $sent['param1'] = $option->getAttribute('value');
            }
        }
        return $sent;
    }

    /**
     * Save the settings of a field.
     *
     * @param array $sent What the form sends.
     * @return \stdClass The stored field.
     */
    private function save(array $sent): \stdClass {
        global $DB;
        $this->page($sent, true);
        return $DB->get_record('data_fields', ['dataid' => $this->data->id, 'type' => 'vimipad'], '*', MUST_EXIST);
    }

    /**
     * A teacher says whether the field must be filled in. Opening the settings and saving
     * them again changes nothing.
     */
    public function test_settings(): void {
        $new = ['d' => $this->data->id, 'mode' => 'new', 'newtype' => 'vimipad'];
        $sent = $this->settings($new);
        $this->assertSame('conceptmap', $sent['param1']);
        $this->assertArrayNotHasKey('required', $sent);

        $name = 'Map "A" & <b>';
        $field = $this->save(['name' => $name, 'description' => 'What & why', 'param1' => 'mindmap', 'required' => 'on'] + $sent);
        $this->assertSame(
            [$name, 'What & why', 'mindmap', '1'],
            [$field->name, $field->description, $field->param1, $field->required]
        );
        $open = ['d' => $this->data->id, 'mode' => 'display', 'fid' => $field->id];
        $sent = $this->settings($open);
        $this->assertSame([$name, 'mindmap', 'on'], [$sent['name'], $sent['param1'], $sent['required']]);
        $this->assertEquals($field, $this->save($sent));

        unset($sent['required']);
        $field->required = '0';
        $this->assertEquals($field, $this->save($sent));
        $sent = $this->settings($open);
        $this->assertArrayNotHasKey('required', $sent);
        $this->assertEquals($field, $this->save($sent));
        $field->required = '1';
        $this->assertEquals($field, $this->save(['required' => 'on'] + $sent));
    }

    /**
     * The profile stays while there are maps, and with it everything else that was sent.
     */
    public function test_profile_is_locked_by_maps(): void {
        $sent = $this->settings(['d' => $this->data->id, 'mode' => 'new', 'newtype' => 'vimipad']);
        $field = $this->save(['name' => 'Map', 'param1' => 'mindmap'] + $sent);
        $answer = $this->add($field, self::MAP);
        $this->assertNotEmpty($answer['newentryid']);
        $sent = $this->settings(['d' => $this->data->id, 'mode' => 'display', 'fid' => $field->id]);
        $this->assertEquals($field, $this->save(['param1' => 'conceptmap', 'required' => 'on'] + $sent));
        $field->required = '1';
        $this->assertEquals($field, $this->save(['required' => 'on'] + $sent));
    }

    /**
     * Add an entry through the web service, which checks it like the form does.
     *
     * @param \stdClass $field The field.
     * @param mixed $value What is sent for it.
     * @param array $others The values of other fields, by id.
     * @return array The answer.
     */
    private function add(\stdClass $field, mixed $value, array $others = []): array {
        $values = [];
        foreach ([$field->id => $value] + $others as $id => $sent) {
            $values[] = ['fieldid' => $id, 'subfield' => '', 'value' => json_encode($sent)];
        }
        return \core_external\external_api::clean_returnvalue(
            \mod_data_external::add_entry_returns(),
            \mod_data_external::add_entry($this->data->id, 0, $values)
        );
    }

    /**
     * A field, and a text next to it.
     *
     * @param bool $required Whether the map is required.
     * @return \stdClass[] The two fields.
     */
    private function fields(bool $required): array {
        $fields = [];
        foreach (['vimipad' => $required, 'text' => false] as $type => $isrequired) {
            $fields[] = $this->getDataGenerator()->get_plugin_generator('mod_data')->create_field((object) [
                'type' => $type, 'name' => $type, 'dataid' => $this->data->id, 'param1' => 'mindmap', 'required' => $isrequired,
            ], $this->data)->field;
        }
        return $fields;
    }

    /**
     * Only a map fills in the field. Whatever is refused changes nothing about the entry.
     */
    public function test_entries(): void {
        global $DB;
        $nothing = ['', ' ', "\t", " \r\n ", [], [''], null];
        // What the editor leaves when everything has been deleted again.
        $emptied = '{"profile":"mindmap","revision":3,"nodes":[],"relations":[],"containers":[],"layoutjson":""}';
        array_push($nothing, $emptied, json_decode($emptied), '{"profile":"mindmap"}');
        $broken = ['x', '[]', '{}', ['a' => ['b' => 1]], [[1]], substr(self::MAP, 1), str_replace('mindmap', 'tree', self::MAP)];
        [$map, $text] = $this->fields(true);
        $entry = $this->add($map, self::MAP, [$text->id => 'Text'])['newentryid'];
        $stored = fn(): array => [$DB->get_records('data_records'), $DB->get_records('data_content')];
        $before = $stored();
        $messages = [
            [get_string('errormustsupplyvalue', 'data'), $nothing],
            [get_string('invalidmap', 'datafield_vimipad'), $broken],
        ];
        foreach ($messages as [$message, $values]) {
            foreach ($values as $value) {
                $sent = json_encode($value);
                $answers = [$this->add($map, $value, [$text->id => 'New']), \mod_data_external::update_entry($entry, [
                    ['fieldid' => $map->id, 'subfield' => '', 'value' => $sent],
                    ['fieldid' => $text->id, 'subfield' => '', 'value' => json_encode('New')],
                ])];
                foreach ($answers as $answer) {
                    $this->assertSame([$message], array_column($answer['fieldnotifications'], 'notification'), $sent);
                    $this->assertTrue(empty($answer['newentryid']) && empty($answer['updated']));
                }
                $this->assertEquals($before, $stored(), $sent);
            }
        }
        // The form says that it has to be filled in.
        $field = data_get_field($map, $this->data);
        $this->assertStringContainsString(get_string('requiredelement', 'form'), $field->display_add_field());

        // The map arrives as it was, as text and as an object.
        foreach ([self::MAP, json_decode(self::MAP)] as $value) {
            $id = $this->add($map, $value)['newentryid'];
            $content = $DB->get_field('data_content', 'content', ['recordid' => $id, 'fieldid' => $map->id]);
            $this->assertEquals(json_decode(self::MAP), json_decode($content));
        }
    }

    /**
     * The form for an entry: it comes back with the reason and with what was typed, and nothing has
     * been stored, until there is a map.
     */
    public function test_form(): void {
        global $DB;
        [$map, $text] = $this->fields(true);
        $emptied = '{"profile":"mindmap","layoutjson":"","revision":3,"nodes":[],"relations":[],"containers":[]}';
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $send = fn(int $entry, string $value, string $other): string => $this->page([
            'd' => $this->data->id, 'rid' => $entry, "field_$map->id" => $value, "field_$text->id" => $other,
            'saveandview' => 'Save',
        ], true, 'edit.php');
        $stored = fn(): array => [$DB->get_records('data_records'), $DB->get_records('data_content')];
        $texts = fn(int $entry): array => $DB->get_records_menu('data_content', ['recordid' => $entry], '', 'fieldid, content');
        $refused = [
            [$emptied, 'errormustsupplyvalue', 'data'], ['', 'errormustsupplyvalue', 'data'],
            [" \n", 'errormustsupplyvalue', 'data'],
            ['{"nodes":', 'invalidmap', 'datafield_vimipad'],
        ];
        $entry = 0;
        foreach (['Text & more', 'Changed'] as $other) {
            // First a new entry, then the same one again.
            $before = $stored();
            foreach ($refused as [$value, $message, $component]) {
                $page = $send($entry, $value, $other);
                $this->assertStringContainsString(get_string($message, $component), $page, $value);
                $this->assertStringContainsString(s($other), $page);
                $this->assertStringContainsString('name="field_' . $map->id . '" value="' . s($value) . '"', $page);
                $this->assertEquals($before, $stored(), $value);
            }
            $this->assertSame('', $send($entry, self::MAP, $other));
            $entry = (int) $DB->get_field('data_records', 'id', []);
            $this->assertEquals([$map->id => self::MAP, $text->id => $other], $texts($entry));
        }
        // Where it is optional, a map can be emptied again.
        $DB->set_field('data_fields', 'required', 0, ['id' => $map->id]);
        $this->assertSame('', $send($entry, $emptied, 'Changed'));
        $this->assertEquals([$map->id => $emptied, $text->id => 'Changed'], $texts($entry));
    }

    /**
     * The import of a file adds every line, as it does for the fields of Moodle, required or not.
     * An entry without a map is named where one is required.
     */
    public function test_import_from_a_file(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/csvlib.class.php');
        $emptied = '{"profile":"mindmap","nodes":[],"relations":[]}';
        foreach ([1 => [1, 2, 3, 4], 0 => [4]] as $required => $named) {
            [$map] = $this->fields(true);
            $DB->set_field('data_fields', 'required', $required, ['id' => $map->id]);
            $DB->set_field('data_fields', 'required', 1, ['dataid' => $this->data->id, 'type' => 'text']);
            \core\notification::fetch();
            $lines = 'vimipad,text';
            foreach ([self::MAP, '', '  ', $emptied, 'no map'] as $value) {
                $lines .= "\n\"" . str_replace('"', '""', $value) . '",';
            }
            $file = make_request_directory() . '/entries.csv';
            file_put_contents($file, $lines);
            (new \mod_data\local\importer\csv_entries_importer($file, 'entries.csv'))
                ->import_csv(get_coursemodule_from_id('data', $this->data->cmid), $this->data, 'UTF-8', 'comma');
            $entries = array_keys($DB->get_records('data_records', ['dataid' => $this->data->id], 'id'));
            $this->assertCount(5, $entries);
            $maps = array_values($DB->get_records_menu('data_content', ['fieldid' => $map->id], 'recordid', 'id, content'));
            $this->assertSame([self::MAP, '', '', $required ? '' : $emptied, ''], $maps);
            $expected = array_map(fn(int $line): string => get_string('invalidmapimport', 'datafield_vimipad', (object) [
                'field' => 'vimipad', 'entry' => $entries[$line],
            ]), $named);
            $messages = array_map(fn($message): string => $message->get_message(), \core\notification::fetch());
            $this->assertSame($expected, array_values(array_filter(
                $messages,
                fn(string $message): bool => str_contains($message, 'without a map')
            )));
            $this->data = $this->getDataGenerator()->create_module('data', ['course' => $this->course->id]);
        }
    }

    /**
     * Where a map is optional, the rest of the entry is stored without one.
     */
    public function test_optional(): void {
        global $DB;
        [$map, $text] = $this->fields(false);
        foreach (['', "  \n", []] as $value) {
            $id = $this->add($map, $value, [$text->id => 'Text'])['newentryid'];
            $this->assertNotEmpty($id);
            $this->assertSame('', $DB->get_field('data_content', 'content', ['recordid' => $id, 'fieldid' => $map->id]));
        }
        // An entry with nothing in it is none.
        $answer = $this->add($map, '  ', [$text->id => '']);
        $this->assertSame([get_string('emptyaddform', 'data')], $answer['generalnotifications']);
        $this->assertStringNotContainsString(
            get_string('requiredelement', 'form'),
            data_get_field($map, $this->data)->display_add_field()
        );
    }

    /**
     * Presets and backups bring the setting along, and the form keeps it.
     */
    public function test_preset_and_backup(): void {
        global $CFG, $DB, $USER;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        foreach ([true, false] as $required) {
            $this->data = $this->getDataGenerator()->create_module('data', ['course' => $this->course->id]);
            $this->fields($required);
            $copy = $this->getDataGenerator()->create_module('data', ['course' => $this->course->id]);
            $preset = preset::create_from_instance(manager::create_from_instance($this->data), 'Maps' . (int) $required);
            $preset->save();
            (new \mod_data\local\importer\preset_existing_importer(
                manager::create_from_instance($copy),
                $preset->get_fullname()
            ))->import(false);

            $backup = new \backup_controller(
                \backup::TYPE_1ACTIVITY,
                $this->data->cmid,
                \backup::FORMAT_MOODLE,
                \backup::INTERACTIVE_NO,
                \backup::MODE_IMPORT,
                $USER->id
            );
            $id = $backup->get_backupid();
            $backup->execute_plan();
            $backup->destroy();
            $restore = new \restore_controller(
                $id,
                $this->course->id,
                \backup::INTERACTIVE_NO,
                \backup::MODE_IMPORT,
                $USER->id,
                \backup::TARGET_CURRENT_ADDING
            );
            $this->assertTrue($restore->execute_precheck());
            $restore->execute_plan();
            $restore->destroy();
            $restored = $DB->get_field_sql('SELECT MAX(id) FROM {data}');
            $this->assertGreaterThan($copy->id, $restored);

            foreach ([$copy->id, $restored] as $dataid) {
                $this->data = $DB->get_record('data', ['id' => $dataid]);
                $field = $DB->get_record('data_fields', ['dataid' => $dataid, 'type' => 'vimipad'], '*', MUST_EXIST);
                $this->assertSame([(string) (int) $required, 'mindmap'], [$field->required, $field->param1]);
                $saved = $this->save($this->settings(['d' => $dataid, 'mode' => 'display', 'fid' => $field->id]));
                $this->assertSame([$field->required, $field->param1], [$saved->required, $saved->param1]);
            }
        }
    }
}
