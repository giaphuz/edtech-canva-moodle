<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_edtech\privacy;

use core_privacy\local\metadata\collection;

/**
 * Khai báo dữ liệu cá nhân plugin lưu (bản demo: chỉ khai báo, chưa có xuất/xoá theo yêu cầu GDPR).
 *
 * @package    local_edtech
 * @copyright  2026 CLB EdTech Bách Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\provider {

    /**
     * Mô tả dữ liệu.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        foreach (['local_edtech_state', 'local_edtech_day', 'local_edtech_srs', 'local_edtech_stars', 'local_edtech_points', 'local_edtech_feedback',
                'local_edtech_request', 'local_edtech_aicham'] as $table) {
            $collection->add_database_table($table, ['userid' => 'privacy:metadata:userid'], 'privacy:metadata:' . $table);
        }
        // Ảnh bài nộp được gửi tới Google Gemini để nhận xét (không lưu ảnh trong Moodle).
        $collection->add_external_location_link('gemini', ['image' => 'privacy:metadata:gemini:image'], 'privacy:metadata:gemini');
        return $collection;
    }
}
