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
 * Spanish language strings for datafield_vimipad.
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
$string['invalidmap'] = 'Este no es un mapa de ViMi Pad que admita este campo. No se ha guardado nada.';
$string['invalidmapimport'] = 'Se ha añadido la entrada {$a->entry} sin un mapa: el valor del campo «{$a->field}» no es un mapa de ViMi Pad que este campo admita.';
$string['mapsummary'] = 'Mapa con {$a->nodes} nodo(s) y {$a->relations} relación(es)';
$string['noscript'] = 'Este campo necesita JavaScript activado para construir el mapa.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'El campo de base de datos ViMi Pad no almacena datos personales propios. El mapa lo almacena la actividad de base de datos en tablas gestionadas por el núcleo.';
$string['profile'] = 'Perfil de diagrama';
$string['profile_help'] = 'Las entradas de ViMi Pad en este campo se limitan a un perfil de diagrama, por ejemplo mapa conceptual, mapa mental o árbol. La lista la proporciona la actividad ViMi Pad.';
$string['profilelocked'] = 'El perfil de diagrama no se puede cambiar: {$a} entradas ya contienen un mapa y dejarían de coincidir con el campo. Vacía primero esas entradas o añade un nuevo campo con el perfil que desees.';
