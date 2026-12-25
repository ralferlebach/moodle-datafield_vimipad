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
 * Ukrainian language strings for datafield_vimipad.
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
$string['invalidmap'] = 'Це не карта ViMi Pad, яку підтримує це поле. Нічого не було збережено.';
$string['invalidmapimport'] = 'Запис {$a->entry} було додано без карти: значення поля «{$a->field}» не є картою ViMi Pad, яку це поле підтримує.';
$string['mapsummary'] = 'Карта з {$a->nodes} вузол(ами) та {$a->relations} зв’язк(ами)';
$string['noscript'] = 'Для побудови карти в цьому полі потрібно ввімкнути JavaScript.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'Поле бази даних ViMi Pad не зберігає власних персональних даних. Карта зберігається діяльністю «База даних» у таблицях, якими керує ядро.';
$string['profile'] = 'Профіль діаграми';
$string['profile_help'] = 'Записи ViMi Pad у цьому полі обмежені профілем діаграми, наприклад концептуальна карта, ментальна карта або дерево. Список надає діяльність ViMi Pad.';
$string['profilelocked'] = 'Профіль діаграми не можна змінити: {$a} записів уже містять карту й більше не відповідатимуть полю. Спершу очистіть ці записи або додайте нове поле з потрібним профілем.';
