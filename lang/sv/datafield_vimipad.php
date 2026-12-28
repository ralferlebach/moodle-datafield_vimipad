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
 * Swedish language strings for datafield_vimipad.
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
$string['invalidmap'] = 'Det här är inte en ViMi Pad-karta som detta fält accepterar. Ingenting har sparats.';
$string['invalidmapimport'] = 'Posten {$a->entry} har lagts till utan en karta: värdet för fältet ”{$a->field}” är inte en ViMi Pad-karta som detta fält accepterar.';
$string['mapsummary'] = 'Karta med {$a->nodes} nod(er) och {$a->relations} relation(er)';
$string['noscript'] = 'Det här fältet kräver att JavaScript är aktiverat för att bygga kartan.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'ViMi Pad-databasfältet lagrar inga egna personuppgifter. Kartan lagras av databasaktiviteten i tabeller som ägs av kärnan.';
$string['profile'] = 'Diagramprofil';
$string['profile_help'] = 'ViMi Pad-posterna i det här fältet är begränsade till en diagramprofil, till exempel begreppskarta, tankekarta eller träd. Listan tillhandahålls av ViMi Pad-aktiviteten.';
$string['profilelocked'] = 'Diagramprofilen kan inte ändras: {$a} poster innehåller redan en karta och skulle inte längre passa fältet. Töm de posterna först, eller lägg till ett nytt fält med önskad profil.';
