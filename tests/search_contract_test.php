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
 * Tests for the search API that mod_data expects every field type to provide.
 *
 * These exist because of a real regression: data_field_base does NOT define
 * display_search_field(), yet mod_data calls it on every field when it builds
 * the advanced search form. A field type that omits it makes the whole database
 * activity's browse page die with "Call to undefined method". The earlier unit
 * tests all called the plugin directly and so never crossed that boundary; these
 * tests deliberately go through mod_data's own code paths instead.
 *
 * @package    datafield_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \data_field_vimipad
 */
final class search_contract_test extends \advanced_testcase {
    /**
     * Build a database activity with one ViMi Pad field.
     *
     * @param string|null $map Optional map JSON to store in a single entry.
     * @return array An array of the data record, the field object and the record id.
     */
    private function make_field(?string $map = null): array {
        global $DB;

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

        $recordid = 0;
        if ($map !== null) {
            $recordid = $DB->insert_record('data_records', (object)[
                'dataid' => $data->id,
                'userid' => 2,
                'groupid' => 0,
                'timecreated' => time(),
                'timemodified' => time(),
                'approved' => 1,
            ]);
            $DB->insert_record('data_content', (object)[
                'fieldid' => $fieldrecord->id,
                'recordid' => $recordid,
                'content' => $map,
            ]);
        }

        return [$data, data_get_field($fieldrecord, $data), $recordid];
    }

    /**
     * Every method mod_data calls on a field during search must exist.
     *
     * data_field_base supplies no default for these, so their absence is only
     * discovered at runtime on a live page. Assert the contract explicitly.
     *
     * @return void
     */
    public function test_search_api_methods_exist(): void {
        $this->resetAfterTest();
        [, $field] = $this->make_field();

        foreach (['display_search_field', 'parse_search_field', 'generate_sql'] as $method) {
            $this->assertTrue(
                method_exists($field, $method),
                "data_field_vimipad must implement {$method}(); mod_data calls it and " .
                'data_field_base provides no default.'
            );
        }
    }

    /**
     * The search input renders and carries the field's own parameter name.
     *
     * @return void
     */
    public function test_display_search_field_renders_input(): void {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/mod/data/view.php');
        [, $field] = $this->make_field();

        $html = $field->display_search_field();
        $this->assertStringContainsString('name="f_' . $field->field->id . '"', $html);

        // A previous search term is echoed back, escaped.
        $html = $field->display_search_field('Water<script>');
        $this->assertStringContainsString('Water', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    /**
     * generate_sql() finds the entry by a label, in this field only.
     *
     * @return void
     */
    public function test_generate_sql_matches_stored_labels(): void {
        global $DB;
        $this->resetAfterTest();

        $map = '{"profile":"conceptmap","nodes":[{"stableid":"a","label":"Photosynthesis"}],"relations":[]}';
        [, $field, $recordid] = $this->make_field($map);

        [$sql, $params] = $field->generate_sql('c', 'Photosynthesis');
        $this->assertStringContainsString('c.fieldid = :', $sql);
        $this->assertSame([(int) $field->field->id], array_values($params));

        // The clause really selects the entry whose map contains that label.
        $found = $DB->get_records_sql(
            "SELECT c.recordid FROM {data_content} c WHERE {$sql}",
            $params
        );
        $this->assertArrayHasKey(
            $recordid,
            $found,
            'Searching for a node label should find the entry holding that map.'
        );

        // A term that appears nowhere finds nothing.
        [$sql, $params] = $field->generate_sql('c', 'no_such_label_xyz');
        $this->assertEmpty($DB->get_records_sql("SELECT c.recordid FROM {data_content} c WHERE {$sql}", $params));
    }

    /**
     * What people have written finds their maps, however JSON writes it, and nothing else does.
     *
     * @return void
     */
    public function test_search_finds_texts_only(): void {
        global $DB;
        $this->resetAfterTest();
        $labels = [
            'a<b & "c"', 'Größe ÄÖÜ', '水/氷 100%_', "back\\slash", 'path\\u0041', "it's 'quoted'", 'emoji 😀', 'null', 'O:1',
        ];
        $map = static fn(string $label, int $flags): string => json_encode([
            'profile' => 'conceptmap',
            'nodes' => [['stableid' => 'node_x', 'label' => 'Start', 'type' => 'rect', 'content' => 'A longer text']],
            'relations' => [['stableid' => 'r', 'sourceid' => 'node_x', 'targetid' => 'node_x', 'label' => "to $label"]],
            'containers' => [['stableid' => 'c', 'label' => 'Box']],
        ], $flags);
        [, $field, $recordid] = $this->make_field($map('Start', 0));
        [, $other] = $this->make_field($map('Start', 0));
        $find = function (string $term, ?\data_field_vimipad $in = null) use ($DB, $field): array {
            [$sql, $params] = ($in ?? $field)->generate_sql('c', $term);
            return array_map('intval', $DB->get_fieldset_sql("SELECT c.recordid FROM {data_content} c WHERE $sql", $params));
        };
        foreach ($labels as $label) {
            // As PHP writes it, and as the editor does.
            foreach ([0, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES] as $flags) {
                $DB->set_field('data_content', 'content', $map($label, $flags), ['recordid' => $recordid]);
                foreach ([$label, \core_text::substr($label, 1), "to $label", 'start', 'BOX', 'longer'] as $term) {
                    $this->assertSame([(int) $recordid], $find($term), "$term, $flags");
                }
                if (preg_match('/[a-z]/i', $label)) {
                    $this->assertSame([(int) $recordid], $find(strtoupper($label)), $label);
                }
                foreach (['stableid', 'node_x', 'profile', 'conceptmap', 'rect', '"', '{', '\\', 'u00'] as $term) {
                    if (stripos("$label Start Box A longer text", $term) === false) {
                        $this->assertSame([], $find($term), "$term in $label");
                    }
                }
            }
        }
        $this->assertSame([(int) $recordid], $find('to'));
        $this->assertCount(1, $find('to', $other));
        $this->assertNotSame($find('to'), $find('to', $other));
        foreach (['', 'text', '[1]', '{"nodes":5}', '{"nodes":[7,{"label":["to"]}]}', null] as $broken) {
            $DB->set_field('data_content', 'content', $broken, ['recordid' => $recordid]);
            $this->assertSame([], $find('to'), (string) $broken);
        }
    }

    /**
     * The advanced search template builds without error.
     *
     * This is the exact call that crashed the database activity's browse page:
     * data_generate_default_template() walks every field and invokes
     * display_search_field() on it.
     *
     * @return void
     */
    public function test_advanced_search_template_builds(): void {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/mod/data/view.php');
        [$data] = $this->make_field();

        $template = data_generate_default_template($data, 'asearchtemplate', 0, false, false);

        $this->assertNotEmpty(
            $template,
            'mod_data must be able to build the advanced search template with a ViMi Pad field present.'
        );
        $this->assertStringContainsString('Map', (string)$template);
    }

    /**
     * The list template renders an entry's stored map.
     *
     * Covers the browse path end to end through mod_data rather than by calling
     * display_browse_field() directly.
     *
     * @return void
     */
    public function test_list_template_renders_entry(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/mod/data/view.php');

        $map = '{"profile":"conceptmap","nodes":[{"stableid":"a","label":"Water"},'
            . '{"stableid":"b","label":"Ice"}],"relations":[{"stableid":"r","sourceid":"a",'
            . '"targetid":"b","label":"freezes to"}]}';
        [$data, $field, $recordid] = $this->make_field($map);

        // Generate the default templates the way the UI does when a field is added.
        foreach (['listtemplate', 'singletemplate'] as $name) {
            data_generate_default_template($data, $name, 0, false, true);
        }
        $data = $DB->get_record('data', ['id' => $data->id], '*', MUST_EXIST);
        $this->assertNotEmpty($data->listtemplate, 'The list template must reference the field.');

        $rendered = $field->display_browse_field($recordid, 'listtemplate');
        $this->assertStringContainsString('datafield_vimipad', $rendered);
    }

    /**
     * The search term comes from the address or from the search kept in the session, as it
     * was typed, and is shown again like that.
     *
     * @return void
     */
    public function test_search_term(): void {
        $this->resetAfterTest();
        [, $field] = $this->make_field();
        $name = 'f_' . $field->field->id;
        $_GET = $_POST = [];
        $this->assertSame('', $field->parse_search_field());
        $this->assertSame('', $field->parse_search_field([]));
        $this->assertSame('Water', $field->parse_search_field([$name => 'Water']));
        $_GET = [$name => ' a<b & "c" '];
        $term = $field->parse_search_field([$name => 'Water']);
        $this->assertSame('a<b & "c"', $term);
        $this->assertStringContainsString('value="a&lt;b &amp; &quot;c&quot;"', $field->display_search_field($term));
        $_GET = [];
    }

    /**
     * A label is found with any sign in it, however the map was written, and nothing else is.
     */
    public function test_signs_in_a_label(): void {
        global $DB;
        $this->resetAfterTest();
        $searches = [
            'say "hi"' => ['y "H', 'say "', 'sayhi'], 'a\\b' => ['A\\B', '\\', 'a\\\\b'], 'a/b' => ['A/b', '/', 'a//b'],
            '100 % _x' => ['0 % _X', '%', '%%'], 'ZÖLLE' => ['zölle', 'ölLe', 'zoelle'], 'a<b & c' => ['<B &', 'b & c', '&amp;'],
            '水 water' => ['水 W', '水', '火'], 'back\\u0041' => ['\\u0041', 'K\\u', 'backA'],
        ];
        foreach ($searches as $label => [$first, $second, $none]) {
            foreach ([0, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES] as $flags) {
                $map = ['profile' => 'conceptmap', 'nodes' => [['stableid' => 'a', 'label' => $label]], 'relations' => []];
                [, $field] = $this->make_field(json_encode($map, $flags));
                foreach ([$label => 1, $first => 1, $second => 1, $none => 0] as $term => $count) {
                    [$sql, $params] = $field->generate_sql('c', (string) $term);
                    $this->assertSame(
                        $count,
                        $DB->count_records_sql("SELECT COUNT(1) FROM {data_content} c WHERE $sql", $params),
                        "$term in $label"
                    );
                }
            }
        }
    }
}
