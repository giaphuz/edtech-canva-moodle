<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * AI nhận xét bài nộp (Gemini). Học viên tải ảnh xuất từ Canva, nhận điểm tham khảo và gợi ý sửa.
 * Điểm này không vào sổ điểm; điểm chính thức do người chấm quyết định.
 *
 * @package    local_edtech
 * @copyright  2026 CLB EdTech Bách Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_edtech\local\aicham;
use local_edtech\local\util;

require_once(__DIR__ . '/../../config.php');

require_login(null, false);
if (isguestuser()) {
    redirect(new moodle_url('/login/index.php'));
}
$courseid = util::courseid();
$context = context_course::instance($courseid);
if (!is_enrolled($context, $USER, '', true) && !has_capability('local/edtech:viewallboards', $context)) {
    throw new \moodle_exception('Bạn cần là học viên của khoá để dùng trang này.', 'local_edtech');
}

$PAGE->set_url(new moodle_url('/local/edtech/aicham.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_course(get_course($courseid));
$PAGE->set_title('AI nhận xét bài nộp');
$PAGE->set_heading(format_string(get_course($courseid)->fullname));

$enabled = (bool) get_config('local_edtech', 'aienabled') && (string) get_config('local_edtech', 'geminikey') !== '';
$kinds = aicham::kinds();
$kindshort = ['tkdv' => 'Poster Module 0', 'module' => 'Sản phẩm Module 1 đến 3', 'final' => 'Infographic cuối khoá'];
$kind = optional_param('kind', 'tkdv', PARAM_ALPHA);
if (!isset($kinds[$kind])) {
    $kind = 'tkdv';
}
$peruser = (int) get_config('local_edtech', 'aiperuser');
$unlimited = is_siteadmin();   // Quản trị viên không bị giới hạn lượt.
$left = $unlimited ? 0 : max(0, $peruser - aicham::count_recent((int) $USER->id));
// Loại bài nào đang mở: bài tự kiểm tra luôn mở; Module 1 đến 3 và thử thách cuối khoá mở khi học viên vào được bài đầu tiên của phần đó
// (khoá tuần tự của Moodle quyết định). Cài đặt "mở hết" tạm thời bỏ qua việc khoá này.
$opened = ['tkdv' => true, 'module' => true, 'final' => true];
$unlockall = get_config('local_edtech', 'aiunlockall');   // Chưa lưu cài đặt lần nào thì coi như bật (tạm mở hết).
if ($unlockall !== false && !(int) $unlockall && !$unlimited) {
    $gate = ['module' => 'A1.1', 'final' => 'FINAL'];
    $mi = get_fast_modinfo(get_course($courseid), $USER->id);
    foreach ($gate as $k => $idn) {
        $opened[$k] = false;
        foreach ($mi->get_cms() as $cm) {
            if ($cm->idnumber === $idn && $cm->uservisible) {
                $opened[$k] = true;
                break;
            }
        }
    }
}
$lockhint = ['module' => 'Mở khi bạn học tới Module 1', 'final' => 'Mở khi bạn học tới thử thách cuối khoá'];
if (!$opened[$kind]) {
    $kind = 'tkdv';
}
/** Bỏ tiền tố "local_edtech/" mà Moodle tự ghép vào thông báo lỗi. */
$clean = fn(string $m): string => preg_replace('~^local_edtech/~', '', $m);

// Mục "AI nhận xét sản phẩm Module 0" trong khoá (nếu đã dựng bằng build/ai_bai_cuoi_m0.php).
$aicm = $DB->get_record('course_modules', ['course' => $courseid, 'idnumber' => 'edtech_ai_m0', 'deletioninprogress' => 0], 'id');

// ---- Chấm bài (trả JSON cho trình duyệt; trang không tải lại nên có trạng thái chờ) ----
if (optional_param('ajax', 0, PARAM_BOOL)) {
    $out = function (array $a): void {
        @header('Content-Type: application/json; charset=utf-8');
        echo json_encode($a, JSON_UNESCAPED_UNICODE);
        exit;
    };
    try {
        if (!$enabled) {
            throw new \moodle_exception('Tính năng AI nhận xét chưa được bật.', 'local_edtech');
        }
        require_sesskey();
        if (!$opened[$kind]) {
            throw new \moodle_exception('Loại bài này chưa mở: ' . ($lockhint[$kind] ?? '') . '.', 'local_edtech');
        }
        if (!optional_param('consent', 0, PARAM_BOOL)) {
            throw new \moodle_exception('Bạn cần tích ô đồng ý gửi ảnh tới Google Gemini.', 'local_edtech');
        }
        $perday = (int) get_config('local_edtech', 'aiperday');
        if (!$unlimited && $peruser > 0 && aicham::count_recent((int) $USER->id) >= $peruser) {
            throw new \moodle_exception('Bạn đã dùng hết ' . $peruser . ' lượt nhận xét trong 24 giờ. Hãy sửa bài rồi thử lại vào ngày mai, hoặc nhờ giáo viên chấm.', 'local_edtech');
        }
        if (!$unlimited && $perday > 0 && aicham::count_recent() >= $perday) {
            throw new \moodle_exception('Hôm nay AI đã nhận xét đủ số bài cho phép. Hãy quay lại sau hoặc nhờ giáo viên chấm.', 'local_edtech');
        }
        $path = $_FILES['image']['tmp_name'] ?? '';
        if (empty($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($path)) {
            throw new \moodle_exception('Chưa chọn ảnh, hoặc ảnh tải lên không thành công (tối đa 4 MB).', 'local_edtech');
        }
        $bytes = file_get_contents($path);
        $model = (string) (get_config('local_edtech', 'geminimodel') ?: 'gemini-3.8-flash');
        // Giữ chỗ trước để hai lần gửi đồng thời không vượt giới hạn; cập nhật sau khi có kết quả.
        $rec = (object) ['userid' => $USER->id, 'kind' => $kind, 'score' => 0, 'needsreview' => 1, 'model' => $model,
            'result' => null, 'timecreated' => time()];
        $rec->id = $DB->insert_record('local_edtech_aicham', $rec);
        try {
            $result = aicham::grade($kind, $bytes, (string) get_config('local_edtech', 'geminikey'), $model);
        } catch (\Throwable $e) {
            if (!aicham::$answered) {
                $DB->delete_records('local_edtech_aicham', ['id' => $rec->id]); // Chưa gọi được Gemini (mạng, quá tải): không tính lượt.
            } else {
                $rec->needsreview = 1; // Gemini đã trả lời nhưng kết quả hỏng: lượt vẫn tính để không bị lợi dụng gửi liên tục.
                $DB->update_record('local_edtech_aicham', $rec);
            }
            throw $e;
        }
        $rec->score = $result['score'];
        $rec->needsreview = (int) $result['needsreview'];
        $rec->result = json_encode($result, JSON_UNESCAPED_UNICODE);
        $DB->update_record('local_edtech_aicham', $rec);
        // Bài cuối Module 0: AI đã nhận xét một ảnh thiết kế thì đánh dấu xong (điểm bao nhiêu cũng được).
        if ($kind === 'tkdv' && !empty($result['isdesign']) && $aicm) {
            require_once($CFG->libdir . '/completionlib.php');
            $completion = new \completion_info(get_course($courseid));
            $cminfo = get_fast_modinfo($courseid, $USER->id)->get_cm($aicm->id);
            if ($completion->is_enabled($cminfo) == COMPLETION_TRACKING_MANUAL) {
                $completion->update_state($cminfo, COMPLETION_COMPLETE, $USER->id);
            }
        }
        $out(['ok' => true, 'result' => $result, 'kind' => $kindshort[$kind] ?? $kind,
            'left' => $unlimited ? 0 : max(0, $peruser - aicham::count_recent((int) $USER->id))]);
    } catch (\Throwable $e) {
        $out(['ok' => false, 'error' => $clean($e->getMessage())]);
    }
}

$PAGE->requires->css(new moodle_url('/local/edtech/aicham.css', ['v' => @filemtime(__DIR__ . '/aicham.css')]));
echo $OUTPUT->header();
echo html_writer::start_div('edtech-page ai-page');
echo html_writer::tag('h2', 'AI nhận xét bài nộp');
echo html_writer::tag('p', 'Tải ảnh bài làm xuất từ Canva, AI nhận xét theo bảng tiêu chí và chỉ ra chỗ cần sửa ngay trên ảnh. '
    . 'Đây chỉ là gợi ý để bạn tự sửa: điểm AI không thay điểm của người chấm và không vào sổ điểm.', ['class' => 'edtech-muted']);

$certcm = $aicm ? $DB->get_record('course_modules', ['course' => $courseid, 'idnumber' => 'edtech_cert_m0', 'deletioninprogress' => 0], 'id') : null;
if ($certcm && $kind === 'tkdv') {
    echo html_writer::div('<div><b>Bài cuối của Module 0.</b> Gửi một ảnh sản phẩm của bạn để AI nhận xét (điểm nào cũng được), '
        . 'đọc góp ý xong thì ' . html_writer::link(new moodle_url('/mod/customcert/view.php', ['id' => $certcm->id]), 'nhận chứng nhận Module 0 →')
        . '.</div>', 'alert alert-info');
}

if (!$enabled) {
    echo $OUTPUT->notification('Tính năng AI nhận xét chưa được bật. Hãy nhờ quản trị viên bật trong Quản trị › Plugin › Khoá Canva.', 'info');
} else {
    $cfg = ['url' => $PAGE->url->out(false), 'sesskey' => sesskey(), 'left' => $left, 'peruser' => $unlimited ? 0 : $peruser, 'unlimited' => $unlimited];
    echo html_writer::start_tag('form', ['id' => 'ai-form', 'class' => 'ai-card', 'method' => 'post', 'enctype' => 'multipart/form-data',
        'novalidate' => 'novalidate']);
    echo html_writer::tag('h3', '1. Chọn loại bài', ['class' => 'ai-h']);
    echo '<div class="ai-kinds" role="radiogroup">';
    foreach ($kindshort as $k => $label) {
        $ok = $opened[$k];
        echo '<label class="ai-chip' . ($ok ? '' : ' is-lock') . '"' . ($ok ? '' : ' title="' . s($lockhint[$k]) . '"') . '><input type="radio" name="kind" value="' . $k . '"'
            . ($k === $kind ? ' checked' : '') . ($ok ? '' : ' disabled') . '><span>' . ($ok ? '' : '🔒 ') . s($label) . '</span></label>';
    }
    echo '</div>';
    echo html_writer::tag('h3', '2. Tải ảnh lên', ['class' => 'ai-h']);
    echo '<label class="ai-drop" id="ai-drop" for="ai-file"><input type="file" id="ai-file" accept="image/png,image/jpeg,image/webp">'
        . '<span class="ai-drop__empty"><b>Bấm để chọn ảnh</b> hoặc kéo thả vào đây<small>PNG, JPG hoặc WebP, tối đa 4 MB, cạnh ngắn từ 400px</small></span>'
        . '<img id="ai-thumb" alt="Ảnh bạn đã chọn" hidden></label>';
    echo '<label class="ai-consent"><input type="checkbox" id="ai-consent"> <span>Tôi hiểu ảnh này sẽ được gửi tới Google Gemini (gói miễn phí). '
        . 'Google có thể dùng nội dung gửi qua gói này để cải thiện sản phẩm. Tôi không gửi ảnh có thông tin cá nhân hay bí mật (tên, email, số điện thoại, CCCD).</span></label>';
    echo '<div class="ai-actions"><button type="submit" class="ea-btn" id="ai-go" disabled>Nhờ AI nhận xét</button>'
        . '<span class="ai-left" id="ai-left"></span></div>';
    echo '<p class="ai-err" id="ai-err" role="alert" hidden></p>';
    echo html_writer::end_tag('form');

    echo '<section class="ai-card ai-wait" id="ai-wait" hidden aria-live="polite"><div class="ai-spin" aria-hidden="true"></div>'
        . '<h3 id="ai-wait-t">Đang gửi ảnh…</h3><p class="edtech-muted" id="ai-wait-s">AI đang xem bài của bạn. Việc này có thể mất vài chục giây, bạn cứ để trang mở.</p>'
        . '<div class="ai-bar"><i id="ai-bar-i"></i></div><small class="edtech-muted" id="ai-wait-time"></small></section>';
    echo '<section id="ai-res" hidden></section>';
    echo '<noscript><p class="ai-err">Trang này cần bật JavaScript.</p></noscript>';
    echo html_writer::tag('p', 'AI có thể nhận xét sai. Hãy xem như ý kiến của một người bạn nhìn thoáng qua và đối chiếu với bảng tiêu chí của bài.',
        ['class' => 'edtech-muted ai-foot']);
    $PAGE->requires->js(new moodle_url('/local/edtech/aicham.js', ['v' => @filemtime(__DIR__ . '/aicham.js')]));
    echo html_writer::tag('script', 'window.AICHAM=' . json_encode($cfg) . ';');
}

// Giáo viên: các bài AI đánh dấu cần xem lại.
if (has_capability('local/edtech:viewallboards', $context)) {
    $rows = $DB->get_records_sql('SELECT a.*, u.firstname, u.lastname FROM {local_edtech_aicham} a JOIN {user} u ON u.id = a.userid
        WHERE a.result IS NOT NULL ORDER BY a.timecreated DESC', [], 0, 30);
    echo html_writer::tag('h3', 'Lượt chấm gần đây (giáo viên xem)', ['class' => 'ai-h mt-4']);
    $t = new html_table();
    $t->head = ['Thời gian', 'Học viên', 'Loại bài', 'Điểm AI (tham khảo)', 'Xem lại?'];
    foreach ($rows as $r) {
        $t->data[] = [userdate($r->timecreated, get_string('strftimedatetimeshort', 'langconfig')), fullname($r), s($kinds[$r->kind] ?? $r->kind),
            $r->score, $r->needsreview ? 'Có' : ''];
    }
    echo $rows ? html_writer::table($t) : html_writer::tag('p', 'Chưa có lượt nào.');
}
echo html_writer::end_div();
echo $OUTPUT->footer();
