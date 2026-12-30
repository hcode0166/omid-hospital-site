(function () {
	'use strict';

	// 1. Lovable v10 3D Showcase Hero Slider (Synced Stage + Ambient Background + Progress Dots + Swipe)
	const v10Hero = document.querySelector('[data-v10-slider]');
	if (v10Hero) {
		const stageSlides = Array.from(v10Hero.querySelectorAll('[data-v10-slide]'));
		const bgSlides = Array.from(v10Hero.querySelectorAll('[data-v10-bg]'));
		const dots = Array.from(v10Hero.querySelectorAll('[data-v10-goto]'));
		const prevBtn = v10Hero.querySelector('[data-v10-prev]');
		const nextBtn = v10Hero.querySelector('[data-v10-next]');
		const INTERVAL = 6000;
		let current = 0;
		let timer = null;
		let paused = false;

		function goTo(index) {
			if (!stageSlides.length) return;
			current = (index + stageSlides.length) % stageSlides.length;

			stageSlides.forEach(function (sl, i) {
				const active = i === current;
				sl.classList.toggle('is-active', active);
				sl.setAttribute('aria-hidden', active ? 'false' : 'true');
			});
			bgSlides.forEach(function (bg, i) {
				bg.classList.toggle('is-active', i === current);
			});
			dots.forEach(function (d, i) {
				const active = i === current;
				d.classList.remove('is-active');
				d.setAttribute('aria-selected', active ? 'true' : 'false');
				if (active) {
					void d.offsetWidth;
					d.classList.add('is-active');
				}
			});
			restartTimer();
		}

		function restartTimer() {
			if (timer) clearTimeout(timer);
			if (paused) return;
			timer = setTimeout(function () { goTo(current + 1); }, INTERVAL);
		}

		dots.forEach(function (d) {
			d.addEventListener('click', function () {
				const idx = parseInt(d.getAttribute('data-v10-goto'), 10);
				if (!isNaN(idx)) goTo(idx);
			});
		});
		if (prevBtn) prevBtn.addEventListener('click', function () { goTo(current - 1); });
		if (nextBtn) nextBtn.addEventListener('click', function () { goTo(current + 1); });

		v10Hero.addEventListener('mouseenter', function () {
			paused = true;
			v10Hero.classList.add('is-paused');
			if (timer) clearTimeout(timer);
		});
		v10Hero.addEventListener('mouseleave', function () {
			paused = false;
			v10Hero.classList.remove('is-paused');
			restartTimer();
		});
		v10Hero.addEventListener('focusin', function () {
			paused = true;
			v10Hero.classList.add('is-paused');
			if (timer) clearTimeout(timer);
		});
		v10Hero.addEventListener('focusout', function (e) {
			if (!v10Hero.contains(e.relatedTarget)) {
				paused = false;
				v10Hero.classList.remove('is-paused');
				restartTimer();
			}
		});

		let touchStartX = 0;
		const viewport = v10Hero.querySelector('.v10-stage-viewport');
		if (viewport) {
			viewport.addEventListener('touchstart', function (e) {
				if (e.touches && e.touches.length) touchStartX = e.touches[0].clientX;
			}, { passive: true });
			viewport.addEventListener('touchend', function (e) {
				if (!e.changedTouches || !e.changedTouches.length) return;
				const dx = e.changedTouches[0].clientX - touchStartX;
				if (Math.abs(dx) > 42) {
					const isRtl = document.documentElement.getAttribute('dir') !== 'ltr';
					goTo(dx > 0 ? (isRtl ? current + 1 : current - 1) : (isRtl ? current - 1 : current + 1));
				}
			}, { passive: true });
		}

		restartTimer();
	}

	// 2. Interactive 5-Star Patient Satisfaction Survey (Saves via WordPress AJAX)
	const surveyForm = document.getElementById('omid-satisfaction-form');
	if (surveyForm) {
		const rateRows = Array.from(surveyForm.querySelectorAll('.v9-rate-row'));

		function paintRow(row, val) {
			const stars = Array.from(row.querySelectorAll('.v9-star'));
			const hidden = row.querySelector('input[type="hidden"]');
			if (hidden) hidden.value = String(val);
			stars.forEach(function (s) {
				const sv = parseInt(s.getAttribute('data-star-val'), 10) || 0;
				const on = val > 0 && sv <= val;
				s.classList.toggle('is-on', on);
				s.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			if (val > 0) row.classList.remove('is-invalid');
		}

		function resetAllStars() {
			rateRows.forEach(function (row) {
				paintRow(row, 0);
				row.classList.remove('is-invalid');
			});
		}

		rateRows.forEach(function (row) {
			const stars = Array.from(row.querySelectorAll('.v9-star'));
			stars.forEach(function (btn) {
				btn.addEventListener('click', function () {
					const val = parseInt(btn.getAttribute('data-star-val'), 10) || 0;
					paintRow(row, val);
					const mb = document.getElementById('omid-survey-msg');
					if (mb && mb.dataset.msgType === 'error') {
						mb.style.display = 'none';
						mb.textContent = '';
						delete mb.dataset.msgType;
					}
				});
			});
		});

		const msgBox = document.getElementById('omid-survey-msg');
		surveyForm.setAttribute('novalidate', 'novalidate');
		surveyForm.addEventListener('submit', async function (e) {
			e.preventDefault();
			const rRec = parseInt((surveyForm.querySelector('input[name="rate_reception"]') || {}).value || '0', 10) || 0;
			const rDoc = parseInt((surveyForm.querySelector('input[name="rate_doctor"]') || {}).value || '0', 10) || 0;
			const rNur = parseInt((surveyForm.querySelector('input[name="rate_nursing"]') || {}).value || '0', 10) || 0;
			const rHyg = parseInt((surveyForm.querySelector('input[name="rate_hygiene"]') || {}).value || '0', 10) || 0;

			let missingRatings = false;
			rateRows.forEach(function (row) {
				const h = row.querySelector('input[type="hidden"]');
				const v = parseInt((h && h.value) || '0', 10) || 0;
				if (v < 1 || v > 5) {
					row.classList.add('is-invalid');
					missingRatings = true;
				} else {
					row.classList.remove('is-invalid');
				}
			});

			if (missingRatings || rRec < 1 || rDoc < 1 || rNur < 1 || rHyg < 1) {
				if (msgBox) {
					msgBox.dataset.msgType = 'error';
					msgBox.style.display = 'block';
					msgBox.style.background = 'rgba(239, 68, 68, 0.2)';
					msgBox.style.color = '#fca5a5';
					msgBox.style.border = '1px solid rgba(248, 113, 113, 0.42)';
					msgBox.textContent = 'لطفاً پیش از ثبت نظرسنجی، برای هر ۴ شاخص بین ۱ تا ۵ ستاره انتخاب کنید.';
				}
				return;
			}

			const avg = ((rRec + rDoc + rNur + rHyg) / 4).toFixed(1);

			const nameVal = ((surveyForm.querySelector('input[name="survey_name"]') || {}).value || '').trim() || 'مراجعه‌کننده بیمارستان امید';
			const deptVal = ((surveyForm.querySelector('input[name="survey_dept"]') || {}).value || '').trim() || 'عمومی';
			const noteVal = ((surveyForm.querySelector('input[name="survey_note"]') || {}).value || '').trim();

			const summaryMsg =
				'امتیاز میانگین: ' + avg + ' از ۵ | ' +
				'پذیرش: ' + rRec + '/5 · پزشک: ' + rDoc + '/5 · پرستاری: ' + rNur + '/5 · امکانات و بهداشت: ' + rHyg + '/5' +
				(noteVal ? ' — نظر بیمار: ' + noteVal : '');

			if (msgBox) {
				msgBox.dataset.msgType = 'info';
				msgBox.style.display = 'block';
				msgBox.style.background = 'rgba(59, 158, 255, 0.16)';
				msgBox.style.color = '#93c5fd';
				msgBox.style.border = '1px solid rgba(96, 179, 255, 0.36)';
				msgBox.textContent = 'در حال ثبت امتیاز شما در سامانه بهبود کیفیت...';
			}

			const fd = new FormData();
			fd.append('action', 'omid_submit_inquiry');
			fd.append('nonce', (window.OMID_APP && window.OMID_APP.nonce) ? window.OMID_APP.nonce : '');
			fd.append('inquiry_type', 'feedback');
			fd.append('department_name', deptVal);
			fd.append('full_name', nameVal);
			fd.append('phone', 'نظرسنجی آنلاین');
			fd.append('rating_reception', String(rRec));
			fd.append('rating_doctor', String(rDoc));
			fd.append('rating_nursing', String(rNur));
			fd.append('rating_facility', String(rHyg));
			fd.append('subject', 'نظرسنجی رضایتمندی بیماران (میانگین ' + avg + ' از ۵)');
			fd.append('message', summaryMsg);

			try {
				const ajaxUrl = (window.OMID_APP && window.OMID_APP.ajaxUrl) ? window.OMID_APP.ajaxUrl : '/omid/wp-admin/admin-ajax.php';
				const res = await fetch(ajaxUrl, { method: 'POST', body: fd });
				const json = await res.json();
				if (json && json.success) {
					if (msgBox) {
						msgBox.style.background = 'rgba(16, 185, 129, 0.2)';
						msgBox.style.color = '#6ee7b7';
						msgBox.style.border = '1px solid rgba(52, 211, 153, 0.38)';
						msgBox.textContent = (json.data && json.data.message) ? json.data.message : 'سپاس از شما؛ نظرسنجی با موفقیت در واحد کیفیت ثبت شد.';
					}
					surveyForm.reset();
					resetAllStars();
				} else {
					if (msgBox) {
						msgBox.style.background = 'rgba(239, 68, 68, 0.2)';
						msgBox.style.color = '#fca5a5';
						msgBox.style.border = '1px solid rgba(248, 113, 113, 0.38)';
						msgBox.textContent = (json && json.data && json.data.message) ? json.data.message : 'خطا در ثبت نظرسنجی. لطفاً مجدداً تلاش کنید.';
					}
				}
			} catch (_) {
				if (msgBox) {
					msgBox.style.background = 'rgba(239, 68, 68, 0.2)';
					msgBox.style.color = '#fca5a5';
					msgBox.style.border = '1px solid rgba(248, 113, 113, 0.38)';
					msgBox.textContent = 'خطا در برقراری ارتباط با سرور. لطفاً دوباره تلاش کنید.';
				}
			}
		});
	}
})();
