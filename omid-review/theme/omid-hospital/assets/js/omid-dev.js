/* Omid dev features 2026-12-27 */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- Stories ---------- */
  var stories = $$('[data-story-open]');
  var viewer = $('#omid-story-viewer');
  if (stories.length && viewer) {
    var idx = 0, timer = null;
    var bar = $('#omid-story-bar');
    function show(i) {
      idx = (i + stories.length) % stories.length;
      var s = stories[idx];
      $('#omid-story-img').src = s.dataset.img;
      $('#omid-story-title').textContent = s.dataset.title;
      $('#omid-story-text').textContent = s.dataset.text;
      $('#omid-story-link').href = s.dataset.href;
      viewer.hidden = false;
      document.body.style.overflow = 'hidden';
      bar.style.transition = 'none'; bar.style.width = '0';
      requestAnimationFrame(function () {
        bar.style.transition = 'width 6s linear'; bar.style.width = '100%';
      });
      clearTimeout(timer);
      timer = setTimeout(function () { show(idx + 1); }, 6000);
    }
    function close() { viewer.hidden = true; document.body.style.overflow = ''; clearTimeout(timer); }
    stories.forEach(function (s, i) { s.addEventListener('click', function () { show(i); }); });
    $('[data-story-close]', viewer).addEventListener('click', close);
    $('[data-story-prev]', viewer).addEventListener('click', function () { show(idx - 1); });
    $('[data-story-next]', viewer).addEventListener('click', function () { show(idx + 1); });
    viewer.addEventListener('click', function (e) { if (e.target === viewer) close(); });
    document.addEventListener('keydown', function (e) { if (!viewer.hidden && e.key === 'Escape') close(); });
  }

  /* ---------- Online visit ---------- */
  var ovType = 'video';
  $$('[data-ov-type]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-ov-type]').forEach(function (x) { x.classList.remove('is-active'); });
      b.classList.add('is-active'); ovType = b.dataset.ovType;
    });
  });
  var ovForm = $('#omid-ov-form');
  if (ovForm) {
    ovForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = $('#omid-ov-msg');
      var fd = new FormData(ovForm);
      fd.append('action', 'omid_online_visit');
      fd.append('nonce', window.OmidDev ? OmidDev.nonce : '');
      fd.append('visit_type', ovType);
      msg.textContent = 'در حال ثبت...';
      fetch(window.OmidDev.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          msg.textContent = (j.data && j.data.message) || 'ثبت شد.';
          if (j.success) ovForm.reset();
        })
        .catch(function () { msg.textContent = 'خطا در ارتباط؛ دوباره تلاش کنید.'; });
    });
  }

  /* Camera/mic test */
  var stream = null;
  var startBtn = $('#omid-ov-start');
  if (startBtn) {
    var status = $('#omid-ov-status'), video = $('#omid-ov-video'), empty = $('#omid-ov-empty');
    function setBtns(on) {
      ['omid-ov-mic', 'omid-ov-cam', 'omid-ov-stop'].forEach(function (id) { document.getElementById(id).disabled = !on; });
      startBtn.disabled = on;
    }
    startBtn.addEventListener('click', function () {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        status.textContent = 'مرورگر شما از تست دوربین پشتیبانی نمی‌کند.'; return;
      }
      navigator.mediaDevices.getUserMedia({ video: ovType !== 'audio', audio: true })
        .then(function (s) {
          stream = s; video.srcObject = s; empty.style.display = 'none';
          status.textContent = 'دوربین و میکروفون سالم‌اند؛ برای ویزیت آماده‌اید.';
          setBtns(true);
        })
        .catch(function () { status.textContent = 'دسترسی به دوربین/میکروفون داده نشد؛ مجوز مرورگر را بررسی کنید.'; });
    });
    $('#omid-ov-mic').addEventListener('click', function () {
      if (!stream) return;
      var t = stream.getAudioTracks()[0]; if (!t) return;
      t.enabled = !t.enabled; this.textContent = t.enabled ? 'قطع میکروفون' : 'وصل میکروفون';
    });
    $('#omid-ov-cam').addEventListener('click', function () {
      if (!stream) return;
      var t = stream.getVideoTracks()[0]; if (!t) return;
      t.enabled = !t.enabled; this.textContent = t.enabled ? 'قطع دوربین' : 'وصل دوربین';
    });
    $('#omid-ov-stop').addEventListener('click', function () {
      if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
      stream = null; video.srcObject = null; empty.style.display = 'flex';
      status.textContent = 'تست پایان یافت.'; setBtns(false);
    });
  }

  /* ---------- Guide + chat answers ---------- */
  function guideAnswer(q) {
    var home = window.OmidDev ? OmidDev.home : '/';
    q = q || '';
    if (/نوبت|رزرو|وقت/.test(q)) return 'برای نوبت آنلاین از <a href="' + home + '#appointment">فرم نوبت‌دهی</a> استفاده کنید؛ کد پیگیری همان لحظه صادر می‌شود.';
    if (/بخش|کلینیک/.test(q)) return 'فهرست ۲۵ بخش و کلینیک در <a href="' + home + 'departments/">صفحه بخش‌ها</a> است.';
    if (/پزشک|دکتر/.test(q)) return '۱۹۷ پزشک را در <a href="' + home + 'doctors/">صفحه پزشکان</a> بر اساس نام یا تخصص پیدا کنید.';
    if (/آزمایش|پکس|تصویر|MRI|سی‌تی/.test(q)) return 'جواب آزمایش و تصاویر PACS از دکمه «جواب آزمایش» بالای صفحه در دسترس است.';
    if (/ویزیت آنلاین|ویدیو|چت/.test(q)) return 'درخواست ویزیت ویدیویی، صوتی یا چت را در <a href="' + home + '#online-visit">بخش ویزیت آنلاین</a> ثبت کنید.';
    if (/تور|مجازی|سه‌بعدی|ساختمان/.test(q)) return '<a href="' + home + 'virtual-tour/">تور مجازی</a> و <a href="' + home + 'building-3d/">مدل سه‌بعدی ساختمان</a> آماده مشاهده‌اند.';
    if (/اورژانس|تماس|آدرس/.test(q)) return 'اطلاعات تماس و آدرس در <a href="' + home + 'contact-us/">صفحه تماس</a> است. در وضعیت اورژانسی فوراً تماس بگیرید.';
    if (/بیمه|تعرفه|هزینه/.test(q)) return 'تعرفه‌ها و بیمه‌های طرف قرارداد در صفحه اصلی، بخش «تعرفه‌ها» آمده است.';
    return 'برای نوبت، بخش‌ها، پزشکان، جواب آزمایش یا ویزیت آنلاین بپرسید تا راهنمایی کنم.';
  }
  function pushMsg(box, text, who) {
    var p = document.createElement('p');
    p.className = 'omid-guide-msg is-' + who;
    if (who === 'bot') p.innerHTML = text; else p.textContent = text;
    box.appendChild(p); box.scrollTop = box.scrollHeight;
  }
  var guideBtn = $('#omid-guide-btn'), guidePanel = $('#omid-guide-panel');
  if (guideBtn && guidePanel) {
    var gBody = $('#omid-guide-body');
    guideBtn.addEventListener('click', function () {
      var open = guidePanel.hidden;
      guidePanel.hidden = !open;
      guideBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    $('#omid-guide-close').addEventListener('click', function () { guidePanel.hidden = true; });
    $$('[data-guide]').forEach(function (b) {
      b.addEventListener('click', function () {
        pushMsg(gBody, b.dataset.guide, 'user');
        setTimeout(function () { pushMsg(gBody, guideAnswer(b.dataset.guide), 'bot'); }, 250);
      });
    });
    $('#omid-guide-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var inp = $('#omid-guide-input'), v = inp.value.trim();
      if (!v) return;
      pushMsg(gBody, v, 'user'); inp.value = '';
      setTimeout(function () { pushMsg(gBody, guideAnswer(v), 'bot'); }, 250);
    });
  }
  var ovChatForm = $('#omid-ov-chat-form');
  if (ovChatForm) {
    ovChatForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var inp = $('#omid-ov-chat-input'), v = inp.value.trim(), box = $('#omid-ov-chat');
      if (!v) return;
      pushMsg(box, v, 'user'); inp.value = '';
      setTimeout(function () { pushMsg(box, guideAnswer(v), 'bot'); }, 300);
    });
  }

  /* ---------- Booking wizard (progressive, submit unchanged) ---------- */
  var form = $('#omid-booking-form');
  if (form) {
    var grid = $('.form-grid', form);
    var fields = $$('.form-field', grid);
    var submit = $('button[type="submit"]', form);
    if (grid && fields.length >= 8 && submit) {
      var steps = [
        { title: '۱) بخش و پزشک', idx: [3, 4, 5, 6] },
        { title: '۲) مشخصات بیمار', idx: [0, 1, 2, 7] },
        { title: '۳) بررسی و ثبت', idx: [] }
      ];
      var bar = document.createElement('div');
      bar.className = 'omid-wizard-bar';
      steps.forEach(function (s) {
        var sp = document.createElement('span'); sp.textContent = s.title; bar.appendChild(sp);
      });
      form.insertBefore(bar, grid);
      var review = document.createElement('div');
      review.className = 'omid-wizard-review'; review.style.display = 'none';
      grid.after(review);
      var nav = document.createElement('div');
      nav.className = 'omid-wizard-nav';
      nav.innerHTML = '<button type="button" class="btn btn-outline" data-wiz-back>قبلی</button>' +
        '<button type="button" class="btn btn-primary" data-wiz-next>مرحله بعد</button>';
      review.after(nav);
      var notesField = $$('.form-field', form).filter(function (f) { return !grid.contains(f); })[0];
      var cur = 0;
      function labelOf(field) {
        var l = $('label', field); return l ? l.textContent.replace('*', '').trim() : '';
      }
      function valueOf(field) {
        var el = $('input,select,textarea', field);
        if (!el) return '';
        return el.tagName === 'SELECT' ? (el.options[el.selectedIndex] || {}).text : el.value;
      }
      function render() {
        steps.forEach(function (s, si) {
          bar.children[si].className = si === cur ? 'is-active' : (si < cur ? 'is-done' : '');
        });
        fields.forEach(function (f, fi) {
          f.style.display = steps[cur].idx.indexOf(fi) > -1 ? '' : 'none';
        });
        if (notesField) notesField.style.display = cur === 1 ? '' : 'none';
        review.style.display = cur === 2 ? '' : 'none';
        submit.style.display = cur === 2 ? '' : 'none';
        $('[data-wiz-back]', nav).style.display = cur === 0 ? 'none' : '';
        $('[data-wiz-next]', nav).style.display = cur === 2 ? 'none' : '';
        if (cur === 2) {
          var html = '<strong>خلاصه نوبت</strong><br>';
          fields.forEach(function (f) {
            var v = valueOf(f);
            if (v) html += labelOf(f) + ': <b>' + String(v).replace(/</g, '&lt;') + '</b><br>';
          });
          review.innerHTML = html;
        }
      }
      $('[data-wiz-next]', nav).addEventListener('click', function () {
        if (cur < 2) { cur++; render(); form.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
      });
      $('[data-wiz-back]', nav).addEventListener('click', function () {
        if (cur > 0) { cur--; render(); }
      });
      render();
    }
  }
})();
