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
 * Korean language strings for datafield_vimipad.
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
$string['invalidmap'] = '이 필드에서 허용하는 ViMi Pad 맵이 아닙니다. 아무것도 저장되지 않았습니다.';
$string['invalidmapimport'] = '항목 {$a->entry}이(가) 맵 없이 추가되었습니다. “{$a->field}” 필드의 값이 이 필드에서 허용하는 ViMi Pad 맵이 아닙니다.';
$string['mapsummary'] = '노드 {$a->nodes}개와 관계 {$a->relations}개가 있는 맵';
$string['noscript'] = '이 필드에서 맵을 작성하려면 JavaScript를 활성화해야 합니다.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'ViMi Pad 데이터베이스 필드 자체는 개인정보를 저장하지 않습니다. 맵은 데이터베이스 활동이 코어가 관리하는 테이블에 저장합니다.';
$string['profile'] = '다이어그램 프로필';
$string['profile_help'] = '이 필드의 ViMi Pad 항목은 개념도, 마인드맵, 트리 등 하나의 다이어그램 프로필로 제한됩니다. 목록은 ViMi Pad 활동에서 제공합니다.';
$string['profilelocked'] = '다이어그램 프로필을 변경할 수 없습니다. 이미 {$a}개의 항목에 맵이 있어 필드와 일치하지 않게 됩니다. 먼저 해당 항목을 비우거나 원하는 프로필로 새 필드를 추가하세요.';
