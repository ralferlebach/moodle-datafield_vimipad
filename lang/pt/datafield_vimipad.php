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
 * Portuguese language strings for datafield_vimipad.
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
$string['invalidmap'] = 'Este não é um mapa do ViMi Pad que este campo aceite. Nada foi guardado.';
$string['invalidmapimport'] = 'A entrada {$a->entry} foi adicionada sem um mapa: o valor do campo «{$a->field}» não é um mapa do ViMi Pad que este campo aceite.';
$string['mapsummary'] = 'Mapa com {$a->nodes} nó(s) e {$a->relations} relação(ões)';
$string['noscript'] = 'Este campo precisa de JavaScript ativado para construir o mapa.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'O campo de base de dados ViMi Pad não armazena dados pessoais próprios. O mapa é armazenado pela atividade de base de dados em tabelas geridas pelo núcleo.';
$string['profile'] = 'Perfil de diagrama';
$string['profile_help'] = 'As entradas ViMi Pad neste campo estão limitadas a um perfil de diagrama, por exemplo mapa conceptual, mapa mental ou árvore. A lista é fornecida pela atividade ViMi Pad.';
$string['profilelocked'] = 'O perfil de diagrama não pode ser alterado: {$a} entradas já contêm um mapa e deixariam de corresponder ao campo. Esvazie primeiro essas entradas ou adicione um novo campo com o perfil pretendido.';
