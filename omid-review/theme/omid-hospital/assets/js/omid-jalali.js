(function () {
	'use strict';

	var MONTHS = [
		'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
		'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
	];
	var WEEKDAYS_SHORT = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
	var WEEKDAYS_FULL = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه', 'شنبه'];

	function toEn(str) {
		return String(str || '')
			.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
			.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
	}

	function toFa(str) {
		return String(str || '').replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[Number(d)]; });
	}

	function pad2(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function g2j(gy, gm, gd) {
		var gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
		var gy2 = gm > 2 ? gy + 1 : gy;
		var days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + gdm[gm - 1];
		var jy = -1595 + (33 * Math.floor(days / 12053));
		days %= 12053;
		jy += 4 * Math.floor(days / 1461);
		days %= 1461;
		if (days > 365) {
			jy += Math.floor((days - 1) / 365);
			days = (days - 1) % 365;
		}
		var jm, jd;
		if (days < 186) {
			jm = 1 + Math.floor(days / 31);
			jd = 1 + (days % 31);
		} else {
			jm = 7 + Math.floor((days - 186) / 30);
			jd = 1 + ((days - 186) % 30);
		}
		return [jy, jm, jd];
	}

	function j2g(jy, jm, jd) {
		jy = Number(jy) + 1595;
		jm = Number(jm);
		jd = Number(jd);
		var days = -355668 + (365 * jy) + (Math.floor(jy / 33) * 8) + Math.floor(((jy % 33) + 3) / 4) + jd + (jm < 7 ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
		var gy = 400 * Math.floor(days / 146097);
		days %= 146097;
		if (days > 36524) {
			gy += 100 * Math.floor(--days / 36524);
			days %= 36524;
			if (days >= 365) days++;
		}
		gy += 4 * Math.floor(days / 1461);
		days %= 1461;
		if (days > 365) {
			gy += Math.floor((days - 1) / 365);
			days = (days - 1) % 365;
		}
		var gd = days + 1;
		var isLeap = ((gy % 4 === 0) && (gy % 100 !== 0)) || (gy % 400 === 0);
		var sal = [0, 31, isLeap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
		var gm = 1;
		for (; gm <= 12 && gd > sal[gm]; gm++) {
			gd -= sal[gm];
		}
		return [gy, gm, gd];
	}

	function isLeapJalali(jy) {
		var g = j2g(jy, 12, 30);
		var j = g2j(g[0], g[1], g[2]);
		return j[0] === Number(jy) && j[1] === 12 && j[2] === 30;
	}

	function daysInMonth(jy, jm) {
		if (jm >= 1 && jm <= 6) return 31;
		if (jm >= 7 && jm <= 11) return 30;
		if (jm === 12) return isLeapJalali(jy) ? 30 : 29;
		return 0;
	}

	function getTodayBounds() {
		var now = new Date();
		var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
		var maxDate = new Date(today.getTime() + 120 * 86400000);
		return { today: today, maxDate: maxDate };
	}

	function parseDate(raw) {
		var s = toEn(raw).trim();
		var m = s.match(/^(1[34]\d{2})[\/\-](\d{1,2})[\/\-](\d{1,2})$/);
		if (m) {
			var jy = Number(m[1]), jm = Number(m[2]), jd = Number(m[3]);
			if (jm < 1 || jm > 12 || jd < 1 || jd > daysInMonth(jy, jm)) return null;
			var g = j2g(jy, jm, jd);
			return { jy: jy, jm: jm, jd: jd, dt: new Date(g[0], g[1] - 1, g[2]) };
		}
		var m2 = s.match(/^(20\d{2})[\-\/](\d{1,2})[\-\/](\d{1,2})$/);
		if (m2) {
			var gy = Number(m2[1]), gm = Number(m2[2]), gd = Number(m2[3]);
			var dt = new Date(gy, gm - 1, gd);
			if (dt.getFullYear() !== gy || dt.getMonth() !== (gm - 1) || dt.getDate() !== gd) return null;
			var j = g2j(gy, gm, gd);
			return { jy: j[0], jm: j[1], jd: j[2], dt: dt };
		}
		return null;
	}

	function isValidBookingDate(raw) {
		var p = parseDate(raw);
		if (!p) return false;
		var b = getTodayBounds();
		return p.dt >= b.today && p.dt <= b.maxDate;
	}

	function formatLabelFa(raw) {
		var p = parseDate(raw);
		if (!p) return String(raw || '');
		var wday = WEEKDAYS_FULL[p.dt.getDay()] || '';
		return toFa(wday + ' ' + p.jd + ' ' + MONTHS[p.jm - 1] + ' ' + p.jy);
	}

	var activePop = null;
	var activeInput = null;

	function closeActive() {
		if (activePop) {
			activePop.hidden = true;
		}
		activePop = null;
		activeInput = null;
	}

	function attach(input) {
		if (!input || input.dataset.omidJcalBound === '1') return;
		input.dataset.omidJcalBound = '1';
		input.setAttribute('autocomplete', 'off');

		var wrap = input.parentElement;
		if (wrap && window.getComputedStyle(wrap).position === 'static') {
			wrap.style.position = 'relative';
		}

		var pop = document.createElement('div');
		pop.className = 'omid-jcal-pop';
		pop.setAttribute('role', 'dialog');
		pop.setAttribute('aria-label', 'تقویم شمسی');
		pop.hidden = true;
		(wrap || document.body).appendChild(pop);

		var bounds = getTodayBounds();
		var todayJ = g2j(bounds.today.getFullYear(), bounds.today.getMonth() + 1, bounds.today.getDate());
		var viewY = todayJ[0];
		var viewM = todayJ[1];

		function syncViewFromValue() {
			var parsed = parseDate(input.value);
			if (parsed) {
				viewY = parsed.jy;
				viewM = parsed.jm;
			} else {
				var b = getTodayBounds();
				var tj = g2j(b.today.getFullYear(), b.today.getMonth() + 1, b.today.getDate());
				viewY = tj[0];
				viewM = tj[1];
			}
		}

		function render() {
			var b = getTodayBounds();
			var tj = g2j(b.today.getFullYear(), b.today.getMonth() + 1, b.today.getDate());
			var sel = parseDate(input.value);
			var totalDays = daysInMonth(viewY, viewM);
			var firstG = j2g(viewY, viewM, 1);
			var firstDt = new Date(firstG[0], firstG[1] - 1, firstG[2]);
			// JS getDay(): 0=Sun..6=Sat -> Persian grid: 0=Sat, 1=Sun, 2=Mon, 3=Tue, 4=Wed, 5=Thu, 6=Fri
			var offset = (firstDt.getDay() + 1) % 7;

			var html =
				'<div class="omid-jcal-head">' +
					'<button type="button" class="omid-jcal-nav" data-jnav="-1" aria-label="ماه قبل">&#8250;</button>' +
					'<strong class="omid-jcal-title">' + MONTHS[viewM - 1] + ' ' + toFa(viewY) + '</strong>' +
					'<button type="button" class="omid-jcal-nav" data-jnav="1" aria-label="ماه بعد">&#8249;</button>' +
				'</div>' +
				'<div class="omid-jcal-weekdays">' +
					WEEKDAYS_SHORT.map(function (w) { return '<span>' + w + '</span>'; }).join('') +
				'</div>' +
				'<div class="omid-jcal-grid">';

			for (var i = 0; i < offset; i++) {
				html += '<span class="omid-jcal-empty"></span>';
			}

			for (var d = 1; d <= totalDays; d++) {
				var g = j2g(viewY, viewM, d);
				var cellDt = new Date(g[0], g[1] - 1, g[2]);
				var disabled = (cellDt < b.today || cellDt > b.maxDate);
				var isToday = (viewY === tj[0] && viewM === tj[1] && d === tj[2]);
				var isSel = (sel && sel.jy === viewY && sel.jm === viewM && sel.jd === d);
				var val = viewY + '/' + pad2(viewM) + '/' + pad2(d);
				var cls = 'omid-jcal-day' + (isToday ? ' is-today' : '') + (isSel ? ' is-selected' : '');
				html += '<button type="button" class="' + cls + '" data-jval="' + val + '"' + (disabled ? ' disabled' : '') + '>' + toFa(d) + '</button>';
			}

			html += '</div>' +
				'<div class="omid-jcal-foot">' +
					'<button type="button" class="omid-jcal-today-btn" data-jtoday="1">امروز (' + toFa(tj[0] + '/' + pad2(tj[1]) + '/' + pad2(tj[2])) + ')</button>' +
					'<button type="button" class="omid-jcal-close-btn" data-jclose="1">بستن</button>' +
				'</div>';

			pop.innerHTML = html;
		}

		function open() {
			if (activePop && activePop !== pop) {
				activePop.hidden = true;
			}
			syncViewFromValue();
			render();
			pop.hidden = false;
			activePop = pop;
			activeInput = input;
		}

		input.addEventListener('focus', open);
		input.addEventListener('click', open);

		pop.addEventListener('click', function (e) {
			e.stopPropagation();
			var nav = e.target.closest('[data-jnav]');
			if (nav) {
				viewM += Number(nav.getAttribute('data-jnav'));
				if (viewM < 1) { viewM = 12; viewY -= 1; }
				if (viewM > 12) { viewM = 1; viewY += 1; }
				render();
				return;
			}
			if (e.target.closest('[data-jtoday]')) {
				var b = getTodayBounds();
				var tj = g2j(b.today.getFullYear(), b.today.getMonth() + 1, b.today.getDate());
				var val = tj[0] + '/' + pad2(tj[1]) + '/' + pad2(tj[2]);
				input.value = val;
				input.dispatchEvent(new Event('input', { bubbles: true }));
				input.dispatchEvent(new Event('change', { bubbles: true }));
				closeActive();
				return;
			}
			if (e.target.closest('[data-jclose]')) {
				closeActive();
				return;
			}
			var dayBtn = e.target.closest('[data-jval]');
			if (dayBtn && !dayBtn.disabled) {
				input.value = dayBtn.getAttribute('data-jval');
				input.dispatchEvent(new Event('input', { bubbles: true }));
				input.dispatchEvent(new Event('change', { bubbles: true }));
				closeActive();
			}
		});
	}

	function attachAll(root) {
		(root || document).querySelectorAll('[data-jalali-picker]').forEach(attach);
	}

	document.addEventListener('click', function (e) {
		if (!activePop) return;
		if (!activePop.contains(e.target) && e.target !== activeInput) {
			closeActive();
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && activePop) {
			closeActive();
		}
	});

	document.addEventListener('focusin', function (e) {
		var target = e.target;
		if (target && target.matches && target.matches('[data-jalali-picker]') && target.dataset.omidJcalBound !== '1') {
			attach(target);
			target.dispatchEvent(new Event('click'));
		}
	});

	document.addEventListener('DOMContentLoaded', function () {
		attachAll(document);
	});

	window.OmidJalali = {
		toEn: toEn,
		toFa: toFa,
		g2j: g2j,
		j2g: j2g,
		daysInMonth: daysInMonth,
		parseDate: parseDate,
		isValidBookingDate: isValidBookingDate,
		formatLabelFa: formatLabelFa,
		attach: attach,
		attachAll: attachAll
	};
})();
