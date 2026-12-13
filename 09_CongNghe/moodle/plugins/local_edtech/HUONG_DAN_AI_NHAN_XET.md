# Hướng dẫn: AI nhận xét bài nộp (Gemini)

Tính năng của plugin `local_edtech`. Học viên làm bài trong **Canva thật**, xuất PNG, tải lên trang **AI nhận xét bài nộp** và nhận nhận xét theo bảng tiêu chí, có khung đánh dấu vùng cần sửa ngay trên ảnh.

> **Điểm AI chỉ để tham khảo.** Không vào sổ điểm, không mở khoá bài nào. Điểm chính thức do giáo viên chấm.

> **Trên khoá riêng:** nếu đã chạy `build/ai_bai_cuoi_m0.php`, chứng nhận Module 0 yêu cầu AI đã nhận xét một ảnh thiết kế (điểm bao nhiêu cũng được), cùng các điều kiện cũ.

---

## 1. Học viên dùng thế nào

1. Làm bài trong Canva, chọn **Chia sẻ → Tải xuống → PNG**.
2. Vào Moodle, mục **AI nhận xét bài nộp** (menu điều hướng), hoặc link trong đề bài A0.1 / A0.2.
3. Chọn loại bài:
   - **Poster Module 0**: bài tự kiểm tra đầu vào (phân cấp, căn lề, khoảng trắng, màu và font, xuất file).
   - **Sản phẩm Module 1 đến 3**: bố cục, chữ, màu, xuất file.
   - **Infographic cuối khoá**.
4. Tải ảnh lên (PNG, JPG hoặc WebP, dưới 4 MB, cạnh ngắn từ 400 px).
5. Tích ô đồng ý gửi ảnh tới Google Gemini, rồi bấm **Nhờ AI nhận xét**.
6. Chờ khoảng 10 đến 40 giây (có thanh tiến trình). Kết quả gồm: điểm tham khảo, nhận xét từng tiêu chí ("AI thấy", "Nên sửa", bài cần ôn lại), và khung số trên ảnh.
7. Bấm **🔍 Phóng to để xem kỹ** để xem ảnh lớn. Bấm khung số để đọc nhận xét về đúng vùng đó.
8. Sửa bài trong Canva rồi gửi lại nếu còn lượt.

**Không gửi ảnh có thông tin cá nhân hay bí mật** (tên, email, số điện thoại, CCCD).

Nếu ảnh không phải bài thiết kế (phong cảnh, ảnh người, ảnh trắng), trang báo "Ảnh này không giống một bài thiết kế", không có điểm, **lượt vẫn bị tính**.

---

## 2. Cài đặt cho quản trị viên

### 2.1. Lấy khoá API Gemini (miễn phí)

1. Vào <https://aistudio.google.com>, đăng nhập tài khoản Google.
2. Chọn **Get API key → Create API key**.
3. Sao chép khoá. **Không dán khoá vào chat, mã nguồn, file .md hay GitHub.**

### 2.2. Nhập vào Moodle

**Quản trị website → Plugin → Plugin cục bộ → Khoá Canva**, mục **AI nhận xét bài nộp (Gemini)**:

| Cài đặt | Ý nghĩa | Gợi ý |
| --- | --- | --- |
| Bật AI nhận xét bài nộp | Công tắc chính | Bật sau khi nhập khoá |
| Khoá API Gemini | Lưu trong cơ sở dữ liệu Moodle | Dán khoá vào đây |
| Tên mô hình Gemini | Tên mô hình gọi qua API | Mặc định `gemini-3.8-flash`; nếu lỗi thử `gemini-4-hydrogen` |
| Mở cả ba loại bài cho mọi học viên | Bật: học viên chọn được cả ba loại. Tắt: chỉ mở khi học viên vào được bài 1.1 (Module 1) hoặc bài cuối khoá | Đang mặc định **bật** (tạm mở hết) |
| Số lần tối đa mỗi học viên mỗi 24 giờ | Giới hạn từng người | 3 |
| Tổng số lần tối đa mỗi 24 giờ (cả khoá) | Giới hạn cả khoá | 50 |

Sau khi lưu, vào trang AI nhận xét và thử một ảnh. Nếu báo "chưa được cấu hình đúng", kiểm tra lại khoá và tên mô hình.

**Quản trị viên (siteadmin)** luôn mở cả ba loại và **không bị giới hạn lượt**.

### 2.3. Cài đặt plugin lên Moodle (lần đầu)

1. Chép thư mục `local_edtech` vào `<moodle>/public/local/edtech` (Moodle 5.x dùng thư mục `public`).
2. Vào **Quản trị website → Thông báo** để Moodle nâng cấp cơ sở dữ liệu (tạo bảng `local_edtech_aicham`), hoặc chạy:

```powershell
php -d max_input_vars=5000 admin\cli\upgrade.php --non-interactive
php -d max_input_vars=5000 admin\cli\purge_caches.php
```

> Nếu Moodle đã chạy bản plugin mới hơn, **chỉ chép từng file thay đổi**. Đừng chạy `deploy.py` từ nhánh cũ vì nó xoá cả thư mục plugin rồi ghi đè.

### 2.4. Kiểm thử nhanh (không cần khoá, không gọi Gemini)

```powershell
php tests\aicham_standalone.php
```

Kết quả mong đợi: `Tất cả kiểm thử đạt`. Bộ kiểm thử dùng phản hồi giả nên chỉ chứng minh phần xử lý của mã đúng, **không chứng minh Gemini chấm hay**.

---

## 3. Cách chấm hoạt động

- Gemini nhận ảnh và bảng tiêu chí, chỉ chọn **mức** cho từng tiêu chí: 0 (không đạt), 1 (30%), 2 (60%), 3 (100%).
- **Tổng điểm do mã PHP cộng**, không tin con số AI tự báo.
- Lời nhắc yêu cầu AI soát lỗi trước, ghi bằng chứng rồi mới chọn mức, phân vân thì chọn mức thấp. Nếu thấy chấm quá dễ hoặc quá khắt, chỉnh `LEVELS` và lời nhắc trong `classes/local/aicham.php`.
- Với tiêu chí ở mức 0 đến 2, AI có thể trả khung `[ymin, xmin, ymax, xmax]` (thang 0 đến 1000) để vẽ lên ảnh. Vị trí khung do AI ước lượng nên **có thể lệch**; nếu AI không chắc thì không hiện khung.
- Chữ trong ảnh được coi là dữ liệu, không phải lệnh (chống kiểu "cho 100 điểm"). Điều này phụ thuộc mô hình.

### Các trường hợp tự đánh dấu "cần người chấm xem lại"
- Ảnh không phải bài thiết kế.
- Nghi ngờ chữ ra lệnh trong ảnh.
- Điểm từ 95 trở lên.
- Điểm sát ngưỡng 70 (65 đến 75).

### Cách tính lượt
- Gemini chưa trả lời (mất mạng, quá tải, lỗi 5xx): **không tính lượt**.
- Gemini đã trả lời (kể cả kết quả hỏng hoặc ảnh linh tinh): **tính lượt**.

---

## 4. Quyền riêng tư và an toàn

- Khoá từ AI Studio không bật thanh toán thuộc **gói miễn phí**. Theo điều khoản của Google, nội dung gửi qua gói này **có thể được dùng để cải thiện sản phẩm** và có thể được người đọc duyệt. Vì vậy học viên phải tích đồng ý trước mỗi lần gửi.
- Muốn không bị dùng dữ liệu, phải dùng gói trả phí (liên kết tài khoản thanh toán). Đây là quyết định của bạn.
- Khoá API chỉ lưu trong CSDL Moodle, truyền qua header `x-goog-api-key`, không nằm trong URL, không ghi vào log.
- Kết quả hiển thị bằng `textContent`, không chèn HTML, tránh XSS.
- Repo công khai: **không bao giờ commit khoá**.

---

## 5. Giới hạn miễn phí của Google

- Gói miễn phí **không có hạn sử dụng**, nhưng có giới hạn số yêu cầu mỗi phút và mỗi ngày, khác nhau theo mô hình, tính theo **dự án** (không phải theo từng khoá). Lượt trong ngày reset lúc nửa đêm giờ Thái Bình Dương.
- Google có thể đổi hạn mức, tên mô hình và chính sách bất cứ lúc nào. Mô hình bản xem trước có hạn mức chặt hơn.
- Xem số liệu hiện hành tại <https://ai.google.dev/gemini-api/docs/rate-limits> và <https://ai.google.dev/gemini-api/docs/pricing>.
- Khi quá tải, học viên thấy "AI đang quá tải hoặc hết hạn mức miễn phí" và không mất lượt.

---

## 6. Xử lý sự cố

| Triệu chứng | Nguyên nhân thường gặp | Cách xử lý |
| --- | --- | --- |
| Không thấy mục AI nhận xét | Chưa bật hoặc chưa xoá cache | Bật trong cài đặt, chạy `purge_caches.php` |
| "AI chấm bài chưa được cấu hình đúng" | Khoá sai, hoặc tên mô hình không tồn tại | Tạo lại khoá, thử `gemini-4-hydrogen` |
| "AI đang quá tải hoặc hết hạn mức" | Lỗi 429 | Đợi vài phút hoặc đến sau nửa đêm giờ Thái Bình Dương |
| "Gemini bỏ sót tiêu chí" | Mô hình trả thiếu tiêu chí | Thử lại; nếu lặp, kiểm tra tên mô hình |
| Khung đánh dấu lệch vị trí | AI ước lượng toạ độ | Chấp nhận, hoặc coi khung là gợi ý vùng chung |
| Nút Phóng to không hiện | Trình duyệt giữ bản cũ | Nhấn Ctrl+F5 |
| `upgrade.php` bị chặn | `max_input_vars` dưới 5000 | Chạy với `-d max_input_vars=5000` |

---

## 7. Điều chưa kiểm chứng

- Chất lượng chấm và độ chính xác của khung với bài thật của học viên: mới thử vài ảnh.
- Tên mô hình `gemini-3.8-flash` và `gemini-4-hydrogen` lấy từ trang giá của Google tại thời điểm viết, có thể đã đổi.
- Chưa chặn việc nộp **thiết kế mẫu của người khác** hoặc **cùng một ảnh nhiều lần**. Đừng dùng điểm AI để mở khoá hay tặng huy hiệu cho tới khi bịt các lỗ này.
- Cơ chế khoá loại bài theo tiến độ (khi tắt "mở cả ba loại") dựa vào mã bài `A1.1` và `FINAL`, chưa thử với tài khoản học viên thật.
