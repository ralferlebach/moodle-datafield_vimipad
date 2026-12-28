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
 * English language strings for datafield_vimipad.
 *
 * @package    datafield_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['fieldtypelabel'] = 'ViMi Pad';
$string['invalidmap'] = 'This is not a ViMi Pad map that this field accepts. Nothing has been saved.';
$string['invalidmapimport'] = 'Entry {$a->entry} has been added without a map: the value for the field “{$a->field}” is not a ViMi Pad map that this field accepts.';
$string['mapsummary'] = 'Map with {$a->nodes} node(s) and {$a->relations} relation(s)';
$string['noscript'] = 'This field needs JavaScript enabled to build the map.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'The ViMi Pad database field stores no personal data of its own. The map is stored by the database activity in core-owned tables.';
$string['profile'] = 'Diagram profile';
$string['profile_help'] = 'The ViMi Pad diagram profile entries in this field are constrained to, for example concept map, mind map or tree. The list is provided by the ViMi Pad activity.';
$string['profilelocked'] = 'The diagram profile cannot be changed: {$a} entries already contain a map, and they would no longer match the field. Empty those entries first, or add a new field with the profile you want.';
