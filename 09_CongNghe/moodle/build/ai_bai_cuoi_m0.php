<?php
// Thêm "AI nhận xét sản phẩm Module 0" làm bài cuối Module 0 (sau trò chơi, trước chứng nhận) và đưa vào điều kiện nhận chứng nhận.
// Bài tính là xong khi AI đã nhận xét một ảnh thiết kế của học viên (điểm bao nhiêu cũng được; xem local/edtech/aicham.php).
// Các điều kiện chứng nhận đang có (hai bài 0.1, 0.2 và "đã xác nhận Gmail") được giữ nguyên, chỉ thêm bài AI.
// Chỉ làm khi AI đã bật và có khoá, để không khoá mất chứng nhận trên máy chưa có khoá.
// Chạy SAU build_course.php (script đó đặt lại điều kiện chứng nhận). Chạy lại bao nhiêu lần cũng được.
//   C:\wamp64\bin\php\php8.3.28\php.exe -d max_input_vars=5000 09_CongNghe\moodle\build\ai_bai_cuoi_m0.php

define('CLI_SCRIPT', true);
require((getenv('MOODLE_DIR') ?: 'C:/wamp64/www/moodle') . '/config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/resourcelib.php');
\core\session\manager::set_user(get_admin());

if (!get_config('local_edtech', 'aienabled') || (string) get_config('local_edtech', 'geminikey') === '') {
    exit("Bỏ qua: AI chưa bật hoặc chưa có khoá Gemini.\n");
}

$courseid = (int) $DB->get_field('course', 'id', ['shortname' => 'CANVA-EDTECH-01'], MUST_EXIST);
$find = fn(string $idn) => $DB->get_record('course_modules', ['course' => $courseid, 'idnumber' => $idn, 'deletioninprogress' => 0]);
$game = $find('edtech_game_m0');
$a02 = $find('A0.2');
$cert = $find('edtech_cert_m0');
if (!$game || !$a02 || !$cert || empty($cert->availability)) {
    exit("LỖI: chưa dựng Module 0 (chạy build_course.php trước).\n");
}
$section = $DB->get_record('course_sections', ['id' => $game->section], '*', MUST_EXIST);

$ai = $find('edtech_ai_m0');
if (!$ai) {
    $mi = create_module((object) [
        'modulename' => 'url', 'course' => $courseid, 'section' => $section->section, 'visible' => 1,
        'name' => 'AI nhận xét sản phẩm Module 0',
        'introeditor' => ['text' => '<p>Bài cuối của Module 0: tải ảnh một sản phẩm bạn vừa làm, AI chỉ ra chỗ nên sửa.</p>',
            'format' => FORMAT_HTML, 'itemid' => file_get_unused_draft_itemid()],
        'externalurl' => (new moodle_url('/local/edtech/aicham.php', ['kind' => 'tkdv']))->out(false),
        'display' => RESOURCELIB_DISPLAY_OPEN, 'printintro' => 0,
        'completion' => COMPLETION_TRACKING_MANUAL, 'cmidnumber' => 'edtech_ai_m0',
    ]);
    $ai = $DB->get_record('course_modules', ['id' => $mi->coursemodule], '*', MUST_EXIST);
}
$DB->set_field('course_modules', 'availability', json_encode(['op' => '&',
    'c' => [['type' => 'completion', 'cm' => (int) $a02->id, 'e' => 1]], 'showc' => [true]]), ['id' => $ai->id]);

$actions = \core_courseformat\formatactions::cm($courseid);
$actions->move_end_section((int) $ai->id, (int) $section->id);
$actions->move_end_section((int) $cert->id, (int) $section->id);

// Chứng nhận: thêm điều kiện "xong bài AI" vào các điều kiện đang có.
$tree = json_decode($cert->availability, true);
$has = array_filter($tree['c'], fn($c) => ($c['type'] ?? '') === 'completion' && (int) ($c['cm'] ?? 0) === (int) $ai->id);
if (!$has) {
    $tree['c'][] = ['type' => 'completion', 'cm' => (int) $ai->id, 'e' => 1];
    $tree['showc'][] = true;
    $DB->set_field('course_modules', 'availability', json_encode($tree), ['id' => $cert->id]);
}
$DB->set_field('customcert', 'intro', '<p><span class="edtech-demo">BẢN DEMO</span> Chứng nhận được cấp khi bạn hoàn thành Module 0 '
    . '(hai bài 0.1, 0.2), nhờ AI nhận xét một sản phẩm và đã xác nhận Gmail. Hệ thống gửi bản PDF qua email và bạn tải được ở đây. '
    . 'Bản chính thức sau này: chứng nhận cấp khi xong cả khoá học.</p>', ['id' => $cert->instance]);
$DB->set_field('course_sections', 'summary', '<div class="edtech-doc edtech-doc--compact"><p>Hai bài nền tảng: <b>0.1 Thao tác nền</b> và '
    . '<b>0.2 Bốn nguyên tắc nhìn</b>, cuối module nhờ <b>AI nhận xét một sản phẩm</b>. Xong cả hai bài nhận <b>huy hiệu vàng Module 0</b>; '
    . 'thêm lời nhận xét của AI thì nhận <b>chứng nhận Module 0 (bản demo)</b>.</p></div>', ['id' => $section->id]);
rebuild_course_cache($courseid, true);
echo "XONG: bài AI (cm {$ai->id}) nằm trước chứng nhận.\n";
