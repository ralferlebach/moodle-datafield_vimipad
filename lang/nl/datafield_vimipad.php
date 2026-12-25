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
 * Dutch language strings for datafield_vimipad.
 *
 * Machine-drafted starter translation for functional and RTL/CJK testing.
 * Not a certified translation; refine via AMOS. English is the source of truth.
 *
 * @package    datafield_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['fieldtypelabel'] = 'ViMi Pad';
$string['invalidmap'] = 'Dit is geen ViMi Pad-kaart die dit veld accepteert. Er is niets opgeslagen.';
$string['invalidmapimport'] = 'Item {$a->entry} is toegevoegd zonder kaart: de waarde voor het veld “{$a->field}” is geen ViMi Pad-kaart die dit veld accepteert.';
$string['mapsummary'] = 'Kaart met {$a->nodes} knoop(en) en {$a->relations} relatie(s)';
$string['noscript'] = 'Dit veld heeft JavaScript nodig om de kaart te bouwen.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'Het ViMi Pad-databaseveld slaat zelf geen persoonsgegevens op. De kaart wordt door de database-activiteit opgeslagen in tabellen die door de kern worden beheerd.';
$string['profile'] = 'Diagramprofiel';
$string['profile_help'] = 'De ViMi Pad-vermeldingen in dit veld zijn beperkt tot een diagramprofiel, bijvoorbeeld conceptmap, mindmap of boom. De lijst wordt geleverd door de ViMi Pad-activiteit.';
$string['profilelocked'] = 'Het diagramprofiel kan niet worden gewijzigd: {$a} vermeldingen bevatten al een kaart en zouden niet meer bij het veld passen. Maak die vermeldingen eerst leeg of voeg een nieuw veld toe met het gewenste profiel.';
