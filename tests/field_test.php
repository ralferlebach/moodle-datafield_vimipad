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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/data/lib.php');
require_once($CFG->dirroot . '/mod/data/field/vimipad/field.class.php');

/**
 * Unit tests for the ViMi Pad database field stub.
 *
 * @package    datafield_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \data_field_vimipad
 */
final class field_test extends \advanced_testcase {
    /**
     * The dependency on mod_vimipad's public profile API is present and usable.
     *
     * @return void
     */
    public function test_public_profile_api_available(): void {
        $this->assertTrue(
            class_exists('\mod_vimipad\profile\profiles'),
            'datafield_vimipad depends on the mod_vimipad public profile API.'
        );
        $options = \data_field_vimipad::profile_options();
        $this->assertIsArray($options);
        $this->assertArrayHasKey(
            'conceptmap',
            $options,
            'The conceptmap profile is expected to be offered by mod_vimipad.'
        );
    }

    /**
     * An unknown profile is clamped to the safe default; a known one is kept.
     *
     * @return void
     */
    public function test_clamp_profile(): void {
        $this->assertSame('conceptmap', \data_field_vimipad::clamp_profile('no_such_profile'));
        $this->assertSame('conceptmap', \data_field_vimipad::clamp_profile(null));
        $this->assertSame('conceptmap', \data_field_vimipad::clamp_profile('conceptmap'));
        if (\mod_vimipad\profile\profiles::exists('mindmap')) {
            $this->assertSame('mindmap', \data_field_vimipad::clamp_profile('mindmap'));
        }
    }

    /**
     * The map summary reports node and relation counts from the stored JSON.
     *
     * @return void
     */
    public function test_map_summary(): void {
        $json = json_encode([
            'nodes' => [['id' => 'n1'], ['id' => 'n2'], ['id' => 'n3']],
            'relations' => [['id' => 'r1'], ['id' => 'r2']],
        ]);
        $summary = \data_field_vimipad::map_summary($json);
        $this->assertStringContainsString('3', $summary);
        $this->assertStringContainsString('2', $summary);

        // Non-JSON content falls back to a shortened plain-text preview.
        $this->assertSame('plain text', \data_field_vimipad::map_summary('plain text'));
        $this->assertSame('', \data_field_vimipad::map_summary(null));
    }

    /**
     * update_content stores the map value in {data_content} and updates in place.
     *
     * @return void
     */
    public function test_update_content_roundtrip(): void {
        global $DB;
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $data = $generator->create_module('data', ['course' => $course->id]);

        // Create a ViMi Pad field on the database activity.
        $fieldrecord = (object)[
            'dataid' => $data->id,
            'type' => 'vimipad',
            'name' => 'Map',
            'description' => '',
            'param1' => 'conceptmap',
        ];
        $fieldrecord->id = $DB->insert_record('data_fields', $fieldrecord);

        // Create a record to attach content to.
        $recordid = $DB->insert_record('data_records', (object)[
            'dataid' => $data->id,
            'userid' => 2,
            'groupid' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        $field = data_get_field($fieldrecord, $data);
        $this->assertInstanceOf(\data_field_vimipad::class, $field);

        $map = json_encode([
            'profile' => 'conceptmap',
            'nodes' => [['stableid' => 'n1', 'label' => 'Cat']],
            'relations' => [],
        ]);
        $this->assertTrue((bool)$field->update_content($recordid, $map));

        $stored = $DB->get_field(
            'data_content',
            'content',
            ['fieldid' => $fieldrecord->id, 'recordid' => $recordid]
        );
        $this->assertSame($map, $stored);

        // Update in place (no duplicate row).
        $map2 = json_encode([
            'profile' => 'conceptmap',
            'nodes' => [
                ['stableid' => 'n1', 'label' => 'Cat'],
                ['stableid' => 'n2', 'label' => 'Animal'],
            ],
            'relations' => [['stableid' => 'r1', 'sourceid' => 'n1', 'targetid' => 'n2', 'label' => 'is a']],
        ]);
        $field->update_content($recordid, $map2);
        $rows = $DB->count_records(
            'data_content',
            ['fieldid' => $fieldrecord->id, 'recordid' => $recordid]
        );
        $this->assertSame(1, $rows);
        $this->assertSame($map2, $DB->get_field(
            'data_content',
            'content',
            ['fieldid' => $fieldrecord->id, 'recordid' => $recordid]
        ));
    }

    /**
     * display_browse_field renders the read-only embedded editor for a stored
     * map, and nothing for an empty record.
     *
     * @covers \data_field_vimipad::display_browse_field
     * @return void
     */
    public function test_display_browse_field_renders_readonly_editor(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/mod/data/view.php');

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $data = $generator->create_module('data', ['course' => $course->id]);

        $fieldrecord = (object)[
            'dataid' => $data->id,
            'type' => 'vimipad',
            'name' => 'Map',
            'description' => '',
            'param1' => 'conceptmap',
        ];
        $fieldrecord->id = $DB->insert_record('data_fields', $fieldrecord);
        $recordid = $DB->insert_record('data_records', (object)[
            'dataid' => $data->id,
            'userid' => 2,
            'groupid' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $field = data_get_field($fieldrecord, $data);

        // An empty record renders nothing.
        $this->assertSame('', $field->display_browse_field($recordid, ''));

        // A stored map renders the read-only editor container and the value.
        $map = '{"profile":"conceptmap","nodes":[{"stableid":"a","label":"Water"}],"relations":[]}';
        $field->update_content($recordid, $map);
        $html = $field->display_browse_field($recordid, '');

        $containerid = 'field_' . $fieldrecord->id . '_r' . $recordid . '_editor';
        $this->assertStringContainsString($containerid, $html);
        $this->assertStringContainsString('datafield_vimipad_browse', $html);
        $this->assertStringContainsString('Water', $html);
        $this->assertStringContainsString('<noscript>', $html);
    }

    /**
     * A field on a new database.
     *
     * @return \data_field_vimipad
     */
    private function field(): \data_field_vimipad {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/mod/data/view.php');
        $course = $this->getDataGenerator()->create_course();
        $data = $this->getDataGenerator()->create_module('data', ['course' => $course->id]);
        $record = (object) ['dataid' => $data->id, 'type' => 'vimipad', 'name' => 'Map <b>1</b>', 'description' => '',
            'param1' => 'conceptmap'];
        $record->id = $this->getDataGenerator()->get_plugin_generator('mod_data')->create_field($record, $data)->field->id;
        return data_get_field_from_id($record->id, $data);
    }

    /**
     * The form of an entry carries the stored map, or the one just sent.
     */
    public function test_entry_form(): void {
        global $DB;
        $field = $this->field();
        $name = 'field_' . $field->field->id;
        $map = '{"profile":"conceptmap","nodes":[{"stableid":"n1","label":"\"><script>x</script>"}],"relations":[]}';
        $empty = $field->display_add_field();
        $this->assertStringContainsString('name="' . $name . '"', $empty);
        $this->assertStringContainsString('value=""', $empty);

        $entry = $DB->insert_record('data_records', (object) ['dataid' => $field->data->id, 'userid' => 2, 'groupid' => 0,
            'timecreated' => 1, 'timemodified' => 1]);
        $this->assertTrue($field->update_content($entry, [$map]));
        $html = $field->display_add_field($entry);
        $this->assertStringContainsString(s($map), $html);
        $this->assertStringNotContainsString('<script>x', $html);
        $this->assertStringContainsString('value="sent"', $field->display_add_field($entry, (object) [$name => 'sent']));
        $this->assertStringContainsString('value=""', $field->display_add_field($entry, (object) ['other' => 'sent']));

        // Browsing shows it without offering it for sending.
        $html = $field->display_browse_field($entry, 'singletemplate');
        $this->assertStringContainsString(s($map), $html);
        $this->assertStringNotContainsString('name="', $html);
        $this->assertTrue($field->update_content($entry, ''));
        $this->assertSame('', $field->display_browse_field($entry, 'singletemplate'));
        $this->assertSame(1, $DB->count_records('data_content', ['recordid' => $entry]));
    }

    /**
     * A new field starts as a concept map, and exports the map as it is.
     */
    public function test_defaults_and_export(): void {
        $field = $this->field();
        $this->assertTrue($field->define_default_field());
        $this->assertSame('conceptmap', $field->field->param1);
        $this->assertTrue($field->text_export_supported());
        $this->assertSame('{}', $field->export_text_value((object) ['content' => '{}']));
        $this->assertSame('', $field->export_text_value((object) []));
        $this->assertStringContainsString('icon', $field->image());
    }

    /**
     * Showing or saving an entry costs the same few queries whatever the size of the
     * map, and the page grows by the map alone.
     */
    public function test_cost_of_an_entry(): void {
        global $DB;
        $field = $this->field();
        $cost = [];
        foreach ([2, 2, 400] as $size) {
            $map = json_encode(['profile' => 'conceptmap', 'relations' => [], 'nodes' => array_map(
                fn(int $i): array => ['stableid' => 'n' . $i, 'label' => 'Concept ' . $i],
                range(1, $size)
            )]);
            $entry = $DB->insert_record('data_records', (object) ['dataid' => $field->data->id, 'userid' => 2, 'groupid' => 0,
                'timecreated' => 1, 'timemodified' => 1]);
            $queries = fn(): int => $DB->perf_get_reads() + $DB->perf_get_writes();
            $start = $queries();
            $field->update_content($entry, $map);
            $saved = $queries();
            $html = $field->display_browse_field($entry, 'listtemplate');
            $cost[] = [$saved - $start, $queries() - $saved, strlen($html) - strlen(s($map))];
        }
        // The first one fills the caches of Moodle.
        $this->assertSame(array_slice($cost[1], 0, 2), array_slice($cost[2], 0, 2));
        $this->assertLessThanOrEqual(2, $cost[2][0]);
        $this->assertLessThanOrEqual(1, $cost[2][1]);
        $this->assertLessThan(1000, $cost[2][2]);
    }

    /**
     * A value sent as a list, and maps without their lists, are read for what they are.
     *
     * @return void
     */
    public function test_odd_values(): void {
        $read = new \ReflectionMethod(\data_field_vimipad::class, 'normalise_value');
        $this->assertSame('{}', $read->invoke(null, [' {} ', 'more']));
        $this->assertSame('', $read->invoke(null, []));
        $this->assertSame('', $read->invoke(null, null));
        $empty = \data_field_vimipad::map_summary('{"nodes":[],"relations":[]}');
        $this->assertSame($empty, \data_field_vimipad::map_summary('{}'));
        $this->assertSame($empty, \data_field_vimipad::map_summary('{"nodes":"x","relations":5}'));
        $options = \data_field_vimipad::profile_options();
        $this->assertSame(array_values(\mod_vimipad\profile\profiles::all()), array_keys($options));
    }

    /**
     * The reference maps of ViMi Pad, one for every form and some special ones.
     *
     * @return array[] The stored maps as JSON.
     */
    public static function reference_maps(): array {
        global $CFG;
        $maps = json_decode(file_get_contents($CFG->dirroot . '/mod/vimipad/tests/fixtures/representation/maps.json'));
        return array_column(array_map(static fn(\stdClass $map): array => [$map->id, [json_encode($map->stored)]], $maps), 1, 0);
    }

    /**
     * What is stored reaches the page as it is, in the form and when browsing, with the rules of its own form.
     *
     * @dataProvider reference_maps
     * @param string $map The map as JSON.
     */
    public function test_a_map_stays_what_it_is(string $map): void {
        global $DB, $PAGE;
        $field = $this->field();
        $entry = $DB->insert_record('data_records', (object) ['dataid' => $field->data->id, 'userid' => 2, 'groupid' => 0,
            'timecreated' => 1, 'timemodified' => 1]);
        // The field can have been set to another form after the entry was made.
        $DB->insert_record('data_content', (object) ['fieldid' => $field->field->id, 'recordid' => $entry, 'content' => $map]);
        $profile = json_decode($map)->profile;
        foreach ([$field->display_add_field($entry), $field->display_browse_field($entry, 'singletemplate')] as $html) {
            $page = new \DOMDocument();
            $page->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR);
            $this->assertSame($map, $page->getElementsByTagName('input')->item(0)->getAttribute('value'));
        }
        $calls = new \ReflectionProperty(\page_requirements_manager::class, 'amdjscode');
        $calls = array_values(array_filter(
            $calls->getValue($PAGE->requires),
            static fn(string $js): bool => str_contains($js, 'datafield_vimipad/field')
        ));
        $this->assertCount(2, $calls);
        foreach ($calls as $call) {
            $this->assertSame(1, preg_match('/init\((.*?)\);/s', $call, $found));
            $configs = json_decode(json_decode("[$found[1]]")[3], true);
            $this->assertEqualsCanonicalizing(array_unique(['conceptmap', $profile]), array_keys($configs));
            $this->assertSame($profile, $configs[$profile]['profile']);
        }
    }
}
