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
 * Arabic language strings for datafield_vimipad.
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
$string['invalidmap'] = 'هذه ليست خريطة ViMi Pad التي يقبلها هذا الحقل. لم يتم حفظ أي شيء.';
$string['invalidmapimport'] = 'تمت إضافة الإدخال {$a->entry} بدون خريطة: القيمة الخاصة بالحقل «{$a->field}» ليست خريطة ViMi Pad من النوع الذي يقبله هذا الحقل.';
$string['mapsummary'] = 'خريطة تحتوي على {$a->nodes} عقدة و {$a->relations} علاقة';
$string['noscript'] = 'يتطلب هذا الحقل تفعيل جافاسكربت لإنشاء الخريطة.';
$string['pluginname'] = 'ViMi Pad';
$string['privacy:metadata'] = 'لا يخزّن حقل قاعدة بيانات ViMi Pad أي بيانات شخصية خاصة به. تُخزَّن الخريطة بواسطة نشاط قاعدة البيانات في جداول تديرها النواة.';
$string['profile'] = 'ملف تعريف المخطط';
$string['profile_help'] = 'تقتصر مُدخلات ViMi Pad في هذا الحقل على ملف تعريف مخطط، مثل الخريطة المفاهيمية أو الخريطة الذهنية أو الشجرة. تُوفَّر القائمة من نشاط ViMi Pad.';
$string['profilelocked'] = 'لا يمكن تغيير ملف تعريف المخطط: تحتوي {$a} مُدخلات بالفعل على خريطة ولن تعود مطابقة للحقل. أفرِغ تلك المُدخلات أولاً، أو أضف حقلاً جديداً بالملف التعريفي الذي تريده.';
