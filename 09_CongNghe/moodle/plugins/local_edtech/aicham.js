/* Trang AI nhận xét bài nộp: chọn ảnh, chờ có tiến trình, vẽ vùng lỗi lên ảnh. Chữ do AI trả về luôn đi qua textContent. */
(function () {
  'use strict';
  var C = window.AICHAM || {}, $ = function (id) { return document.getElementById(id); };
  var form = $('ai-form'); if (!form) return;
  var file = null, left = C.left, busy = false, timer = null, thumbUrl = '';
  var MAXB = 4 * 1024 * 1024, OKT = ['image/png', 'image/jpeg', 'image/webp'];
  var COLORS = ['#e5484d', '#f08a24', '#d9a400', '#2ba463'];   // mức 0..3

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function err(m) { var e = $('ai-err'); e.hidden = !m; e.textContent = m || ''; }
  function leftText() { $('ai-left').textContent = C.unlimited ? 'Quản trị viên: không giới hạn lượt.' : (C.peruser > 0 ? 'Bạn còn ' + left + ' lượt trong 24 giờ.' : ''); }
  function refresh() { $('ai-go').disabled = busy || !file || !$('ai-consent').checked || (C.peruser > 0 && left <= 0); }

  function pick(f) {
    err('');
    if (!f) return;
    if (OKT.indexOf(f.type) < 0) { err('Chỉ nhận ảnh PNG, JPG hoặc WebP.'); return; }
    if (f.size > MAXB) { err('Ảnh lớn quá 4 MB. Hãy xuất lại ở kích thước nhỏ hơn.'); return; }
    var u = URL.createObjectURL(f), im = new Image();
    im.onload = function () {
      if (Math.min(im.naturalWidth, im.naturalHeight) < 400) { URL.revokeObjectURL(u); err('Ảnh quá nhỏ (cạnh ngắn cần từ 400px). Hãy xuất lại từ Canva ở kích thước lớn hơn.'); return; }
      if (thumbUrl) URL.revokeObjectURL(thumbUrl);
      thumbUrl = u; file = f; $('ai-thumb').src = u; $('ai-thumb').hidden = false; $('ai-drop').classList.add('has-file'); refresh();
    };
    im.onerror = function () { URL.revokeObjectURL(u); err('Không đọc được ảnh này.'); };
    im.src = u;
  }
  $('ai-file').addEventListener('change', function (e) { pick(e.target.files[0]); });
  ['dragenter', 'dragover'].forEach(function (n) { $('ai-drop').addEventListener(n, function (e) { e.preventDefault(); $('ai-drop').classList.add('is-over'); }); });
  ['dragleave', 'drop'].forEach(function (n) { $('ai-drop').addEventListener(n, function (e) { e.preventDefault(); $('ai-drop').classList.remove('is-over'); }); });
  $('ai-drop').addEventListener('drop', function (e) { pick(e.dataTransfer.files[0]); });
  $('ai-consent').addEventListener('change', refresh);

  // ---- chờ: tiến trình mô phỏng (không biết thời gian thật) + đồng hồ ----
  function startWait() {
    var t0 = Date.now(), steps = [[0, 'Đang gửi ảnh…'], [3, 'AI đang xem bố cục và chữ…'], [10, 'AI đang chấm từng tiêu chí…'], [25, 'Vẫn đang chờ Gemini trả lời…']];
    $('ai-wait').hidden = false; form.hidden = true; $('ai-res').hidden = true;
    timer = setInterval(function () {
      var s = Math.round((Date.now() - t0) / 1000), t = steps[0][1];
      steps.forEach(function (x) { if (s >= x[0]) t = x[1]; });
      $('ai-wait-t').textContent = t;
      $('ai-bar-i').style.width = Math.min(92, 4 + 88 * (1 - Math.exp(-s / 14))) + '%';
      $('ai-wait-time').textContent = 'Đã chờ ' + s + ' giây';
    }, 500);
  }
  function stopWait() { clearInterval(timer); $('ai-wait').hidden = true; $('ai-bar-i').style.width = '4%'; }

  form.addEventListener('submit', function (e) {
    e.preventDefault(); if (busy || !file) return;
    err(''); busy = true; refresh();
    var fd = new FormData();
    fd.append('ajax', 1); fd.append('sesskey', C.sesskey); fd.append('consent', 1); fd.append('image', file);
    fd.append('kind', form.querySelector('input[name=kind]:checked').value);
    var ctl = new AbortController(), to = setTimeout(function () { ctl.abort(); }, 100000);
    startWait();
    fetch(C.url, { method: 'POST', body: fd, credentials: 'same-origin', signal: ctl.signal })
      .then(function (r) { return r.text(); })
      .then(function (t) { var j; try { j = JSON.parse(t); } catch (x) { throw new Error('Máy chủ trả về dữ liệu lạ. Hãy tải lại trang rồi thử lại.'); } return j; })
      .then(function (j) {
        clearTimeout(to); stopWait(); busy = false;
        if (!j.ok) { form.hidden = false; err(j.error || 'Có lỗi, hãy thử lại.'); refresh(); return; }
        left = j.left; leftText(); show(j); refresh();
      })
      .catch(function (x) {
        clearTimeout(to); stopWait(); busy = false; form.hidden = false;
        err(x.name === 'AbortError' ? 'Chờ quá lâu mà chưa có kết quả. Hãy thử lại sau ít phút (lượt này chưa bị tính).' : (x.message || 'Mất kết nối, hãy thử lại.'));
        refresh();
      });
  });

  // ---- kết quả ----
  function verdict(s) { return s >= 85 ? 'Rất tốt' : s >= 70 ? 'Khá tốt, sửa thêm vài chỗ' : s >= 50 ? 'Cần sửa nhiều chỗ' : 'Cần làm lại phần lớn'; }
  function box(p, big) {
    var c = p.c, b = el('div', 'ai-box'); b.style.setProperty('--c', p.col);
    b.style.top = c.box[0] / 10 + '%'; b.style.left = c.box[1] / 10 + '%'; b.style.height = (c.box[2] - c.box[0]) / 10 + '%'; b.style.width = (c.box[3] - c.box[1]) / 10 + '%';
    b.appendChild(el('b', '', String(p.num))); b.setAttribute('title', c.name); if (big) b.tabIndex = 0; return b;
  }
  function openBig(pins, kind) {
    var m = el('div', 'ai-modal'); m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true'); m.setAttribute('aria-label', 'Xem ảnh phóng to');
    var bar = el('div', 'ai-modal__bar'), full = el('button', 'ai-mbtn', 'Xem cỡ gốc'), close = el('button', 'ai-mbtn ai-mbtn--x', 'Đóng (Esc)');
    full.type = 'button'; close.type = 'button'; bar.appendChild(el('span', 'ai-modal__t', 'Bài của bạn · ' + kind)); bar.appendChild(full); bar.appendChild(close);
    var scroll = el('div', 'ai-modal__scroll'), stage = el('div', 'ai-stage ai-stage--big'), img = el('img'); img.src = thumbUrl; img.alt = 'Bài của bạn, ảnh lớn'; stage.appendChild(img);
    var cap = el('div', 'ai-modal__cap'); cap.appendChild(el('span', 'edtech-muted', pins.length ? 'Bấm vào khung số trên ảnh để đọc nhận xét về vùng đó.' : 'AI không chỉ vùng cụ thể nào lần này.'));
    var cur = null;
    pins.forEach(function (p) {
      var b = box(p, true);
      function pick() {
        if (cur) cur.classList.remove('is-on'); cur = b; b.classList.add('is-on'); cap.textContent = '';
        var h = el('div', 'ai-cap__h'), nb = el('span', 'ai-crit__n', String(p.num)); nb.style.setProperty('--c', p.col); h.appendChild(nb); h.appendChild(el('b', '', p.c.name + ' (' + p.c.points + '/' + p.c.max + ')')); cap.appendChild(h);
        var a = el('p'); a.appendChild(el('b', '', 'AI thấy: ')); a.appendChild(document.createTextNode(p.c.evidence)); cap.appendChild(a);
        var s = el('p'); s.appendChild(el('b', '', 'Nên sửa: ')); s.appendChild(document.createTextNode(p.c.suggestion)); cap.appendChild(s);
      }
      b.addEventListener('click', pick); b.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(); } });
      stage.appendChild(b);
    });
    scroll.appendChild(stage); m.appendChild(bar); m.appendChild(scroll); m.appendChild(cap); document.body.appendChild(m);
    function end() { document.removeEventListener('keydown', key); m.remove(); document.body.classList.remove('ai-noscroll'); }
    function key(e) { if (e.key === 'Escape') end(); }
    document.addEventListener('keydown', key); document.body.classList.add('ai-noscroll');
    close.addEventListener('click', end); m.addEventListener('click', function (e) { if (e.target === m || e.target === scroll) end(); });
    full.addEventListener('click', function () { var on = m.classList.toggle('is-full'); full.textContent = on ? 'Vừa màn hình' : 'Xem cỡ gốc'; });
    close.focus();
  }
  function notDesign(r, root) {
    var card = el('div', 'ai-card ai-wait'); card.appendChild(el('h3', '', 'Ảnh này không giống một bài thiết kế'));
    card.appendChild(el('p', 'edtech-muted', r.note || 'AI không thấy poster, slide hay infographic trong ảnh.'));
    card.appendChild(el('p', '', 'Hãy mở bài làm trong Canva, chọn Chia sẻ, Tải xuống, định dạng PNG rồi tải ảnh đó lên. Lượt này vẫn được tính.'));
    var again = el('button', 'ea-btn', 'Chọn ảnh khác'); again.type = 'button';
    again.addEventListener('click', function () { root.hidden = true; form.hidden = false; });
    card.appendChild(again); root.appendChild(card); root.hidden = false; root.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  function show(j) {
    var r = j.result, root = $('ai-res'); root.textContent = '';
    if (r.isdesign === false) { return notDesign(r, root); }
    var wrap = el('div', 'ai-result'), pic = el('div', 'ai-pic'), stage = el('div', 'ai-stage'), img = el('img'); img.src = thumbUrl; img.alt = 'Bài của bạn kèm vùng AI đánh dấu';
    stage.appendChild(img); pic.appendChild(stage);
    var side = el('div', 'ai-side'), sc = el('div', 'ai-score'), ring = el('div', 'ai-ring'); ring.style.setProperty('--p', r.score);
    ring.style.setProperty('--c', r.score >= 70 ? COLORS[3] : r.score >= 50 ? COLORS[2] : COLORS[0]); ring.appendChild(el('span', '', String(r.score)));
    var st = el('div'); st.appendChild(el('h3', '', verdict(r.score))); st.appendChild(el('p', '', 'Điểm tham khảo ' + r.score + '/100 · ' + j.kind));
    sc.appendChild(ring); sc.appendChild(st); side.appendChild(sc);
    if (r.needsreview) side.appendChild(el('p', 'ai-warn', 'Nên nhờ người chấm xem lại: ' + r.reason + '.'));
    if (r.note) side.appendChild(el('p', 'ai-note', r.note));
    var cards = [], boxes = [], pins = [], n = 0, nobox = 0;
    function on(i, v) { if (cards[i]) cards[i].classList.toggle('is-on', v); if (boxes[i]) boxes[i].classList.toggle('is-on', v); }
    r.criteria.forEach(function (c, i) {
      var col = COLORS[c.level], card = el('div', 'ai-crit'); card.style.setProperty('--c', col);
      var top = el('div', 'ai-crit__top'), badge;
      if (c.box) { n++; badge = el('span', 'ai-crit__n', String(n)); } else { badge = el('span', 'ai-crit__n is-none', '·'); nobox++; }
      badge.style.setProperty('--c', col);
      top.appendChild(badge); top.appendChild(el('span', 'ai-crit__name', c.name)); top.appendChild(el('span', 'ai-crit__pts', c.points + '/' + c.max)); card.appendChild(top);
      var m = el('div', 'ai-meter'), mi = el('i'); mi.style.width = (c.max ? 100 * c.points / c.max : 0) + '%'; m.appendChild(mi); card.appendChild(m);
      var p1 = el('p'); p1.appendChild(el('b', '', 'AI thấy: ')); p1.appendChild(document.createTextNode(c.evidence)); card.appendChild(p1);
      if (c.level < 3) { var p2 = el('p'); p2.appendChild(el('b', '', 'Nên sửa: ')); p2.appendChild(document.createTextNode(c.suggestion + (c.relearn ? ' (ôn lại: ' + c.relearn + ')' : ''))); card.appendChild(p2); }
      cards[i] = card; side.appendChild(card);
      card.addEventListener('mouseenter', function () { on(i, true); }); card.addEventListener('mouseleave', function () { on(i, false); });
      if (c.box) { pins.push({ i: i, c: c, col: col, num: n, card: card }); }
    });
    pins.forEach(function (p) {
      var b = box(p, false); stage.appendChild(b); boxes[p.i] = b;
      b.addEventListener('mouseenter', function () { on(p.i, true); }); b.addEventListener('mouseleave', function () { on(p.i, false); });
      b.addEventListener('click', function () { p.card.scrollIntoView({ behavior: 'smooth', block: 'center' }); });
    });
    var zoom = el('button', 'ai-zoom', '🔍 Phóng to để xem kỹ'); zoom.type = 'button';
    zoom.addEventListener('click', function () { openBig(pins, j.kind); });
    pic.insertBefore(zoom, stage);
    if (!n) pic.appendChild(el('p', 'ai-nobox', 'AI chưa chỉ được vùng cụ thể nào trên ảnh lần này. Hãy đọc nhận xét ở bên phải.'));
    else if (nobox) pic.appendChild(el('p', 'ai-nobox', 'Tiêu chí có dấu chấm là tiêu chí chung cho cả bài, không gắn với một vùng.'));
    var redo = el('div', 'ai-redo'), again = el('button', 'ea-btn', 'Chấm ảnh khác'); again.type = 'button';
    again.addEventListener('click', function () { root.hidden = true; form.hidden = false; window.scrollTo({ top: 0, behavior: 'smooth' }); });
    redo.appendChild(again); redo.appendChild(el('span', 'ai-left', 'Sửa bài trong Canva, xuất lại PNG rồi chấm lại để so sánh.')); side.appendChild(redo);
    wrap.appendChild(pic); wrap.appendChild(side); root.appendChild(wrap); root.hidden = false; root.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  leftText(); refresh();
})();
