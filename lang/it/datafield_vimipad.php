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
 * Italian language strings for datafield_vimipad.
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
$string['invalidmap'] = 'Questa non è una mappa ViMi Pad compatibile con questo campo. Non è stato salvato nulla.';
$string['invalidmapimport'] = 'È stata aggiunta la voce {$a->entry} senza una mappa: il valore del campo “{$a->field}” non è una mappa ViMi Pad compatibile con questo campo.';
$string['mapsummary'] = 'Mappa con {$a->nodes} nodo/i e {$a->relations} relazione/i';
$string['noscript'] = 'Questo campo richiede JavaScript abilitato per costruire la mappa.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'Il campo del database ViMi Pad non memorizza dati personali propri. La mappa è memorizzata dall’attività database in tabelle gestite dal core.';
$string['profile'] = 'Profilo del diagramma';
$string['profile_help'] = 'Le voci ViMi Pad in questo campo sono limitate a un profilo di diagramma, ad esempio mappa concettuale, mappa mentale o albero. L’elenco è fornito dall’attività ViMi Pad.';
$string['profilelocked'] = 'Il profilo del diagramma non può essere modificato: {$a} voci contengono già una mappa e non corrisponderebbero più al campo. Svuota prima quelle voci oppure aggiungi un nuovo campo con il profilo desiderato.';
