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
 * German language strings for datafield_vimipad.
 *
 * @package    datafield_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['fieldtypelabel'] = 'ViMi Pad';
$string['invalidmap'] = 'Das ist keine ViMi-Pad-Map, die dieses Feld annimmt. Es wurde nichts gespeichert.';
$string['invalidmapimport'] = 'Der Eintrag {$a->entry} wurde ohne Map hinzugefügt: Der Wert für das Feld „{$a->field}“ ist keine ViMi-Pad-Map, die dieses Feld annimmt.';
$string['mapsummary'] = 'Map mit {$a->nodes} Knoten und {$a->relations} Relation(en)';
$string['noscript'] = 'Dieses Feld benötigt aktiviertes JavaScript, um die Map zu erstellen.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'Das ViMi-Pad-Datenbankfeld speichert selbst keine personenbezogenen Daten. Die Map wird von der Datenbank-Aktivität in kerneigenen Tabellen gespeichert.';
$string['profile'] = 'Diagrammprofil';
$string['profile_help'] = 'Das ViMi-Pad-Diagrammprofil, auf das Einträge in diesem Feld eingeschränkt werden, zum Beispiel Concept Map, Mindmap oder Baum. Die Liste stammt aus der ViMi-Pad-Aktivität.';
$string['profilelocked'] = 'Das Diagrammprofil kann nicht geändert werden: {$a} Einträge enthalten bereits eine Map und würden nicht mehr zum Feld passen. Leeren Sie diese Einträge zuerst, oder legen Sie ein neues Feld mit dem gewünschten Profil an.';
