<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Hàm gọi lại của local_edtech.
 *
 * @package    local_edtech
 * @copyright  2026 CLB EdTech Bách Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Thêm liên kết "Thành tích khoá Canva" vào trang hồ sơ Moodle.
 *
 * @param \core_user\output\myprofile\tree $tree
 * @param stdClass $user
 * @param bool $iscurrentuser
 * @param stdClass|null $course
 */
function local_edtech_myprofile_navigation(\core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course) {
    if (!$iscurrentuser && !has_capability('local/edtech:viewallboards', context_course::instance(\local_edtech\local\util::courseid()))) {
        return;
    }
    $url = new moodle_url('/local/edtech/profile.php', ['id' => $user->id]);
    $node = new \core_user\output\myprofile\node('miscellaneous', 'edtechprofile', 'Thành tích khoá Canva (chuỗi, sao, huy hiệu)', null, $url);
    $tree->add_node($node);
}

/**
 * Thêm "Bảng xếp hạng" và "Lời thoại video" vào menu của khoá chính.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_edtech_extend_navigation_course($navigation, $course, $context) {
    global $DB;
    // Đơn vào khoá: admin và giáo viên của khoá (khoá có nhận đơn).
    if ($DB->record_exists('local_edtech_coursecfg', ['courseid' => $course->id])
            && \local_edtech\local\requests::can_approve((int) $course->id)) {
        $navigation->add('Đơn vào khoá', new moodle_url('/local/edtech/requests.php', ['courseid' => $course->id]),
            navigation_node::TYPE_CUSTOM, null, 'edtechrequests', new pix_icon('i/enrolusers', ''));
    }
    if ((int) $course->id !== \local_edtech\local\util::courseid()) {
        return;
    }
    $navigation->add('Hiệu suất học', new moodle_url('/local/edtech/hieusuat.php'), navigation_node::TYPE_CUSTOM, null,
        'edtechperf', new pix_icon('i/stats', ''));
    $navigation->add('Bảng xếp hạng', new moodle_url('/local/edtech/leaderboard.php'), navigation_node::TYPE_CUSTOM, null, 'edtechboard',
        new pix_icon('i/report', ''));
    if (get_config('local_edtech', 'aienabled')) {
        $navigation->add('AI nhận xét bài nộp', new moodle_url('/local/edtech/aicham.php'), navigation_node::TYPE_CUSTOM, null,
            'edtechaicham', new pix_icon('i/grades', ''));
    }
    if (has_capability('local/edtech:viewallboards', $context)) {
        $navigation->add('Lời thoại video', new moodle_url('/local/edtech/transcripts.php'), navigation_node::TYPE_CUSTOM, null,
            'edtechtranscripts', new pix_icon('i/edit', ''));
    }
}

/**
 * Tuỳ chọn người dùng được phép đặt qua AJAX.
 *
 * @return array
 */
function local_edtech_user_preferences(): array {
    return [
        'local_edtech_toasts' => [
            'type' => PARAM_RAW,
            'null' => NULL_ALLOWED,
            'default' => '[]',
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
    ];
}
