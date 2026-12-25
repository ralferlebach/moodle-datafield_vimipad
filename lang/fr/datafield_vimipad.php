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
 * French language strings for datafield_vimipad.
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
$string['invalidmap'] = 'Ce n’est pas une carte ViMi Pad acceptée par ce champ. Rien n’a été enregistré.';
$string['invalidmapimport'] = 'L’entrée {$a->entry} a été ajoutée sans carte : la valeur du champ « {$a->field} » n’est pas une carte ViMi Pad acceptée par ce champ.';
$string['mapsummary'] = 'Carte avec {$a->nodes} nœud(s) et {$a->relations} relation(s)';
$string['noscript'] = 'Ce champ nécessite l’activation de JavaScript pour construire la carte.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'Le champ de base de données ViMi Pad ne stocke lui-même aucune donnée personnelle. La carte est enregistrée par l’activité base de données dans des tables gérées par le noyau.';
$string['profile'] = 'Profil de diagramme';
$string['profile_help'] = 'Les entrées ViMi Pad de ce champ sont limitées à un profil de diagramme, par exemple carte conceptuelle, carte mentale ou arbre. La liste est fournie par l’activité ViMi Pad.';
$string['profilelocked'] = 'Le profil de diagramme ne peut pas être modifié : {$a} entrées contiennent déjà une carte et ne correspondraient plus au champ. Videz d’abord ces entrées ou ajoutez un nouveau champ avec le profil souhaité.';
