# Sổ tay Admin: vận hành khoá Canva Thực Chiến

Dành cho người quản trị site (admin). Admin làm được mọi việc của giáo viên, cộng thêm quản cả site: cài plugin, tạo khoá, duyệt giáo viên, cài đặt, sao lưu. Bản đầy đủ và giải thích từng phần nằm trong "Sổ tay quản lý khoá học Canva trên Moodle" (Claude Doc); sổ tay này là bản gọn, theo việc.

## 1. Những link cần nhớ

| Việc | Link |
|---|---|
| Trang giới thiệu (học viên mới vào đây) | https://desktop-9kv485n.tail02f60b.ts.net |
| Khoá Canva chính | /course/view.php?id=5 |
| Tổng quan khoá học | /local/edtech/tongquan.php |
| Đơn vào khoá (duyệt học viên) | /local/edtech/requests.php |
| Quản trị trang | /admin/search.php |
| Cài đặt riêng của khoá Canva | /admin/category.php?category=local_edtech_cat |
| Mở trên chính máy chủ (khi Internet trục trặc) | http://127.0.0.1:8081 |
| Mã nguồn | https://github.com/giaphuz/edtech-canva-moodle |

Máy tính của bạn chính là máy chủ: tắt máy, ngủ đông hay mất mạng thì học viên không vào được. Mở WampServer (biểu tượng xanh) và Tailscale trước khi mở khoá.

## 2. Việc hằng ngày (khoảng 10 phút)

1. Mở link công khai trên điện thoại bằng 4G: trang có lên không.
2. Vào **Đơn vào khoá**: duyệt đơn mới, hỏi lại đơn không rõ nguồn.
3. Bấm chuông thông báo: góp ý, yêu cầu làm giáo viên.
4. Diễn đàn Hỏi đáp: trả lời câu hỏi để quá 24 giờ.

Hằng tuần: chép `07_SaoLuu/Moodle/ToanBo` mới nhất lên Drive; xem `nhat-ky.txt` có dòng LỖI không; mở Quản trị trang → Báo cáo → Kiểm tra hệ thống; thử một lượt với vai trò Học viên.

## 3. Duyệt học viên vào khoá

Mỗi học viên mới là một đơn. Admin chọn **cách duyệt** cho từng khoá ở Đơn vào khoá → Cài đặt nhận đơn:

- **Duyệt tay**: đơn nằm chờ; duyệt từng đơn, chọn nhiều đơn, hoặc duyệt cả loạt theo mã lớp.
- **Tự duyệt tất cả**: ai gửi đơn cũng vào học ngay (vẫn theo thời hạn và số chỗ).
- **Tự duyệt theo mã**: nhập đúng mã lớp thì vào ngay, không có mã thì chờ duyệt tay, mã sai thì báo lỗi.

Trang Đơn vào khoá: lọc theo khoá, trạng thái, nguồn biết khoá, hoặc gõ chữ (tên, Gmail, ghi chú); tick rồi **Duyệt đã chọn** hoặc **Từ chối đã chọn**; **Duyệt tất cả đang lọc** khi đã lọc đúng nhóm. Muốn làm bằng Excel: Tải Excel → điền cột Duyệt (CÓ / KHÔNG / để trống) → Tải lên → xem trước → Áp dụng. Không sửa cột Mã đơn; tệp `.xls` đời cũ phải lưu lại thành `.xlsx`.

Cài đặt nhận đơn của từng khoá: bật/tắt nhận đơn, ngày mở và đóng, số chỗ tối đa (0 là không giới hạn; đủ chỗ thì đơn vào danh sách chờ), mã lớp (tên gợi nhớ, giới hạn lượt dùng, tắt/bật), đánh dấu "Khoá thử".

## 4. Giáo viên

1. Người đăng ký chọn vai trò Giáo viên ở khung đăng ký; tài khoản chờ duyệt.
2. Admin vào Quản trị trang → Plugin → Khoá Canva (EdTech) → **Duyệt giáo viên**.
3. Gán vào khoá cụ thể: trong khoá → Danh sách thành viên → Ghi danh người dùng → vai trò Giáo viên.

Chỉ dùng 3 vai trò: Admin, Giáo viên, Học viên. Đừng gán Người quản lý, Trợ giảng, Người tạo khoá: dễ cho người khác quyền rộng hơn bạn nghĩ. Giáo viên chỉ gán vào đúng khoá họ dạy.

## 5. Nhập danh sách và tạo khoá mới

Tệp mẫu và hướng dẫn chi tiết ở `09_CongNghe/moodle/mau/` (`HUONG_DAN.md`).

- **Nhập danh sách học viên** (khi giáo viên gửi danh sách lớp): sửa `nhap-hoc-vien.csv`, lưu CSV UTF-8, rồi Quản trị trang → Người dùng → Tài khoản → Nhập danh sách thành viên. Kiểu tải lên "Add new only, skip existing users".
- **Tạo khoá từ khoá mẫu**: sửa `tao-khoa-tu-mau.csv`, rồi Quản trị trang → Khoá học → Tải các bài học lên, chế độ "Create new courses only". Sau đó ghi danh giáo viên và bật nhận đơn.

Nhập hàng trăm người thì chia nhiều ngày, vì mỗi người nhận một thư mật khẩu (Gmail cá nhân chỉ gửi được khoảng 500 thư mỗi ngày).

## 6. Cài đặt trò chơi hoá

Quản trị trang → Plugin → Khoá Canva (EdTech) → Cài đặt chung: số phút mục tiêu mỗi lộ trình, luật sao và XP, thẻ bảo vệ, thư nhắc học (19:30 mỗi tối, tối đa 300 thư mỗi ngày), phần thưởng top 5 mỗi tháng, số ngày chờ trước khi tự xoá tài khoản.

Nhớ: đổi luật sao hay chuỗi giữa chừng thì báo trước cho học viên, vì bảng xếp hạng dựa trên các con số này. Admin và giáo viên không vào bảng xếp hạng.

## 7. Nội dung khoá

- Muốn sửa: vào khoá, gạt **Chế độ chỉnh sửa** (góc trên bên phải). Thêm hoạt động: + Thêm nội dung → Hoạt động hoặc tài nguyên. Giữ kiểu học lần lượt bằng mục Hạn chế truy cập.
- Muốn xem như học viên thấy: bấm ảnh đại diện → Chuyển vai trò sang… → Học viên.
- **Trước khi sửa lớn: sao lưu khoá.** Xoá nhầm một hoạt động có bài nộp là mất cả bài nộp; Moodle giữ tạm vài ngày trong Thùng rác của khoá.
- Video bài học (0.1, 0.2) và video hướng dẫn mục ②: cách đưa lên khoá ghi ở phần 7 của sổ tay đầy đủ và trong `09_CongNghe/tools/VIDEO_MUC2.md`.
- Chứng nhận chỉ mở khi học viên đã xác nhận Gmail.

## 8. Sao lưu và khôi phục

| Lớp | Khi nào | Ở đâu | Giữ |
|---|---|---|---|
| Sao lưu tự động của Moodle (từng khoá) | Mỗi đêm 02:00 | `07_SaoLuu/Moodle/TuDong` | 7 bản |
| Sao lưu toàn bộ (cơ sở dữ liệu, moodledata, mã nguồn) | Chủ nhật 03:00 | `07_SaoLuu/Moodle/ToanBo/<ngày>` | 4 bản |

- Việc của bạn: mỗi tuần chép thư mục `ToanBo` mới nhất lên Drive, vì bản sao lưu cùng máy thì hỏng máy là mất cả hai. Thư mục này chứa dữ liệu học viên: không chia sẻ công khai.
- Lấy lại một khoá: Quản trị trang → Khoá học → Khôi phục khoá học → tải tệp `.mbz` trong `TuDong`, khôi phục vào khoá mới để so sánh trước.
- Khôi phục cả site: làm theo `KHOI_PHUC.md` trong mỗi bản `ToanBo`.
- Diễn tập mỗi tháng một lần: `python 09_CongNghe/moodle/dien_tap_khoi_phuc.py`, xong chạy thêm `--don-dep`.
- Bảo trì: `php admin/cli/maintenance.php --enable` (tắt bằng `--disable`). Quên tắt thì trang hiện "Đang bảo trì" mãi.

## 9. Thư và thông báo

Moodle gửi thư qua Gmail bằng mật khẩu ứng dụng. Thư ngừng gửi: kiểm tra Quản trị trang → Máy chủ → Email → **Thử cấu hình thư gửi đi** (`/admin/testoutgoingmailconf.php`); thường do mật khẩu ứng dụng hết hiệu lực hoặc đã chạm trần 500 thư mỗi ngày (Google chặn khoảng 24 giờ). Khoá đông thì chuyển sang dịch vụ gửi thư chuyên dụng. Khi thử tính năng, tránh việc làm phát sinh hàng loạt thư.

## 10. Cập nhật mã và GitHub

1. Tạo nhánh mới (không sửa thẳng `main`).
2. Sửa, thử trên `127.0.0.1:8081`.
3. Triển khai: `python 09_CongNghe/moodle/deploy.py`, rồi nâng cấp (`admin/cli/upgrade.php`) và xoá bộ nhớ đệm (`admin/cli/purge_caches.php`).
4. Commit, push, mở Pull Request, xem lại rồi Merge.

Không bao giờ đưa lên GitHub: `00_QuanLy`, `.env`, `07_SaoLuu`, tệp `.sql`. Kho GitHub đang công khai.

## 11. Sự cố thường gặp

| Dấu hiệu | Nguyên nhân hay gặp | Cách xử lý |
|---|---|---|
| Link công khai không mở, 127.0.0.1:8081 vẫn mở | Tailscale Funnel tắt hoặc mất mạng | Mở Tailscale, kiểm tra Funnel, thử lại bằng 4G |
| Cả hai link đều không mở | WampServer chưa chạy | Mở WampServer, đợi biểu tượng xanh |
| Sửa giao diện không thấy đổi | Bộ nhớ đệm | `/admin/purgecaches.php`, rồi Ctrl+F5 |
| Không ai nhận được thư | Mật khẩu ứng dụng, giới hạn Gmail, cron dừng | Thử cấu hình thư gửi đi |
| Chuỗi, thư nhắc, sao lưu không chạy | Cron dừng | Task Scheduler → "EdTech Moodle Cron" phải Ready/Running |
| Học viên không vào được khoá | Đơn chưa duyệt hoặc đang chờ | Đơn vào khoá, lọc theo Gmail của họ |
| Học viên báo bài "Not available" | Chưa xong bài trước | Bình thường, khoá mở lần lượt |
| Học viên không nhận chứng nhận | Chưa xác nhận Gmail | Bấm "Gửi lại thư", xem cả mục Spam |

Khi hỏng nặng: bật bảo trì trước, rồi khôi phục. Đừng sửa cơ sở dữ liệu bằng tay. Lỗi PHP nằm ở `C:\wamp64\logs\php_error.log`.

## 12. Bảo mật

Giữ kín 4 thứ: mật khẩu admin, mật khẩu ứng dụng Gmail, mã bí mật Google OAuth, bản sao lưu. Không gửi mật khẩu, `config.php`, `.env` qua chat hay email. Khoá các tài khoản thử `kt_*` khi không dùng. Học viên xin xoá tài khoản thì dữ liệu bị xoá sau 3 ngày. Nếu nghi lộ thông tin: đổi ngay mật khẩu admin, tạo lại mật khẩu ứng dụng Gmail và mã Google OAuth, xem Nhật ký.

## 13. AI nhận xét bài nộp (Gemini)

- Bật/tắt và đổi giới hạn lượt: Quản trị trang → Plugin → Plugin cục bộ → Khoá Canva (EdTech) → Cài đặt chung, mục "AI nhận xét bài nộp". Đang đặt 5 lượt mỗi học viên mỗi ngày, 50 lượt cả khoá.
- Điểm AI chỉ tham khảo, không vào sổ điểm.
- Bài "AI nhận xét sản phẩm Module 0" thêm vào khoá bằng `build/ai_bai_cuoi_m0.php` (chỉ chạy khi đã bật và có khoá). Sau đó chứng nhận Module 0 cần: bài 0.1, 0.2, AI nhận xét một ảnh, đã xác nhận Gmail. Chạy lại `build_course.php` thì phải chạy lại script này.
- Khoá Gemini chỉ dán vào ô cài đặt trên Moodle, không gửi qua chat, không đưa lên GitHub.
- Chi tiết: `plugins/local_edtech/HUONG_DAN_AI_NHAN_XET.md`.
