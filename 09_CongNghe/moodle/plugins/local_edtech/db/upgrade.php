<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Nâng cấp CSDL của local_edtech.
 *
 * @package    local_edtech
 * @copyright  2026 CLB EdTech Bách Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Nâng cấp.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_edtech_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026120500) {
        // Bảng mã "Giữ tôi đăng nhập".
        $table = new xmldb_table('local_edtech_remember');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('tokenhash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('expires', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('usertoken', XMLDB_INDEX_NOTUNIQUE, ['userid', 'tokenhash']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026120500, 'local', 'edtech');
    }

    if ($oldversion < 2026120509) {
        // Xác nhận Gmail: trường hồ sơ ẩn, tài khoản cũ coi như đã xác nhận, chứng nhận chỉ mở khi đã xác nhận.
        \local_edtech\local\verify::ensure_field();
        \local_edtech\local\verify::backfill();
        $courseid = \local_edtech\local\util::courseid();
        if ($DB->record_exists('course', ['id' => $courseid])) {
            \local_edtech\local\verify::gate_certificates($courseid);
        }
        upgrade_plugin_savepoint(true, 2026120509, 'local', 'edtech');
    }

    if ($oldversion < 2026120514) {
        // Đơn xin vào khoá + cài đặt nhận đơn của từng khoá.
        $table = new xmldb_table('local_edtech_request');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('source', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, '');
        $table->add_field('note', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('decidedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('reason', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('coursestatus', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'status']);
        $table->add_index('usercourse', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_edtech_coursecfg');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('incatalog', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('acceptrequests', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timeopen', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeclose', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('maxstudents', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('isdemo', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('courseid', XMLDB_INDEX_UNIQUE, ['courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Khoá chính nhận đơn; tắt tự ghi danh để học viên mới không vào thẳng được nữa (học viên cũ giữ nguyên).
        $courseid = \local_edtech\local\util::courseid();
        if ($DB->record_exists('course', ['id' => $courseid])) {
            \local_edtech\local\requests::save_config($courseid, ['incatalog' => 1, 'acceptrequests' => 1]);
            $DB->set_field('enrol', 'status', ENROL_INSTANCE_DISABLED, ['courseid' => $courseid, 'enrol' => 'self']);
        }
        upgrade_plugin_savepoint(true, 2026120514, 'local', 'edtech');
    }

    if ($oldversion < 2026120600) {
        // Sổ điểm cho bảng xếp hạng tháng (một bảng chung thay cho bảng theo lộ trình).
        $table = new xmldb_table('local_edtech_points');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('reason', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('refid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('points', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('userreasonref', XMLDB_INDEX_UNIQUE, ['userid', 'reason', 'refid']);
        $table->add_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        \local_edtech\local\points::backfill();
        upgrade_plugin_savepoint(true, 2026120600, 'local', 'edtech');
    }

    if ($oldversion < 2026120601) {
        // Câu video trả lời sai từng được cộng sao (video tương tác ghi đủ XP kể cả khi sai): gỡ lại.
        $n = \local_edtech\local\stars::revoke_wrong();
        mtrace("local_edtech: gỡ $n lần cộng sao nhầm cho câu video trả lời sai.");
        upgrade_plugin_savepoint(true, 2026120601, 'local', 'edtech');
    }

    if ($oldversion < 2026120603) {
        // Ôn tập nhanh không còn tính điểm xếp hạng / cấp độ: gỡ điểm ôn tập đã cộng.
        $DB->delete_records('local_edtech_points', ['reason' => 'srs']);
        unset_config('ptssrs', 'local_edtech');
        upgrade_plugin_savepoint(true, 2026120603, 'local', 'edtech');
    }

    if ($oldversion < 2026120604) {
        // Cân bằng lại XP: ngày học 10 -> 5, bài 20 -> 50, thêm XP huy hiệu vàng / hoàn thành khoá / xuất sắc; tính lại XP cũ.
        foreach (['ptsday' => 5, 'ptslesson' => 50, 'ptsmodule' => 50, 'ptscourse' => 100, 'ptsbest' => 100,
                'srsstar' => 1, 'srsstarmax' => 10] as $name => $value) {
            set_config($name, $value, 'local_edtech');
        }
        \local_edtech\local\points::rescale();
        upgrade_plugin_savepoint(true, 2026120604, 'local', 'edtech');
    }

    if ($oldversion < 2026120605) {
        // Đổi lộ trình: có hiệu lực từ hôm sau, 7 ngày đổi một lần.
        $table = new xmldb_table('local_edtech_state');
        foreach ([
            new xmldb_field('nextpath', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'path'),
            new xmldb_field('nextpathday', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'nextpath'),
            new xmldb_field('pathchanged', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'nextpathday'),
        ] as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        // Chữ của lựa chọn "Không giới hạn": lộ trình Tự do giờ cần học đủ 5 phút.
        $DB->set_field_select('choice_options', 'text', 'Tự do · học ít nhất 5 phút mỗi ngày (giữ chuỗi từ 5 phút)',
            $DB->sql_like('text', '?'), ['Không giới hạn%']);
        upgrade_plugin_savepoint(true, 2026120605, 'local', 'edtech');
    }
    if ($oldversion < 2026120606) {
        // Cách duyệt đơn vào khoá: duyệt tay / tự duyệt / tự duyệt theo mã lớp; bảng mã lớp; cột mã trong đơn.
        $table = new xmldb_table('local_edtech_coursecfg');
        $field = new xmldb_field('approvalmode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'manual', 'isdemo');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('local_edtech_request');
        $field = new xmldb_field('code', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, '', 'note');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('auto', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'decidedby');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('local_edtech_regcode');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('code', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
            $table->add_field('label', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, '');
            $table->add_field('maxuses', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('disabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('coursecode', XMLDB_INDEX_UNIQUE, ['courseid', 'code']);
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026120606, 'local', 'edtech');
    }
    if ($oldversion < 2026121401) {
        // AI nhận xét bài nộp (Gemini): bảng lưu kết quả để giới hạn số lần chấm và cho giáo viên xem lại.
        $table = new xmldb_table('local_edtech_aicham');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('kind', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('score', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('needsreview', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('model', XMLDB_TYPE_CHAR, '60', null, XMLDB_NOTNULL, null, null);
            $table->add_field('result', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_index('usertime', XMLDB_INDEX_NOTUNIQUE, ['userid', 'timecreated']);
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026121401, 'local', 'edtech');
    }
    return true;
}
