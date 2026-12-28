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
 * Chinese (Traditional) language strings for datafield_vimipad.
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
$string['invalidmap'] = '這不是此欄位接受的 ViMi Pad 圖。未儲存任何內容。';
$string['invalidmapimport'] = '條目 {$a->entry} 已新增，但沒有圖：欄位「{$a->field}」的值不是此欄位接受的 ViMi Pad 圖。';
$string['mapsummary'] = '包含 {$a->nodes} 個節點和 {$a->relations} 個關係的圖';
$string['noscript'] = '此欄位需要啟用 JavaScript 才能建立圖。';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'ViMi Pad 資料庫欄位本身不儲存任何個人資料。圖由「資料庫」活動儲存在核心管理的資料表中。';
$string['profile'] = '圖示設定檔';
$string['profile_help'] = '此欄位中的 ViMi Pad 項目僅限於某種圖示設定檔，例如概念圖、心智圖或樹狀圖。該清單由 ViMi Pad 活動提供。';
$string['profilelocked'] = '無法變更圖示設定檔：已有 {$a} 個項目包含圖，變更後將不再與該欄位相符。請先清空這些項目，或以所需的設定檔新增欄位。';
