(function () {
	'use strict';

	// 1. Accessibility & Senior-Friendly Reading Controls (Persisted)
	const htmlEl = document.documentElement;
	const A11Y_KEY = 'omid_a11y_prefs_v1';

	function loadA11y() {
		try {
			return JSON.parse(localStorage.getItem(A11Y_KEY) || '{}') || {};
		} catch (_) {
			return {};
		}
	}

	function saveA11y(prefs) {
		try {
			localStorage.setItem(A11Y_KEY, JSON.stringify(prefs));
		} catch (_) {}
	}

	function applyA11y(prefs) {
		htmlEl.classList.remove('omid-font-lg', 'omid-font-xl', 'omid-high-contrast', 'omid-easy-read');
		if (prefs.font === 'lg') htmlEl.classList.add('omid-font-lg');
		if (prefs.font === 'xl') htmlEl.classList.add('omid-font-xl');
		if (prefs.contrast) htmlEl.classList.add('omid-high-contrast');
		if (prefs.easyRead) htmlEl.classList.add('omid-easy-read');

		document.querySelectorAll('[data-a11y-action="contrast"]').forEach(function (b) {
			b.classList.toggle('active', Boolean(prefs.contrast));
		});
		document.querySelectorAll('[data-a11y-action="font-up"]').forEach(function (b) {
			b.classList.toggle('active', prefs.font === 'lg' || prefs.font === 'xl');
		});
	}

	const a11yPrefs = loadA11y();
	applyA11y(a11yPrefs);

	document.querySelectorAll('[data-a11y-action]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const act = btn.getAttribute('data-a11y-action');
			if (act === 'font-up') {
				a11yPrefs.font = a11yPrefs.font === 'lg' ? 'xl' : (a11yPrefs.font === 'xl' ? 'normal' : 'lg');
			} else if (act === 'font-reset') {
				a11yPrefs.font = 'normal';
				a11yPrefs.contrast = false;
				a11yPrefs.easyRead = false;
			} else if (act === 'contrast') {
				a11yPrefs.contrast = !a11yPrefs.contrast;
			}
			saveA11y(a11yPrefs);
			applyA11y(a11yPrefs);
		});
	});

	// 2. Symptom-to-Care Clinical Pathway Navigator (Mayo / Cleveland Style)
	const SYMPTOM_MAP = {
		heart: {
			title: 'درد قفسه سینه، تپش قلب یا فشار خون بالا',
			dept: 'بخش قلب و عروق، CCU و کلینیک تخصصی قلب',
			spec: 'قلب و عروق',
			floor: 'طبقه دوم — بال شرقی',
			summary: 'برای ارزیابی نوار قلب، اکوکاردیوگرافی داپلر، تست ورزش، هولتر فشار و ریتم یا مشاوره آنژیوگرافی به متخصص قلب و عروق مراجعه کنید.',
			redflag: 'درد فشرده یا سنگین قفسه سینه با انتشار به دست چپ، فک یا تعریق سرد و تنگی نفس، اورژانس قلبی است — فوراً با ۱۱۵ یا اورژانس شبانه‌روزی بیمارستان (021-44426690) تماس بگیرید.'
		},
		neuro: {
			title: 'سردرد شدید، سرگیجه، کمردرد یا گزگز اندام‌ها',
			dept: 'بخش مغز و اعصاب و کلینیک جراحی ستون فقرات',
			spec: 'مغز و اعصاب',
			floor: 'طبقه اول کلینیک تخصصی / بخش بستری',
			summary: 'ارزیابی میگرن، اختلالات خواب، تشنج، نوار مغز (EEG)، دیسک کمر و گردن و جراحی‌های کم‌تهاجمی ستون فقرات زیر نظر متخصصان نورولوژی و جراحی مغز و اعصاب.',
			redflag: 'افتادگی ناگهانی یک سمت صورت، ضعف ناگهانی دست یا پا و اختلال گفتار نشانه احتمالی سکته مغزی است — بدون اتلاف وقت با ۱۱۵ تماس بگیرید.'
		},
		women: {
			title: 'مراقبت بارداری، زایمان یا بیماری‌های زنان',
			dept: 'کلینیک تخصصی زنان و بلوک زایمان (LDR)',
			spec: 'زنان و زایمان',
			floor: 'طبقه کلینیک تخصصی و بلوک زایمان',
			summary: 'مراقبت‌های دوران بارداری و بارداری پرخطر، سونوگرافی تخصصی، زایمان طبیعی ایمن و لاپاراسکوپی زنان توسط ۳۲ متخصص زنان و زایمان بیمارستان امید.',
			redflag: 'خونریزی شدید، کاهش محسوس حرکات جنین، سردرد شدید با تاری دید یا درد شدید شکم در بارداری نیازمند مراجعه فوری به اورژانس زایمان است.'
		},
		kids: {
			title: 'تب، سرفه، زردی نوزاد یا پایش رشد کودک',
			dept: 'کلینیک تخصصی اطفال و بخش NICU نوزادان',
			spec: 'اطفال و NICU',
			floor: 'طبقه همکف (کلینیک جنرال) و طبقه دوم (NICU)',
			summary: 'ویزیت تخصصی کودکان و نوزادان، درمان زردی (ایکتر) با فتوتراپی استاندارد و مراقبت از نوزادان نارس تحت نظر تیم ۱۴ نفره متخصصان اطفال و NICU.',
			redflag: 'تب بالای ۳۸ درجه در نوزاد زیر ۳ ماه، تنفس تند و دشوار، کبودی لب‌ها یا بی‌حالی شدید نیازمند مراجعه فوری به اورژانس است.'
		},
		ortho: {
			title: 'درد زانو، شانه، شکستگی یا آسیب ورزشی',
			dept: 'کلینیک تخصصی ارتوپدی و بخش فیزیوتراپی',
			spec: 'ارتوپدی',
			floor: 'طبقه اول کلینیک تخصصی و فیزیوتراپی همکف',
			summary: 'تشخیص و درمان آرتروز، آسیب‌های رباط و منیسک، تعویض مفصل، جراحی‌های ارتوپدی و توانبخشی تخصصی پس از عمل.',
			redflag: 'تغییر شکل واضح اندام پس از ضربه، بی‌حسی یا سردی انگشتان و ناتوانی کامل در حرکت نیازمند ارزیابی فوری در اورژانس است.'
		},
		internal: {
			title: 'مشکلات گوارشی، دیابت، تیروئید یا چکاپ کامل',
			dept: 'کلینیک تخصصی داخلی، گوارش و غدد',
			spec: 'داخلی و گوارش',
			floor: 'طبقه اول — کلینیک فوق تخصصی',
			summary: 'بررسی درد معده، ریفلاکس، آندوسکوپی و کولونوسکوپی بدون درد، کنترل دیابت و تیروئید و تفسیر آزمایش‌های چکاپ دوره‌ای.',
			redflag: 'استفراغ خونی، مدفوع سیاه‌رنگ، درد ناگهانی و شدید شکم یا افت شدید قند خون با کاهش هوشیاری نیازمند مراجعه فوری به اورژانس است.'
		},
		ent_eye: {
			title: 'مشکلات چشم، گوش، سینوس، گلو یا شنوایی',
			dept: 'کلینیک‌های تخصصی چشم‌پزشکی، ENT و شنوایی‌سنجی',
			spec: 'گوش، حلق و بینی (ENT)',
			floor: 'طبقه اول کلینیک تخصصی و همکف',
			summary: 'معاینه تخصصی چشم و شبکیه، درمان سینوزیت، لوزه و جراحی‌های گوش، حلق و بینی به همراه تست‌های دقیق ادیومتری.',
			redflag: 'کاهش ناگهانی بینایی، ضربه نافذ به چشم، خونریزی شدید بینی یا تورم گلو همراه با تنگی نفس نیازمند مراجعه فوری به اورژانس است.'
		},
		surgery: {
			title: 'نیاز به مشاوره جراحی، لاپاراسکوپی یا جراحی پستان',
			dept: 'بخش جراحی عمومی، لاپاراسکوپی و جراحی پستان',
			spec: 'جراحی عمومی',
			floor: 'طبقه اول کلینیک / طبقه سوم بلوک جراحی',
			summary: 'مشاوره جراحی کیسه صفرا، فتق، تیروئید، جراحی‌های کم‌تهاجمی لاپاراسکوپی، کولورکتال و کلینیک تخصصی جراحی پستان.',
			redflag: 'درد شدید و پیش‌رونده شکم همراه با تب و تهوع مداوم یا تورم سفت و دردناک فتق نیازمند ارزیابی اورژانسی است.'
		}
	};

	const symptomBtns = document.querySelectorAll('[data-symptom-key]');
	const pathwayBox = document.getElementById('omid-pathway-result');
	const doctorsArchiveBase = pathwayBox ? (pathwayBox.getAttribute('data-doctors-url') || '/omid/doctors/') : '/omid/doctors/';

	let activeSymptomKey = 'heart';

	function renderPathway(key) {
		const item = SYMPTOM_MAP[key];
		if (!item || !pathwayBox) return;
		activeSymptomKey = key;
		symptomBtns.forEach(function (b) {
			b.classList.toggle('active', b.getAttribute('data-symptom-key') === key);
		});
		const docUrl = doctorsArchiveBase + '?spec=' + encodeURIComponent(item.spec);
		pathwayBox.innerHTML =
			'<span class="section-kicker" style="margin-bottom:4px;">مسیر پیشنهادی درمان در بیمارستان امید</span>' +
			'<h3 style="margin:0 0 8px;font-size:18px;color:var(--navy);">' + item.dept + '</h3>' +
			'<p style="margin:0 0 10px;font-size:13.6px;color:var(--ink);line-height:1.8;">' + item.summary + '</p>' +
			'<div class="wc-pathway-meta">' +
				'<span class="chip chip-blue">تخصص پیشنهادی: ' + item.spec + '</span>' +
				'<span class="chip">' + item.floor + '</span>' +
			'</div>' +
			'<div class="wc-redflag-box"><strong>هشدار علائم اورژانسی:</strong> ' + item.redflag + '</div>' +
			'<div class="wc-pathway-actions">' +
				'<a href="' + docUrl + '" class="btn btn-primary btn-sm">مشاهده پزشکان ' + item.spec + '</a>' +
				'<a href="#appointment" class="btn btn-outline btn-sm" data-open-portal-tab="book">رزرو نوبت آنلاین</a>' +
			'</div>';
		if (window.OMID_I18N && window.OMID_I18N.translateContainer) {
			window.OMID_I18N.translateContainer(pathwayBox);
		}
	}

	if (symptomBtns.length && pathwayBox) {
		symptomBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				renderPathway(btn.getAttribute('data-symptom-key'));
			});
		});
		renderPathway('heart');
		window.addEventListener('omid:langchange', function () {
			renderPathway(activeSymptomKey);
		});
	}

	// 3. Weekly Clinic Schedule Filter
	const schedSearch = document.getElementById('omid-schedule-search');
	const schedDay = document.getElementById('omid-schedule-day');
	const schedRows = document.querySelectorAll('.wc-schedule-row');

	function filterSchedule() {
		const q = schedSearch ? schedSearch.value.trim().toLowerCase() : '';
		const day = schedDay ? schedDay.value : 'all';
		schedRows.forEach(function (row) {
			const txt = (row.getAttribute('data-sched-text') || '').toLowerCase();
			const days = (row.getAttribute('data-sched-days') || '');
			const matchQ = !q || txt.indexOf(q) !== -1;
			const matchDay = day === 'all' || days.indexOf(day) !== -1;
			row.style.display = (matchQ && matchDay) ? '' : 'none';
		});
	}
	if (schedSearch) schedSearch.addEventListener('input', filterSchedule);
	if (schedDay) schedDay.addEventListener('change', filterSchedule);

	// 4. Generic Tab Groups (Pre-Visit Checklists + Hospital Floor Wayfinder)
	document.querySelectorAll('[data-wc-tabs]').forEach(function (group) {
		const buttons = group.querySelectorAll('.wc-tab-btn');
		const panes = group.querySelectorAll('.wc-pane');
		buttons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				const target = btn.getAttribute('data-target');
				buttons.forEach(function (b) { b.classList.toggle('active', b === btn); });
				panes.forEach(function (p) { p.classList.toggle('active', p.getAttribute('data-pane') === target); });
			});
		});
	});

	// 5. Interactive Pre-Visit Checklists (Persisted in localStorage)
	const CHECK_KEY = 'omid_previsit_checks_v1';
	let savedChecks = {};
	try { savedChecks = JSON.parse(localStorage.getItem(CHECK_KEY) || '{}') || {}; } catch (_) {}

	document.querySelectorAll('.wc-check-item input[type="checkbox"]').forEach(function (cb) {
		const id = cb.getAttribute('data-check-id');
		const label = cb.closest('.wc-check-item');
		if (id && savedChecks[id]) {
			cb.checked = true;
			if (label) label.classList.add('is-done');
		}
		cb.addEventListener('change', function () {
			if (label) label.classList.toggle('is-done', cb.checked);
			if (id) {
				savedChecks[id] = cb.checked;
				try { localStorage.setItem(CHECK_KEY, JSON.stringify(savedChecks)); } catch (_) {}
			}
		});
	});

	// 6. Real Hospital Photo Gallery & Certificates Lightbox (Home + About + Any [data-omid-lightbox])
	const galleryTiles = Array.from(document.querySelectorAll('#gallery .gallery-tile, [data-omid-lightbox]'));
	if (galleryTiles.length) {
		const lb = document.createElement('div');
		lb.className = 'wc-lightbox';
		lb.setAttribute('role', 'dialog');
		lb.setAttribute('aria-modal', 'true');
		lb.innerHTML =
			'<button type="button" class="wc-lightbox-close" aria-label="بستن">×</button>' +
			'<div class="wc-lightbox-inner">' +
				'<button type="button" class="wc-lightbox-ctrl wc-lightbox-prev" aria-label="قبلی">›</button>' +
				'<img class="wc-lightbox-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="" />' +
				'<button type="button" class="wc-lightbox-ctrl wc-lightbox-next" aria-label="بعدی">‹</button>' +
				'<div class="wc-lightbox-cap"></div>' +
			'</div>';
		document.body.appendChild(lb);

		const lbImg = lb.querySelector('.wc-lightbox-img');
		const lbCap = lb.querySelector('.wc-lightbox-cap');
		let activeList = galleryTiles;
		let currentIdx = 0;

		function getVisibleTiles() {
			const vis = galleryTiles.filter(function (t) { return t.style.display !== 'none'; });
			return vis.length ? vis : galleryTiles;
		}

		function openLightbox(idx, list) {
			activeList = list || getVisibleTiles();
			currentIdx = (idx + activeList.length) % activeList.length;
			const tile = activeList[currentIdx];
			const img = tile.querySelector('img');
			lbImg.src = tile.getAttribute('href') || (img ? img.src : '');
			lbImg.alt = img ? img.alt : '';
			const cap = tile.querySelector('.gallery-tile-cap');
			lbCap.textContent = cap ? cap.textContent : (img ? img.alt : '');
			lb.classList.add('open');
		}

		function closeLightbox() {
			lb.classList.remove('open');
		}

		galleryTiles.forEach(function (tile) {
			tile.addEventListener('click', function (e) {
				e.preventDefault();
				const vis = getVisibleTiles();
				const idx = vis.indexOf(tile);
				openLightbox(idx >= 0 ? idx : 0, vis);
			});
		});

		lb.querySelector('.wc-lightbox-close').addEventListener('click', closeLightbox);
		lb.querySelector('.wc-lightbox-prev').addEventListener('click', function () { openLightbox(currentIdx - 1, activeList); });
		lb.querySelector('.wc-lightbox-next').addEventListener('click', function () { openLightbox(currentIdx + 1, activeList); });
		lb.addEventListener('click', function (e) { if (e.target === lb) closeLightbox(); });
		document.addEventListener('keydown', function (e) {
			if (!lb.classList.contains('open')) return;
			if (e.key === 'Escape') closeLightbox();
			if (e.key === 'ArrowRight') openLightbox(currentIdx - 1, activeList);
			if (e.key === 'ArrowLeft') openLightbox(currentIdx + 1, activeList);
		});
	}

	// 6B. About Page Spaces Gallery Category Filter (v8.2)
	const aboutFilterBtns = document.querySelectorAll('[data-about-filter]');
	const aboutGalItems = document.querySelectorAll('.about-gal-item');
	if (aboutFilterBtns.length && aboutGalItems.length) {
		aboutFilterBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				const cat = btn.getAttribute('data-about-filter') || 'all';
				aboutFilterBtns.forEach(function (b) { b.classList.toggle('active', b === btn); });
				aboutGalItems.forEach(function (item) {
					const show = cat === 'all' || item.getAttribute('data-about-cat') === cat;
					item.style.display = show ? '' : 'none';
				});
			});
		});
	}

	// 7. Smooth Scroll-Reveal Observer for Luxury Sections (v5.0/v6.0)
	const revealEls = document.querySelectorAll('.lux-reveal');
	if (revealEls.length) {
		if ('IntersectionObserver' in window) {
			const io = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						entry.target.classList.add('is-visible');
						io.unobserve(entry.target);
					}
				});
			}, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
			revealEls.forEach(function (el) { io.observe(el); });
		} else {
			revealEls.forEach(function (el) { el.classList.add('is-visible'); });
		}
	}

	// 8. Unified Interactive Patient Hub Tabs (v6.0)
	const hubTabs = document.querySelectorAll('.v6-hub-tab');
	const hubPanes = document.querySelectorAll('.v6-hub-pane');
	if (hubTabs.length && hubPanes.length) {
		hubTabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				const target = tab.getAttribute('data-hub-target');
				hubTabs.forEach(function (t) {
					t.classList.toggle('active', t === tab);
					t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
				});
				hubPanes.forEach(function (p) {
					p.classList.toggle('active', p.getAttribute('data-hub-pane') === target);
				});
			});
		});
	}
})();
