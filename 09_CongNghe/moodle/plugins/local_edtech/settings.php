<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Cài đặt quản trị.
 *
 * @package    local_edtech
 * @copyright  2026 CLB EdTech Bách Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category('local_edtech_cat', 'Khoá Canva (EdTech)'));

    $settings = new admin_settingpage('local_edtech', 'Cài đặt chung');
    $settings->add(new admin_setting_heading('local_edtech/h1', 'Khoá học', ''));
    $settings->add(new admin_setting_configtext('local_edtech/courseid', 'ID khoá học chính',
        'Khoá dùng cho ếch Tếch, chuỗi ngày học, ghi danh tự động khi đăng ký.', 5, PARAM_INT));

    $settings->add(new admin_setting_configcheckbox('local_edtech/selfsignup', 'Cho phép tự đăng ký',
        'Khung Đăng ký 4 ô trên trang giới thiệu (học viên gửi đơn vào khoá, giáo viên chờ duyệt). Tắt để tạm đóng đăng ký.', 1));
    $settings->add(new admin_setting_configtext('local_edtech/deletedelaydays', 'Chờ bao nhiêu ngày rồi tự xoá tài khoản',
        'Học viên bấm "Xoá tài khoản của tôi" thì sau số ngày này yêu cầu được tự duyệt và dữ liệu bị xoá. '
        . 'Trong thời gian chờ, học viên huỷ được; admin vẫn duyệt hoặc từ chối sớm ở Quyền riêng tư › Yêu cầu dữ liệu.', 3, PARAM_INT));

    $settings->add(new admin_setting_configtext('local_edtech/remindermax', 'Tối đa thư nhắc học mỗi ngày',
        'Gmail cá nhân gửi được khoảng 500 thư mỗi ngày, tính cả thư xác nhận Gmail và thư duyệt đơn. Đủ số này thì ngừng nhắc '
        . '(ưu tiên người có chuỗi dài) để các thư khác vẫn gửi được. 0 là không giới hạn.', 300, PARAM_INT));

    $settings->add(new admin_setting_configtext('local_edtech/srsdemousers', 'Ôn tập: tài khoản xem thử',
        'Mã người dùng (id), cách nhau dấu phẩy. Các tài khoản này luôn có ít nhất 3 câu ôn tập đến hạn để xem và thử ô '
        . '"Ôn tập nhanh". Để trống khi khoá chạy thật.', '', PARAM_SEQUENCE));

    $settings->add(new admin_setting_heading('local_edtech/hai', 'AI nhận xét bài nộp (Gemini)',
        'Học viên nộp ảnh xuất từ Canva, AI trả về điểm THAM KHẢO và nhận xét theo bảng tiêu chí. Điểm này không vào sổ điểm; điểm chính thức do người chấm quyết định. '
        . '<b>Lưu ý quyền riêng tư:</b> khoá lấy từ Google AI Studio không bật thanh toán thuộc gói miễn phí; theo điều khoản của Google, nội dung gửi qua gói miễn phí có thể được dùng để cải thiện sản phẩm của Google '
        . 'và có thể được người đọc duyệt. Học viên được cảnh báo và phải tích đồng ý trước mỗi lần gửi. Không bao giờ ghi khoá API vào mã nguồn hay đưa lên GitHub.'));
    $settings->add(new admin_setting_configcheckbox('local_edtech/aienabled', 'Bật AI nhận xét bài nộp', 'Chỉ bật khi đã nhập khoá API bên dưới.', 0));
    $settings->add(new admin_setting_configpasswordunmask('local_edtech/geminikey', 'Khoá API Gemini',
        'Tạo tại Google AI Studio (aistudio.google.com, mục Get API key). Lưu trong cơ sở dữ liệu Moodle.', ''));
    $settings->add(new admin_setting_configtext('local_edtech/geminimodel', 'Tên mô hình Gemini',
        'Mặc định gemini-3.8-flash. Tên mô hình và hạn mức miễn phí do Google thay đổi; nếu báo lỗi, xem danh sách mô hình hiện hành trong AI Studio.', 'gemini-3.8-flash', '/^[A-Za-z0-9._-]+$/'));
    $settings->add(new admin_setting_configcheckbox('local_edtech/aiunlockall', 'Mở cả ba loại bài cho mọi học viên',
        'Bật (mặc định, tạm thời): học viên chọn được cả Poster Module 0, Sản phẩm Module 1 đến 3 và Infographic cuối khoá. Tắt: loại bài chỉ mở khi học viên vào được bài đầu của phần đó. Quản trị viên luôn mở hết và không giới hạn lượt.', 1));
    $settings->add(new admin_setting_configtext('local_edtech/aiperuser', 'Số lần AI chấm tối đa mỗi học viên mỗi 24 giờ', '', 3, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/aiperday', 'Tổng số lần AI chấm tối đa mỗi 24 giờ (cả khoá)',
        'Đặt thấp hơn hạn mức miễn phí của khoá để không hết hạn mức giữa chừng. 0 là không giới hạn.', 50, PARAM_INT));

    $settings->add(new admin_setting_heading('local_edtech/h2', 'Lộ trình (phút học mục tiêu mỗi ngày)',
        'Học đủ 50% số phút này trong ngày thì giữ được chuỗi. Lộ trình không giới hạn: chỉ cần vào học.'));
    $settings->add(new admin_setting_configtext('local_edtech/target1m', 'Lộ trình 1 tháng', '', 25, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/target3m', 'Lộ trình 3 tháng', '', 10, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/target6m', 'Lộ trình 6 tháng', '', 5, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/freeminutes', 'Lộ trình Tự do (và chưa chọn lộ trình): số phút cần học',
        'Các lộ trình khác giữ chuỗi khi học đủ một nửa mục tiêu; lộ trình Tự do cần học đủ số phút này.', 5, PARAM_INT));

    $settings->add(new admin_setting_heading('local_edtech/h3', 'Sao và thẻ bảo vệ chuỗi', ''));
    $settings->add(new admin_setting_configtext('local_edtech/starspercorrect', 'Sao cho mỗi câu đúng ở lần làm đầu', '', 10, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/perfectbonus', 'Thưởng thêm khi đúng hết ở lần làm đầu', '', 10, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/freezeprice', 'Giá một thẻ bảo vệ (sao)', '', 100, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/maxfreezes', 'Số thẻ giữ tối đa', '', 2, PARAM_INT));

    $settings->add(new admin_setting_heading('local_edtech/hpts', 'XP (bảng xếp hạng tháng và cấp độ)',
        'Bảng xếp hạng tính XP trong tháng (ngày 1 về 0), cấp độ tính tổng XP. Đổi số chỉ áp dụng cho lần cộng sau.'));
    $settings->add(new admin_setting_configtext('local_edtech/ptsday', 'XP mỗi ngày học đủ mục tiêu lộ trình', '', 5, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/ptsperstar', 'XP mỗi sao từ câu trả lời đúng', 'Sao ôn tập không có XP.', 1, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/ptsretry', 'XP làm lại bài kiểm tra: mỗi câu lần đầu sai nay đúng',
        'Không có sao; mỗi câu chỉ tính một lần.', 5, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/ptslesson', 'XP mỗi bài hoàn thành (huy hiệu Sao bạc)', '', 50, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/ptsmodule', 'XP mỗi module hoàn thành (huy hiệu vàng)', '', 50, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/ptscourse', 'XP hoàn thành khoá', '', 100, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/ptsbest', 'XP khi được trao "Thiết kế xuất sắc"', '', 100, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/srsstar', 'Ôn tập nhanh: sao mỗi thẻ (không có XP)', '', 1, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/srsstarmax', 'Ôn tập nhanh: số thẻ có sao tối đa mỗi ngày', '', 10, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_edtech/improvedmin', 'Giải Tiến bộ nhất: số XP tháng tối thiểu',
        'Người tăng XP nhiều nhất so với tháng trước (ngoài top 5) chỉ được giải khi tháng đó đạt ít nhất số XP này.', 50, PARAM_INT));

    $settings->add(new admin_setting_heading('local_edtech/h4', 'Phần thưởng hằng tháng (top 5 + tiến bộ nhất)', ''));
    $settings->add(new admin_setting_configtextarea('local_edtech/rewardtext', 'Nội dung phần thưởng (gửi kèm thư chúc mừng)', '',
        'Phần quà DEMO: ban tổ chức sẽ liên hệ qua email này để gửi quà.'));
    $ADMIN->add('local_edtech_cat', $settings);

    $ADMIN->add('local_edtech_cat', new admin_externalpage('local_edtech_requests', 'Đơn vào khoá',
        new moodle_url('/local/edtech/requests.php'), 'local/edtech:manage'));
    $ADMIN->add('local_edtech_cat', new admin_externalpage('local_edtech_teachers', 'Duyệt giáo viên',
        new moodle_url('/local/edtech/teachers.php'), 'local/edtech:manage'));
    $ADMIN->add('local_edtech_cat', new admin_externalpage('local_edtech_feedbacks', 'Hộp thư góp ý',
        new moodle_url('/local/edtech/feedbacks.php'), 'local/edtech:manage'));
    $ADMIN->add('local_edtech_cat', new admin_externalpage('local_edtech_leavers', 'Học viên rời khoá',
        new moodle_url('/local/edtech/leavers.php'), 'local/edtech:manage'));
    $settings = null;
}
