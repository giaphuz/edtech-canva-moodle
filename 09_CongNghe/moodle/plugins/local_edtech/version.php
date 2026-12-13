<?php
// This file is part of the EdTech Canva course plugins for Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * local_edtech: trải nghiệm học riêng cho khoá Canva (ếch Tếch, chuỗi ngày học, sao, thẻ bảo vệ,
 * ôn tập kiểu Anki, bảng xếp hạng theo lộ trình, góp ý, đăng ký theo vai trò, lời thoại video).
 *
 * @package    local_edtech
 * @copyright  2026 CLB EdTech Bách Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_edtech';
$plugin->version   = 2026121401;
$plugin->requires  = 2024100700; // Moodle 4.5 trở lên (dùng Hooks API).
$plugin->maturity  = MATURITY_BETA;
$plugin->release   = '0.1 (demo hết Module 0)';
