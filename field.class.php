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
 * ViMi Pad database activity field.
 *
 * @package    datafield_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * A database activity field whose value is a ViMi Pad knowledge map.
 *
 * The map is stored as JSON in core's {data_content} table (content column); the
 * chosen diagram profile is stored in the field definition (param1). The field
 * reuses the mod_vimipad public profile API so the profile list always matches
 * the activity.
 *
 * The value is entered through the embedded ViMi Pad editor (a transport bound to
 * the field value) and rendered read-only when browsing, so entries can be
 * created, stored, searched, exported and backed up like any other field. Values
 * are validated against the public map policy before they are stored.
 */
class data_field_vimipad extends data_field_base {
    /** @var string The field type key. */
    public $type = 'vimipad';

    /**
     * Provide a sensible default field definition when a new field is created.
     *
     * @return bool
     */
    public function define_default_field() {
        parent::define_default_field();
        if (empty($this->field->param1)) {
            $this->field->param1 = 'conceptmap';
        }
        return true;
    }

    /**
     * What the template for the settings of the field shows, see templates/vimipad.mustache.
     *
     * @return array
     */
    protected function get_field_params(): array {
        $params = parent::get_field_params();
        $selected = self::clamp_profile($this->field->param1 ?? null);
        $params['profiles'] = [];
        foreach (self::profile_options() as $value => $name) {
            $params['profiles'][] = ['value' => $value, 'name' => $name, 'selected' => $value === $selected];
        }
        return $params;
    }

    /**
     * The field-type icon, served from this plugin instead of mod_data core.
     *
     * The base implementation resolves the icon inside mod_data
     * ({@see \data_field_base::image()}); overriding it lets the subplugin
     * ship its own glyph, which is what renders next to the field name on the
     * field management and edit pages.
     *
     * @return string The rendered icon HTML.
     */
    public function image() {
        global $OUTPUT;
        return $OUTPUT->pix_icon('icon', $this->type, 'datafield_vimipad');
    }

    /**
     * Refuse a profile change while entries already hold maps.
     *
     * The diagram profile is a structural property of the field, and every
     * stored map carries its own profile. Changing it under existing entries
     * would leave each of them mismatched: since values are validated against
     * the field's profile on save, a learner reopening an untouched entry could
     * no longer save it - refused because of a profile they never chose and
     * cannot change. Migrating the stored maps instead would mean rewriting other
     * people's work server-side, which is not something to do silently to
     * assessed material. So the change is refused while there is anything to
     * break; on an empty field it stays free.
     *
     * @param stdClass $fieldinput The submitted field settings.
     * @return array Errors keyed by parameter name; empty when the change is fine.
     */
    public function validate(stdClass $fieldinput): array {
        global $DB;

        $errors = parent::validate($fieldinput);

        $newprofile = self::clamp_profile($fieldinput->param1 ?? '');
        $oldprofile = self::clamp_profile($this->field->param1 ?? '');
        if (empty($this->field->id) || $newprofile === $oldprofile) {
            return $errors;
        }

        $inuse = $DB->count_records_select(
            'data_content',
            "fieldid = :fieldid AND content IS NOT NULL AND " . $DB->sql_compare_text('content') . " <> :empty",
            ['fieldid' => $this->field->id, 'empty' => '']
        );
        if ($inuse > 0) {
            $errors['param1'] = get_string('profilelocked', 'datafield_vimipad', $inuse);
        }

        return $errors;
    }

    /**
     * Render the value-entry control shown to the user adding/editing an entry.
     *
     * @param int $recordid The record being edited (0 for a new record).
     * @param mixed $formdata Submitted form data, if any.
     * @return string HTML fragment.
     */
    public function display_add_field($recordid = 0, $formdata = null) {
        global $DB, $OUTPUT, $PAGE;

        $content = '';
        if ($formdata) {
            $fieldname = 'field_' . $this->field->id;
            $content = $formdata->$fieldname ?? '';
        } else if ($recordid) {
            $content = (string)$DB->get_field(
                'data_content',
                'content',
                ['fieldid' => $this->field->id, 'recordid' => $recordid]
            );
        }

        $fieldid = 'field_' . $this->field->id;
        $inputid = $fieldid . '_value';
        $containerid = $fieldid . '_editor';
        $profile = $this->profile();

        // Hidden value field carrying the serialised map; the editor mirrors edits into it.
        $hidden = html_writer::empty_tag('input', [
            'type' => 'hidden',
            'id' => $inputid,
            'name' => $fieldid,
            'value' => $content,
        ]);
        $container = html_writer::tag('div', '', [
            'id' => $containerid,
            'class' => 'datafield_vimipad_editor',
            'style' => 'min-height:480px;',
            'data-profile' => $profile,
        ]);
        $noscript = html_writer::tag(
            'noscript',
            html_writer::tag('div', get_string('noscript', 'datafield_vimipad'), ['class' => 'text-muted'])
        );

        $this->preload_editor_strings();
        // A map keeps the form in which it was drawn, also if the field has another one by now.
        $formconfigs = json_encode(\mod_vimipad\profile\profiles::form_configs($profile, (string) $content));
        $PAGE->requires->js_call_amd('datafield_vimipad/field', 'init', [
            $containerid, $inputid, $profile, $formconfigs, false,
        ]);

        // Like the fields of Moodle: a mark for those that must be filled in.
        $mark = empty($this->field->required) ? '' : html_writer::div(
            $OUTPUT->pix_icon('req', get_string('requiredelement', 'form')),
            'inline-req'
        );
        return html_writer::div($mark . $hidden . $container . $noscript, 'datafield_vimipad');
    }

    /**
     * Preload the mod_vimipad editor language strings so the embedded editor
     * resolves them, without hard-coding the key list in this plugin.
     *
     * @return void
     */
    protected function preload_editor_strings() {
        global $PAGE;
        $strings = get_string_manager()->load_component_strings('mod_vimipad', current_language());
        $keys = [];
        foreach (array_keys($strings) as $key) {
            if (strpos($key, 'editor:') === 0 || strpos($key, 'constraint:') === 0) {
                $keys[] = $key;
            }
        }
        if ($keys) {
            $PAGE->requires->strings_for_js($keys, 'mod_vimipad');
        }
    }

    /**
     * Check what somebody sends before anything about the entry is stored.
     *
     * Without this a map that is refused would leave the other fields of the entry
     * changed, because the database activity stores one field after the other.
     *
     * @param stdClass[] $values The submitted values, each with "value".
     * @return string|false The message for the form, or false if the value can be stored.
     */
    public function field_validation($values) {
        foreach ($values as $value) {
            if (!$this->can_store($value->value ?? '')) {
                return get_string('invalidmap', 'datafield_vimipad');
            }
        }
        return false;
    }

    /**
     * Whether there is something in the field, for the check of required fields.
     *
     * It is what would be stored that counts: a few spaces are no map, and neither is one
     * whose last concept has been deleted.
     *
     * @param mixed $value The submitted value.
     * @param string $name The name of the field in the form (unused; single-value field).
     * @return bool
     */
    public function notemptyfield($value, $name) {
        $value = self::normalise_value($value);
        $map = json_decode($value, true);
        if (!is_array($map) || !isset($map['profile'])) {
            return $value !== '';
        }
        foreach (['nodes', 'relations', 'containers'] as $kind) {
            if (($map[$kind] ?? []) !== []) {
                return true;
            }
        }
        return false;
    }

    /**
     * Store a value from an imported file.
     *
     * The import writes the entries one by one and cannot take any back, whatever is required
     * for them. An entry whose map cannot be used gets none, and a message names it. So does one
     * without a map where there has to be one.
     *
     * @param int $recordid The new entry.
     * @param string $value The value from the file.
     * @param string $name The name of the field in a form (unused; single-value field).
     * @return bool
     */
    public function update_content_import($recordid, $value, $name = '') {
        if (!$this->can_store($value) || ($this->is_required() && !$this->notemptyfield($value, $name))) {
            \core\notification::error(get_string('invalidmapimport', 'datafield_vimipad', (object) [
                'field' => format_string($this->field->name), 'entry' => (int) $recordid,
            ]));
            $value = '';
        }
        return $this->update_content($recordid, $value);
    }

    /**
     * Whether a value is empty or a map that this field accepts.
     *
     * @param mixed $value The value.
     * @return bool
     */
    private function can_store($value): bool {
        $value = self::normalise_value($value);
        return $value === '' || \mod_vimipad\api\value::is_valid($value, $this->profile());
    }

    /**
     * Whether every entry needs a map.
     *
     * @return bool
     */
    private function is_required(): bool {
        global $DB;

        // The import of entries knows no more than the name and the type of a field.
        $this->field->required ??= $DB->get_field('data_fields', 'required', ['id' => $this->field->id]);
        return !empty($this->field->required);
    }

    /**
     * The profile that the maps in this field have.
     *
     * @return string
     */
    private function profile(): string {
        global $DB;

        // See is_required().
        $this->field->param1 ??= $DB->get_field('data_fields', 'param1', ['id' => $this->field->id]);
        return self::clamp_profile($this->field->param1);
    }

    /**
     * Store the submitted map value for a record.
     *
     * @param int $recordid The record ID.
     * @param mixed $value The submitted value.
     * @param string $name The sub-field name (unused; single-value field).
     * @return bool
     */
    public function update_content($recordid, $value, $name = '') {
        global $DB;

        $content = new stdClass();
        $content->fieldid = $this->field->id;
        $content->recordid = $recordid;
        $content->content = $this->validated_value($value);

        $oldid = $DB->get_field(
            'data_content',
            'id',
            ['fieldid' => $this->field->id, 'recordid' => $recordid]
        );
        if ($oldid) {
            $content->id = $oldid;
            return $DB->update_record('data_content', $content);
        }
        return (bool)$DB->insert_record('data_content', $content);
    }

    /**
     * Render the search input for this field.
     *
     * mod_data calls this on every field when it builds the advanced search
     * form, and data_field_base does not provide a default. Without it the
     * database activity's browse page dies with "Call to undefined method".
     * What is searched is the text that people have written into their maps, see
     * {@see data_field_vimipad::generate_sql()}.
     *
     * @param string $value The current search value.
     * @return string HTML for the search input.
     */
    public function display_search_field($value = '') {
        $fieldid = (int) $this->field->id;
        return html_writer::label(
            s($this->field->name),
            'f_' . $fieldid,
            true,
            ['class' => 'accesshide']
        ) . html_writer::empty_tag('input', [
            'type' => 'text',
            'class' => 'form-control',
            'size' => 16,
            'id' => 'f_' . $fieldid,
            'name' => 'f_' . $fieldid,
            'value' => $value,
        ]);
    }

    /**
     * Read this field's search value from the request.
     *
     * As it was typed, since a label can contain any character. It is escaped where it is
     * shown and bound where it is searched for.
     *
     * @param array|null $defaults Default values keyed by parameter name.
     * @return string The submitted search term.
     */
    public function parse_search_field($defaults = null) {
        $param = 'f_' . (int) $this->field->id;
        if (empty($defaults[$param])) {
            $defaults = [$param => ''];
        }
        return optional_param($param, $defaults[$param], PARAM_RAW_TRIMMED);
    }

    /**
     * Build the SQL that matches entries against the search term.
     *
     * A map is stored as JSON. Its keys and identifiers are no text of anybody, and JSON has
     * several ways to write one and the same label. So the database only picks the maps that
     * can contain the term, and what people have written in them decides. Which entries
     * somebody may see is up to the query that this becomes a part of.
     *
     * @param string $tablealias Alias of the data_content table.
     * @param string $value The search term.
     * @return array An array of the SQL fragment and its named parameters.
     */
    public function generate_sql($tablealias, $value) {
        static $number = 0;

        $ids = [];
        $term = \core_text::strtolower((string) $value);
        foreach ($this->maps_that_can_contain((string) $value) as $record) {
            foreach (self::map_texts($record->content) as $text) {
                if (str_contains(\core_text::strtolower($text), $term)) {
                    $ids[] = (int) $record->id;
                    break;
                }
            }
        }
        $found = $ids === [] ? '1 = 0' : "{$tablealias}.id IN (" . implode(',', $ids) . ')';
        // Moodle takes a condition without parameters for one about names of people.
        $name = 'df_vimipad_' . ++$number;
        return [" ({$tablealias}.fieldid = :{$name} AND {$found}) ", [$name => (int) $this->field->id]];
    }

    /**
     * The stored maps of this field that can contain a text, and maybe some more.
     *
     * @param string $text The text.
     * @return \moodle_recordset With id and content.
     */
    private function maps_that_can_contain(string $text): \moodle_recordset {
        global $DB;

        // The editor writes characters as they are and PHP often as \\uXXXX, where the search cannot
        // tell upper case from lower case. Maps with such an escape are looked at in any case.
        $patterns = ['\\u'];
        foreach ([JSON_UNESCAPED_UNICODE, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES] as $flags) {
            $patterns[] = substr((string) json_encode($text, $flags | JSON_INVALID_UTF8_SUBSTITUTE), 1, -1);
        }
        $where = [];
        $params = ['fieldid' => $this->field->id];
        foreach (array_unique($patterns) as $number => $pattern) {
            // A backslash is part of the text here. For other letters than those from A to Z it is up to
            // the database whether it knows their other case, so they are left open.
            $pattern = $DB->sql_like_escape(str_replace('\\', '\\\\', $pattern));
            $where[] = $DB->sql_like('content', ":pattern$number", false);
            $params["pattern$number"] = '%' . preg_replace('/[^\x00-\x7F]+/', '%', $pattern) . '%';
        }
        return $DB->get_recordset_select(
            'data_content',
            'fieldid = :fieldid AND (' . implode(' OR ', $where) . ')',
            $params,
            '',
            'id, content'
        );
    }

    /**
     * What people have written in a map: the labels of all elements and the texts of the concepts.
     *
     * @param string|null $json The stored map.
     * @return string[]
     */
    private static function map_texts(?string $json): array {
        $map = json_decode((string) $json, true);
        $texts = [];
        foreach (['nodes', 'relations', 'containers'] as $kind) {
            foreach (is_array($map[$kind] ?? null) ? $map[$kind] : [] as $element) {
                foreach (['label', 'content'] as $key) {
                    if (is_scalar($element[$key] ?? null)) {
                        $texts[] = (string) $element[$key];
                    }
                }
            }
        }
        return $texts;
    }

    /**
     * Render the stored value when browsing entries.
     *
     * @param int $recordid The record ID.
     * @param string $template The list/single template being rendered.
     * @return string HTML fragment.
     */
    public function display_browse_field($recordid, $template) {
        global $DB;

        $content = $DB->get_field(
            'data_content',
            'content',
            ['fieldid' => $this->field->id, 'recordid' => $recordid]
        );
        if ($content === false || trim((string)$content) === '') {
            return '';
        }

        global $PAGE;
        $baseid = 'field_' . $this->field->id . '_r' . (int) $recordid;
        $inputid = $baseid . '_value';
        $containerid = $baseid . '_editor';
        $profile = $this->profile();

        // Read-only browse: no name (not submitted); the editor renders the map.
        $hidden = html_writer::empty_tag('input', [
            'type' => 'hidden',
            'id' => $inputid,
            'value' => (string) $content,
        ]);
        $container = html_writer::tag('div', '', [
            'id' => $containerid,
            'class' => 'datafield_vimipad_editor datafield_vimipad_browse',
            'style' => 'min-height:360px;',
            'data-profile' => $profile,
        ]);
        // No-JS fallback: the plain-text summary.
        $noscript = html_writer::tag(
            'noscript',
            html_writer::div(s(self::map_summary($content)), 'datafield_vimipad_browse')
        );

        $this->preload_editor_strings();
        // A map keeps the form in which it was drawn, also if the field has another one by now.
        $formconfigs = json_encode(\mod_vimipad\profile\profiles::form_configs($profile, (string) $content));
        $PAGE->requires->js_call_amd('datafield_vimipad/field', 'init', [
            $containerid, $inputid, $profile, $formconfigs, true,
        ]);

        return html_writer::div($hidden . $container . $noscript, 'datafield_vimipad');
    }

    /**
     * The field can be exported as text.
     *
     * @return bool
     */
    public function text_export_supported() {
        return true;
    }

    /**
     * Export the raw stored map for a record.
     *
     * @param stdClass $record A record from the {data_content} table.
     * @return string
     */
    public function export_text_value($record) {
        return (string)($record->content ?? '');
    }

    /**
     * Clamp a profile key to one the mod_vimipad public API recognises.
     *
     * @param string|null $profile Requested profile key.
     * @return string A valid profile key (falls back to conceptmap).
     */
    public static function clamp_profile(?string $profile): string {
        $profile = (string)$profile;
        if (
            class_exists('\mod_vimipad\profile\profiles')
                && \mod_vimipad\profile\profiles::exists($profile)
        ) {
            return $profile;
        }
        return 'conceptmap';
    }

    /**
     * The list of diagram profiles offered in the field configuration form.
     *
     * @return array Profile key => human-readable name.
     */
    public static function profile_options(): array {
        $options = [];
        if (class_exists('\mod_vimipad\profile\profiles')) {
            foreach (\mod_vimipad\profile\profiles::all() as $key) {
                $config = \mod_vimipad\profile\profiles::form_config($key);
                $options[$key] = $config['name'] ?? $key;
            }
        }
        if (empty($options)) {
            $options['conceptmap'] = 'conceptmap';
        }
        return $options;
    }

    /**
     * Validate a submitted map against the public ViMi Pad map policy before it
     * is stored. The record form is a plain POST and can be forged, so without
     * this an oversized or structurally broken document (or one from a different
     * diagram profile) would be written straight into {data_content}. An empty
     * value is allowed: it simply means the field was left blank.
     *
     * @param mixed $value The submitted field value.
     * @return string The value to store.
     * @throws moodle_exception When a non-empty value violates the map policy.
     */
    protected function validated_value($value): string {
        $normalised = self::normalise_value($value);
        if ($normalised === '') {
            return '';
        }
        \mod_vimipad\api\value::assert_valid($normalised, $this->profile());
        return $normalised;
    }

    /**
     * Reduce a submitted field value to the plain string that is stored.
     *
     * A web service can send anything. What is no text is written as JSON, so a map that
     * arrives as an object is one, and everything else is refused as no map.
     *
     * @param mixed $value The submitted value (may arrive as a single-element array).
     * @return string The trimmed value.
     */
    protected static function normalise_value($value): string {
        if (is_array($value)) {
            $value = reset($value);
        }
        return trim(is_object($value) || is_array($value) ? (string) json_encode($value) : (string) $value);
    }

    /**
     * A short, plain-text summary of a stored map (node/relation counts).
     *
     * @param string|null $json The stored map JSON.
     * @return string
     */
    public static function map_summary(?string $json): string {
        $decoded = json_decode((string)$json, true);
        if (is_array($decoded)) {
            $nodes = isset($decoded['nodes']) && is_array($decoded['nodes']) ? count($decoded['nodes']) : 0;
            $relations = isset($decoded['relations']) && is_array($decoded['relations'])
                ? count($decoded['relations']) : 0;
            return get_string(
                'mapsummary',
                'datafield_vimipad',
                (object)['nodes' => $nodes, 'relations' => $relations]
            );
        }
        return shorten_text((string)$json, 100);
    }
}
