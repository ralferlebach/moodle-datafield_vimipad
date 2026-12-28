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
 * Japanese language strings for datafield_vimipad.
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
$string['invalidmap'] = 'このフィールドで受け付けられる ViMi Pad マップではありません。何も保存されていません。';
$string['invalidmapimport'] = 'エントリ {$a->entry} がマップなしで追加されました。「{$a->field}」フィールドの値は、このフィールドが受け付けるViMi Padマップではありません。';
$string['mapsummary'] = '{$a->nodes} 個のノードと {$a->relations} 個のリレーションを含むマップ';
$string['noscript'] = 'このフィールドでマップを作成するには JavaScript を有効にする必要があります。';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'ViMi Pad データベースフィールド自体は個人データを保存しません。マップはデータベース活動によってコアが管理するテーブルに保存されます。';
$string['profile'] = 'ダイアグラムプロファイル';
$string['profile_help'] = 'このフィールドの ViMi Pad エントリは、コンセプトマップ・マインドマップ・ツリーなどのダイアグラムプロファイルに制限されます。一覧は ViMi Pad 活動から提供されます。';
$string['profilelocked'] = 'ダイアグラムプロファイルは変更できません。{$a} 件のエントリにすでにマップが含まれており、フィールドと一致しなくなります。先にそれらのエントリを空にするか、希望するプロファイルで新しいフィールドを追加してください。';
