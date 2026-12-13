<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_edtech;

use local_edtech\local\points;
use local_edtech\local\state;
use local_edtech\local\srs;
use local_edtech\local\util;

/**
 * Xử lý sự kiện.
 *
 * @package    local_edtech
 * @copyright  2026 CLB EdTech Bách Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {

    /** Tên rút gọn của trường hồ sơ "Bạn đăng ký với vai trò". */
    const ROLEFIELD = 'vaitro';

    /** idnumber của hoạt động "Chọn lộ trình". */
    const PATHCHOICE = 'edtech_path';

    /**
     * Người dùng mới (tự đăng ký): học viên gửi đơn vào khoá chính, giáo viên chờ duyệt vai trò.
     */
    public static function user_created(\core\event\user_created $event): void {
        global $DB;
        $userid = (int) $event->objectid;
        $value = $DB->get_field_sql(
            "SELECT d.data FROM {user_info_data} d JOIN {user_info_field} f ON f.id = d.fieldid
              WHERE d.userid = ? AND f.shortname = ?", [$userid, self::ROLEFIELD]);
        if ($value === false || $value === null || $value === '') {
            // Đăng nhập Google lần đầu: dùng vai trò đã chọn ở khung Đăng ký (mặc định học viên), không hỏi thêm.
            global $SESSION;
            $auth = $DB->get_field('user', 'auth', ['id' => $userid]);
            if ($auth === 'oauth2') {
                $role = ($SESSION->edtech_prerole ?? 'student') === 'teacher' ? 'teacher' : 'student';
                unset($SESSION->edtech_prerole);
                // Ghi vào hồ sơ như tài khoản đăng ký bằng form, để trang hồ sơ và danh sách duyệt hiện đúng.
                global $CFG;
                require_once($CFG->dirroot . '/user/profile/lib.php');
                if ($DB->record_exists('user_info_field', ['shortname' => self::ROLEFIELD])) {
                    profile_save_data((object) ['id' => $userid,
                        'profile_field_' . self::ROLEFIELD => $role === 'teacher' ? 'Giáo viên' : 'Học viên']);
                }
                self::apply_role($userid, $role);
                \local_edtech\local\verify::mark($userid, true); // Google đã xác minh Gmail.
            }
            return; // Tài khoản do admin tạo: không tự ghi danh.
        }
        // Admin tạo tay hoặc nhập danh sách bằng tệp (có cột vai trò): admin tự ghi danh, không tạo đơn chờ duyệt.
        if (!\local_edtech\local\authflow::$signingup) {
            return;
        }
        self::apply_role($userid, \core_text::strpos(\core_text::strtolower($value), 'giáo viên') !== false ? 'teacher' : 'student');
    }

    /**
     * Ghi vai trò đã chọn và làm bước tiếp theo.
     */
    public static function apply_role(int $userid, string $role): void {
        $st = state::get($userid);
        $st->role = $role;
        if ($role === 'teacher') {
            $st->rolestatus = 'pending';
            state::save($st);
            self::notify_admins_teacher_request($userid);
        } else {
            $st->rolestatus = 'approved';
            state::save($st);
            // Học viên mới không vào thẳng khoá nữa: tạo đơn vào khoá chính, chờ admin / giáo viên duyệt.
            global $SESSION;
            $source = (string) ($SESSION->edtech_presource ?? '');
            $note = (string) ($SESSION->edtech_prenote ?? '');
            $code = (string) ($SESSION->edtech_precode ?? '');
            unset($SESSION->edtech_presource, $SESSION->edtech_prenote, $SESSION->edtech_precode);
            \local_edtech\local\requests::submit($userid, util::courseid(), $source, $note, true, $code);
        }
    }

    /** Ghi danh vào khoá chính qua phương thức ghi danh thủ công. */
    public static function enrol(int $userid, string $archetype): bool {
        global $DB;
        $courseid = util::courseid();
        $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE);
        $plugin = enrol_get_plugin('manual');
        if (!$instance || !$plugin) {
            return false;
        }
        $role = $DB->get_record('role', ['shortname' => $archetype === 'teacher' ? 'editingteacher' : 'student']);
        $plugin->enrol_user($instance, $userid, $role->id);
        if ($archetype === 'teacher') {
            // Học viên được duyệt lên giáo viên: bỏ vai trò học viên để không lọt vào bảng xếp hạng.
            $student = $DB->get_record('role', ['shortname' => 'student']);
            role_unassign($student->id, $userid, \context_course::instance($courseid)->id);
        }
        return true;
    }

    /** Báo cho ban quản trị có người xin làm giáo viên. */
    protected static function notify_admins_teacher_request(int $userid): void {
        $user = \core_user::get_user($userid);
        $url = new \moodle_url('/local/edtech/teachers.php');
        foreach (get_admins() as $admin) {
            $message = new \core\message\message();
            $message->component = 'local_edtech';
            $message->name = 'teacherrequest';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $admin;
            $message->subject = 'Yêu cầu làm giáo viên: ' . fullname($user);
            $message->fullmessage = fullname($user) . ' (' . $user->email . ') vừa đăng ký với vai trò giáo viên. Duyệt tại: ' . $url->out(false);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '<p><b>' . s(fullname($user)) . '</b> (' . s($user->email) . ') vừa đăng ký với vai trò giáo viên.</p>'
                . '<p><a href="' . $url->out() . '">Mở trang duyệt giáo viên</a></p>';
            $message->smallmessage = 'Có yêu cầu làm giáo viên mới';
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = 'Duyệt giáo viên';
            try {
                message_send($message);
            } catch (\Throwable $e) {
                debugging('local_edtech: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }

    /**
     * Đăng nhập: chốt chuỗi (dùng thẻ bảo vệ cho ngày lỡ) và đưa học viên thẳng vào khoá.
     */
    public static function user_loggedin(\core\event\user_loggedin $event): void {
        global $SESSION, $CFG;
        $userid = (int) $event->objectid;
        if (isguestuser($userid)) {
            return;
        }
        // Ô "Giữ tôi đăng nhập" ở khung Đăng nhập.
        // Đăng nhập bằng Google không đi qua ô đó: luôn giữ đăng nhập 30 ngày (đăng xuất sẽ xoá).
        if (!(defined('CLI_SCRIPT') && CLI_SCRIPT) && !\local_edtech\local\authflow::$autologging) {
            global $DB;
            $google = $DB->get_field('user', 'auth', ['id' => $userid]) === 'oauth2';
            if ($google || optional_param('edtech_remember', 0, PARAM_BOOL)) {
                \local_edtech\local\authflow::remember($userid);
            }
        }
        try {
            if (util::is_student($userid)) {
                state::track($userid, 0);
                $home = [$CFG->wwwroot, $CFG->wwwroot . '/', $CFG->wwwroot . '/my/', $CFG->wwwroot . '/my/index.php',
                    $CFG->wwwroot . '/index.php'];
                $wants = isset($SESSION->wantsurl) ? (string) $SESSION->wantsurl : '';
                if ($wants === '' || in_array($wants, $home, true)) {
                    $SESSION->wantsurl = (new \moodle_url('/course/view.php', ['id' => util::courseid()]))->out(false);
                }
            } else if (!is_siteadmin($userid) && !enrol_get_all_users_courses($userid, true, 'id')) {
                // Chưa vào khoá nào (đơn đang chờ hoặc chưa gửi đơn): về Tổng quan khoá học để gửi / xem đơn.
                $home = [$CFG->wwwroot, $CFG->wwwroot . '/', $CFG->wwwroot . '/my/', $CFG->wwwroot . '/my/index.php',
                    $CFG->wwwroot . '/index.php'];
                $wants = isset($SESSION->wantsurl) ? (string) $SESSION->wantsurl : '';
                if ($wants === '' || in_array($wants, $home, true)) {
                    $SESSION->wantsurl = (new \moodle_url('/local/edtech/tongquan.php'))->out(false);
                }
            }
        } catch (\Throwable $e) {
            debugging('local_edtech: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Nộp bài kiểm tra: mỗi câu vào bộ ôn tập; câu đúng ở lần làm đầu được +10 sao, đúng hết +10 sao nữa;
     * làm lại đúng câu lần đầu sai được +5 XP (không sao).
     */
    public static function quiz_submitted(\core\event\base $event): void {
        global $DB, $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        $attempt = $DB->get_record('quiz_attempts', ['id' => $event->objectid]);
        if (!$attempt || !empty($attempt->preview) || $attempt->state !== 'finished') {
            return;
        }
        $quiz = $DB->get_record('quiz', ['id' => $attempt->quiz], 'id, course, name');
        if (!$quiz || (int) $quiz->course !== util::courseid()) {
            return;
        }
        $userid = (int) $attempt->userid;
        $first = (int) $attempt->attempt === 1;
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $correct = 0;
        $total = 0;
        $earned = 0;
        $retrypts = 0;
        $retryany = false;
        foreach ($quba->get_slots() as $slot) {
            $qa = $quba->get_question_attempt($slot);
            $fraction = $qa->get_fraction();
            if ($fraction === null) {
                continue;
            }
            $question = $qa->get_question(false);
            $total++;
            $ok = $fraction >= 0.999;
            if ($ok) {
                $correct++;
            }
            if (in_array($question->get_type_name(), ['multichoice', 'truefalse'], true)) {
                srs::add_card($userid, (int) $question->id, $ok);
            }
            if ($ok && $first && state::award_stars($userid, util::stars_per_correct(), 'quizq', (int) $question->id)) {
                $earned += util::stars_per_correct();
            }
            // Làm lại đúng câu lần đầu làm sai: ít XP hơn, không sao, mỗi câu một lần.
            if ($ok && !$first
                    && !$DB->record_exists('local_edtech_stars', ['userid' => $userid, 'reason' => 'quizq', 'refid' => $question->id])
                    && points::award($userid, 'retry', (int) $question->id, points::value('retry'))) {
                $retrypts += points::value('retry');
            }
            if ($ok && !$first && $DB->record_exists('local_edtech_points', ['userid' => $userid, 'reason' => 'retry',
                    'refid' => $question->id])) {
                $retryany = true;
            }
        }
        $graded = $total > 0 && $total === count($quba->get_slots());
        if ($first && $graded && $correct === $total
                && state::award_stars($userid, util::perfect_bonus(), 'quizperfect', (int) $quiz->id)) {
            $earned += util::perfect_bonus();
        }
        // Hàm chạy ở cả lúc nộp và lúc chấm xong: lời nhắc làm lại chỉ gửi một lần, khi đã chấm đủ.
        if ($earned > 0) {
            self::queue_toast($userid, "+{$earned} sao từ " . format_string($quiz->name) . ($correct === $total ? ' · đúng hết, giỏi quá!' : ''));
        } else if ($retrypts > 0) {
            self::queue_toast($userid, "+{$retrypts} XP vì làm lại đúng câu từng sai. Sao chỉ tính ở lần làm đầu.");
        } else if (!$first && !$retryany && $graded && $event instanceof \mod_quiz\event\attempt_graded) {
            self::queue_toast($userid, 'Làm lại để nhớ lâu hơn. Sao và XP chỉ tính ở lần làm đầu, câu sai đã vào ô Ôn tập nhanh.');
        }
    }

    /** Lưu một lời chúc để hiện ở lần tải trang tới. */
    public static function queue_toast(int $userid, string $text): void {
        $list = json_decode((string) get_user_preferences('local_edtech_toasts', '[]', $userid), true) ?: [];
        $list[] = $text;
        set_user_preference('local_edtech_toasts', json_encode(array_slice($list, -3), JSON_UNESCAPED_UNICODE), $userid);
    }

    /**
     * Chọn lộ trình: đọc lựa chọn hiện tại của người học trong hoạt động "Chọn lộ trình".
     */
    public static function choice_answered(\core\event\base $event): void {
        global $DB;
        $cm = $DB->get_record('course_modules', ['id' => $event->contextinstanceid], 'id, instance, idnumber, course');
        if (!$cm || $cm->idnumber !== self::PATHCHOICE) {
            return;
        }
        $userid = (int) ($event->relateduserid ?: $event->userid);
        $text = $DB->get_field_sql(
            "SELECT o.text FROM {choice_answers} a JOIN {choice_options} o ON o.id = a.optionid
              WHERE a.choiceid = ? AND a.userid = ? ORDER BY a.timemodified DESC", [$cm->instance, $userid], IGNORE_MULTIPLE);
        $path = $text !== false ? self::path_from_text((string) $text) : '';
        $r = state::request_path($userid, $path);
        $st = state::get($userid);
        $fmt = fn(int $time) => userdate($time, '%d/%m');
        switch ($r['status']) {
            case 'now':
                self::sync_path_group($userid, $path, (int) $cm->course);
                self::queue_toast($userid, 'Đã chọn ' . util::path_label($path) . '. Mục tiêu mỗi ngày của bạn đã cập nhật.');
                break;
            case 'tomorrow':
                self::queue_toast($userid, 'Từ ngày mai (' . $fmt(time() + DAYSECS) . ') bạn học theo ' . util::path_label($path)
                    . '. Hôm nay vẫn tính theo ' . util::path_label($st->path) . '.');
                break;
            case 'cancel':
                self::queue_toast($userid, 'Đã huỷ đổi lộ trình, bạn tiếp tục ' . util::path_label($st->path) . '.');
                break;
            case 'wait':
                self::queue_toast($userid, 'Mỗi 7 ngày được đổi lộ trình một lần. Bạn vừa đổi ngày ' . $fmt((int) $st->pathchanged)
                    . ', có thể đổi lại từ ngày ' . $fmt($r['until']) . '.');
                break;
        }
        // Lựa chọn không được nhận (đang chờ 7 ngày, hoặc bỏ chọn): đưa ô chọn về đúng lộ trình đang theo.
        if (in_array($r['status'], ['wait', 'same'], true)) {
            self::restore_path_answer((int) $cm->instance, $userid, (string) ($st->nextpath ?: $st->path));
        }
    }

    /** Lộ trình từ chữ của lựa chọn ("1 tháng · ...", "Tự do · ..."). */
    public static function path_from_text(string $text): string {
        $t = \core_text::strtolower(strip_tags($text));
        return str_contains($t, '1 tháng') ? '1m' : (str_contains($t, '3 tháng') ? '3m'
            : (str_contains($t, '6 tháng') ? '6m' : 'free'));
    }

    /** Đặt lại câu trả lời của hoạt động "Chọn lộ trình" về một lộ trình (không phát sự kiện). */
    protected static function restore_path_answer(int $choiceid, int $userid, string $path): void {
        global $DB;
        if ($path === '') {
            return;
        }
        $optionid = 0;
        foreach ($DB->get_records('choice_options', ['choiceid' => $choiceid], 'id', 'id, text') as $o) {
            if (self::path_from_text((string) $o->text) === $path) {
                $optionid = (int) $o->id;
                break;
            }
        }
        if (!$optionid) {
            return;
        }
        $answers = $DB->get_records('choice_answers', ['choiceid' => $choiceid, 'userid' => $userid]);
        if (!$answers) {
            $DB->insert_record('choice_answers', (object) ['choiceid' => $choiceid, 'userid' => $userid, 'optionid' => $optionid,
                'timemodified' => time()]);
            return;
        }
        foreach ($answers as $a) {
            if ((int) $a->optionid !== $optionid) {
                $DB->set_field('choice_answers', 'optionid', $optionid, ['id' => $a->id]);
            }
        }
    }

    /** Đưa học viên vào nhóm theo lộ trình (giúp giáo viên lọc báo cáo, sổ điểm). */
    public static function sync_path_group(int $userid, string $path, int $courseid): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/group/lib.php');
        foreach (util::paths() as $key => $def) {
            $groupid = $DB->get_field('groups', 'id', ['courseid' => $courseid, 'idnumber' => 'edtech_path_' . $key]);
            if (!$groupid) {
                continue;
            }
            if ($key === $path) {
                groups_add_member($groupid, $userid);
            } else if (groups_is_member($groupid, $userid)) {
                groups_remove_member($groupid, $userid);
            }
        }
    }

    /** Ghi danh vào khoá chính: mở sẵn hai cột cho lần vào đầu tiên. */
    public static function user_enrolled(\core\event\user_enrolment_created $event): void {
        if ((int) $event->courseid !== util::courseid()) {
            return;
        }
        $userid = (int) $event->relateduserid;
        if (get_user_preferences('drawer-open-block', null, $userid) === null) {
            set_user_preference('drawer-open-block', 1, $userid);
        }
        if (get_user_preferences('drawer-open-index', null, $userid) === null) {
            set_user_preference('drawer-open-index', 1, $userid);
        }
    }

    /** Nhận huy hiệu có XP (xong bài, xong module, xong khoá, thiết kế xuất sắc): cộng XP. */
    public static function badge_awarded(\core\event\badge_awarded $event): void {
        global $DB;
        $badge = $DB->get_record('badge', ['id' => $event->objectid], 'id, courseid, name');
        $reason = $badge ? points::badge_reason($badge) : '';
        if ($reason) {
            points::award((int) $event->relateduserid, $reason, (int) $badge->id, points::value($reason));
        }
    }

    /** Đăng xuất: bỏ "Giữ tôi đăng nhập" trên mọi máy của người này. */
    public static function user_loggedout(\core\event\user_loggedout $event): void {
        \local_edtech\local\authflow::forget((int) $event->objectid);
    }

    /** Xoá dữ liệu khi xoá người dùng. */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $userid = (int) $event->objectid;
        foreach (['local_edtech_state', 'local_edtech_day', 'local_edtech_srs', 'local_edtech_stars',
                'local_edtech_request', 'local_edtech_remember', 'local_edtech_points', 'local_edtech_aicham'] as $table) {
            $DB->delete_records($table, ['userid' => $userid]);
        }
    }
}
