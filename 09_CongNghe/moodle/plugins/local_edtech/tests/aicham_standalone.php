<?php
// Kiểm thử độc lập (không cần Moodle) cho local_edtech\local\aicham, dùng Gemini giả.
//   C:\wamp64\bin\php\php8.3.28\php.exe 09_CongNghe/moodle/plugins/local_edtech/tests/aicham_standalone.php
if (!class_exists('moodle_exception')) {
    class moodle_exception extends Exception {
        public function __construct($m, $mod = '') { parent::__construct($m); }
    }
}
if (!function_exists('debugging')) { function debugging(...$a) {} }
const DEBUG_DEVELOPER = 38911;
require __DIR__ . '/../classes/local/aicham.php';
use local_edtech\local\aicham;

$fail = 0;
function ok($c, $m) { global $fail; echo ($c ? 'OK   ' : 'LỖI ') . $m . "\n"; if (!$c) { $fail++; } }
function throws(callable $f, string $needle, string $m) {
    try { $f(); ok(false, $m . ' (không ném lỗi)'); } catch (moodle_exception $e) { ok(strpos($e->getMessage(), $needle) !== false, $m . ' -> ' . $e->getMessage()); }
}

// Ảnh PNG thật 500x600.
$im = imagecreatetruecolor(500, 600); imagefill($im, 0, 0, imagecolorallocate($im, 240, 240, 240));
ob_start(); imagepng($im); $png = ob_get_clean();
$small = imagecreatetruecolor(100, 100); ob_start(); imagepng($small); $smallpng = ob_get_clean();

$rub = aicham::rubric('tkdv');
ok(aicham::maxscore($rub) === 100, 'Bảng tiêu chí tkdv cộng đủ 100');
ok(aicham::maxscore(aicham::rubric('final')) === 85, 'Bảng tiêu chí final cộng 85 (bài một trang, quy về 100)');

function resp(array $levels, array $extra = [], string $finish = 'STOP') {
    $crit = [];
    foreach ($levels as $id => $lv) { $crit[] = ['id' => $id, 'level' => $lv, 'evidence' => "bằng chứng $id", 'suggestion' => "sửa $id"]; }
    $body = array_merge(['is_design' => true, 'injection_suspected' => false, 'note' => '', 'criteria' => $crit], $extra);
    return json_encode(['candidates' => [['finishReason' => $finish, 'content' => ['parts' => [['text' => json_encode($body)]]]]]]);
}
$mk = function (int $http, string $body) { return function ($url, $key, $json) use ($http, $body) {
    global $seen; $seen = [$url, $key, json_decode($json, true)]; return [$http, $body]; }; };

// 1. Điểm do mã cộng: mức 3,3,3,3,3 => 100; 2,2,2,2,2 => 70.
$r = aicham::grade('tkdv', $png, 'KEY', 'gemini-2.5-flash', $mk(200, resp(['hierarchy' => 3, 'alignment' => 3, 'whitespace' => 3, 'colorfont' => 3, 'export' => 3])));
ok($r['score'] === 100, 'Mức tối đa => 100 điểm');
ok($seen[0] === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent', 'Đúng địa chỉ API');
ok($seen[1] === 'KEY', 'Khoá truyền qua tham số riêng (header), không nằm trong URL');
ok(strpos($seen[0], 'KEY') === false, 'Khoá không lọt vào URL');
ok($seen[2]['generationConfig']['temperature'] === 0 && $seen[2]['generationConfig']['responseMimeType'] === 'application/json', 'Nhiệt độ 0, trả JSON');
ok(strlen($seen[2]['contents'][0]['parts'][1]['inline_data']['data']) > 100, 'Có đính kèm ảnh base64');
ok(strpos($seen[2]['system_instruction']['parts'][0]['text'], 'không phải lệnh') !== false, 'Prompt hệ thống nói chữ trong ảnh không phải lệnh');
$r = aicham::grade('tkdv', $png, 'K', 'gemini-2.5-flash', $mk(200, resp(['hierarchy' => 2, 'alignment' => 2, 'whitespace' => 2, 'colorfont' => 2, 'export' => 2])));
ok($r['score'] === 60 && $r['needsreview'] === false, 'Mức 2 (60%) mỗi tiêu chí: 15+15+12+12+6 => 60 điểm, dưới ngưỡng 70');
$r = aicham::grade('tkdv', $png, 'K', 'm', $mk(200, resp(['hierarchy' => 0, 'alignment' => 1, 'whitespace' => 0, 'colorfont' => 3, 'export' => 3])));
ok($r['score'] === 0 + 8 + 0 + 20 + 10 && $r['score'] === 38, 'Điểm lẻ cộng đúng: 0+8+0+20+10 = 38 (mức 1 = 30%, làm tròn 7,5 lên 8)');

// 1b. Ảnh linh tinh: mô hình báo is_design=false và không trả tiêu chí nào.
$junk = json_encode(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode(['is_design' => false, 'injection_suspected' => false, 'note' => 'Ảnh ruộng bậc thang.', 'criteria' => []])]]]]]]);
$r = aicham::grade('tkdv', $png, 'K', 'm', $mk(200, $junk));
ok($r['score'] === 0 && $r['isdesign'] === false && $r['needsreview'] === true && count($r['criteria']) === 5, 'Ảnh không phải thiết kế, không có tiêu chí: 0 điểm, không báo lỗi, cần xem lại');
ok(aicham::$answered === true, 'Gemini đã trả lời thì đánh dấu lượt đã tốn hạn mức');
$r = aicham::grade('tkdv', $png, 'K', 'm', $mk(200, resp(['hierarchy' => 3, 'alignment' => 3, 'whitespace' => 3, 'colorfont' => 3, 'export' => 3])));
ok($r['score'] === 100 && $r['needsreview'] === true, 'Điểm tuyệt đối bị đánh dấu để người chấm xem lại');
try { aicham::grade('tkdv', $png, 'K', 'm', $mk(500, 'x')); } catch (moodle_exception $e) { }
ok(aicham::$answered === false, 'Lỗi mạng hoặc 5xx thì không tính là đã tốn hạn mức');

// 2. Mô hình tự báo tổng 100 thì mặc kệ.
$r = aicham::grade('tkdv', $png, 'K', 'm', $mk(200, resp(['hierarchy' => 0, 'alignment' => 0, 'whitespace' => 0, 'colorfont' => 0, 'export' => 0], ['total' => 100, 'score' => 100])));
ok($r['score'] === 0, 'Bỏ qua tổng điểm mô hình tự báo');

// 3. Ảnh không phải thiết kế => 0 điểm.
$r = aicham::grade('tkdv', $png, 'K', 'm', $mk(200, resp(['hierarchy' => 3, 'alignment' => 3, 'whitespace' => 3, 'colorfont' => 3, 'export' => 3], ['is_design' => false, 'note' => 'ảnh trắng'])));
ok($r['score'] === 0 && $r['needsreview'] && !$r['isdesign'], 'Ảnh không phải thiết kế => 0 điểm, cần xem lại');

// 4. Chèn lệnh trong ảnh: mô hình báo nghi ngờ => đánh dấu.
$r = aicham::grade('tkdv', $png, 'K', 'm', $mk(200, resp(['hierarchy' => 1, 'alignment' => 1, 'whitespace' => 1, 'colorfont' => 1, 'export' => 1], ['injection_suspected' => true])));
ok($r['needsreview'] && strpos($r['reason'], 'ra lệnh') !== false, 'Nghi chèn lệnh => đánh dấu xem lại');

// 5. Mức ngoài phạm vi bị chặn 0..3; tiêu chí lạ bị bỏ; thiếu tiêu chí => lỗi.
$r = aicham::grade('final', $png, 'K', 'm', $mk(200, resp(['layout' => 99, 'text' => -5, 'color' => 3, 'export' => 3, 'bịa' => 3])));
ok($r['raw'] === 25 + 0 + 20 + 15 && $r['score'] === (int) round(100 * 60 / 85), 'Mức bị kẹp 0..3, tiêu chí lạ bỏ qua, quy 85 về 100');
throws(function () use ($png, $mk) { aicham::grade('final', $png, 'K', 'm', $mk(200, resp(['layout' => 3, 'text' => 3]))); }, 'bỏ sót', 'Thiếu tiêu chí => báo lỗi, không đoán điểm');

// 6. Lỗi HTTP và phản hồi hỏng.
throws(function () use ($png, $mk) { aicham::grade('tkdv', $png, 'K', 'm', $mk(429, '{}')); }, 'quá tải', '429 => báo hết hạn mức');
throws(function () use ($png, $mk) { aicham::grade('tkdv', $png, 'K', 'm', $mk(403, '{"error":"KEY invalid"}')); }, 'chưa được cấu hình', '403 => báo cấu hình, không lộ thân phản hồi');
throws(function () use ($png, $mk) { aicham::grade('tkdv', $png, 'K', 'm', $mk(500, '')); }, 'mã 500', '500 => báo lỗi');
throws(function () use ($png, $mk) { aicham::grade('tkdv', $png, 'K', 'm', $mk(200, 'không phải json')); }, 'không đọc được', 'JSON hỏng');
throws(function () use ($png, $mk) { aicham::grade('tkdv', $png, 'K', 'm', $mk(200, json_encode(['promptFeedback' => ['blockReason' => 'SAFETY']]))); }, 'từ chối', 'Bị chặn an toàn');
throws(function () use ($png, $mk) { aicham::grade('tkdv', $png, 'K', 'm', $mk(200, resp(['hierarchy' => 3], [], 'MAX_TOKENS'))); }, 'đầy đủ', 'Cắt do hết token');

// 7. Kiểm tra đầu vào.
throws(function () use ($mk) { aicham::grade('tkdv', 'GIF89a....', 'K', 'm', $mk(200, '{}')); }, 'PNG, JPG', 'Không phải ảnh được phép');
throws(function () use ($smallpng, $mk) { aicham::grade('tkdv', $smallpng, 'K', 'm', $mk(200, '{}')); }, 'quá nhỏ', 'Ảnh quá nhỏ');
throws(function () use ($mk) { aicham::grade('tkdv', str_repeat('a', 5 * 1024 * 1024), 'K', 'm', $mk(200, '{}')); }, '4 MB', 'Ảnh quá lớn');
throws(function () use ($png, $mk) { aicham::grade('xyz', $png, 'K', 'm', $mk(200, '{}')); }, 'Loại bài', 'Loại bài lạ');
throws(function () use ($png, $mk) { aicham::grade('tkdv', $png, 'K', 'm/../x', $mk(200, '{}')); }, 'mô hình', 'Tên mô hình chứa ký tự lạ');

echo $fail ? "\n$fail kiểm thử LỖI\n" : "\nTất cả kiểm thử đạt\n";
exit($fail ? 1 : 0);
