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
 * Danish language strings for datafield_vimipad.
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
$string['invalidmap'] = 'Dette er ikke et ViMi Pad-kort, som dette felt accepterer. Der er ikke gemt noget.';
$string['invalidmapimport'] = 'Posten {$a->entry} er blevet tilføjet uden et kort: værdien for feltet »{$a->field}« er ikke et ViMi Pad-kort, som dette felt accepterer.';
$string['mapsummary'] = 'Kort med {$a->nodes} knude(r) og {$a->relations} relation(er)';
$string['noscript'] = 'Dette felt kræver, at JavaScript er aktiveret for at bygge kortet.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'ViMi Pad-databasefeltet gemmer ikke selv nogen personoplysninger. Kortet gemmes af databaseaktiviteten i tabeller, der ejes af kernen.';
$string['profile'] = 'Diagramprofil';
$string['profile_help'] = 'ViMi Pad-poster i dette felt er begrænset til en diagramprofil, for eksempel begrebskort, mindmap eller træ. Listen leveres af ViMi Pad-aktiviteten.';
$string['profilelocked'] = 'Diagramprofilen kan ikke ændres: {$a} poster indeholder allerede et kort og ville ikke længere passe til feltet. Tøm disse poster først, eller tilføj et nyt felt med den ønskede profil.';
