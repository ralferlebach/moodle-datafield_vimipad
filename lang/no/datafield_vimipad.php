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
 * Norwegian Bokmal language strings for datafield_vimipad.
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
$string['invalidmap'] = 'Dette er ikke et ViMi Pad-kart som dette feltet godtar. Ingenting er lagret.';
$string['invalidmapimport'] = 'Oppføringen {$a->entry} er lagt til uten et kart: verdien for feltet «{$a->field}» er ikke et ViMi Pad-kart som dette feltet godtar.';
$string['mapsummary'] = 'Kart med {$a->nodes} node(r) og {$a->relations} relasjon(er)';
$string['noscript'] = 'Dette feltet krever at JavaScript er aktivert for å bygge kartet.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'ViMi Pad-databasefeltet lagrer ikke selv noen personopplysninger. Kartet lagres av databaseaktiviteten i tabeller som eies av kjernen.';
$string['profile'] = 'Diagramprofil';
$string['profile_help'] = 'ViMi Pad-oppføringene i dette feltet er begrenset til en diagramprofil, for eksempel begrepskart, tankekart eller tre. Listen leveres av ViMi Pad-aktiviteten.';
$string['profilelocked'] = 'Diagramprofilen kan ikke endres: {$a} oppføringer inneholder allerede et kart og ville ikke lenger passe til feltet. Tøm disse oppføringene først, eller legg til et nytt felt med ønsket profil.';
