(function () {
	'use strict';

	// 1. Off-Canvas Mobile Navigation Drawer (Backdrop + Escape + Body Scroll Lock)
	const mobileBtn = document.getElementById('omid-mobile-toggle');
	const mobileDrawer = document.getElementById('omid-mobile-drawer');
	const drawerBackdrop = document.getElementById('omid-drawer-backdrop');
	const drawerClose = document.getElementById('omid-drawer-close');

	function setDrawerOpen(isOpen) {
		if (!mobileDrawer) return;
		mobileDrawer.classList.toggle('open', isOpen);
		mobileDrawer.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
		if (drawerBackdrop) {
			drawerBackdrop.classList.toggle('open', isOpen);
			drawerBackdrop.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
		}
		if (mobileBtn) {
			mobileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
		}
		document.body.classList.toggle('omid-lock-scroll', isOpen);
	}

	if (mobileBtn && mobileDrawer) {
		mobileBtn.addEventListener('click', function () {
			setDrawerOpen(!mobileDrawer.classList.contains('open'));
		});
		if (drawerClose) drawerClose.addEventListener('click', function () { setDrawerOpen(false); });
		if (drawerBackdrop) drawerBackdrop.addEventListener('click', function () { setDrawerOpen(false); });
		document.querySelectorAll('[data-open-mobile-drawer]').forEach(function (btn) {
			btn.addEventListener('click', function () { setDrawerOpen(true); });
		});
		mobileDrawer.querySelectorAll('a').forEach(function (link) {
			link.addEventListener('click', function () { setDrawerOpen(false); });
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && mobileDrawer.classList.contains('open')) {
				setDrawerOpen(false);
			}
		});
	}

	// 2. Sticky Header Elevation + Desktop ScrollSpy + Scroll-to-Top Visibility
	const siteHeader = document.getElementById('omid-site-header');
	const scrollTopEl = document.getElementById('omid-scroll-top');
	const navLinks = Array.from(document.querySelectorAll('.main-nav a[data-nav-section]'));
	const observedSections = navLinks
		.map(function (a) {
			const id = a.getAttribute('data-nav-section');
			return { id: id, link: a, el: id === 'top' ? null : document.getElementById(id) };
		})
		.filter(function (x) { return x.id === 'top' || x.el; });

	function onScrollUpdate() {
		const y = window.scrollY || window.pageYOffset || 0;
		if (siteHeader) siteHeader.classList.toggle('is-scrolled', y > 20);
		if (scrollTopEl) scrollTopEl.classList.toggle('visible', y > 360);

		if (observedSections.length > 1) {
			let activeId = 'top';
			const checkPos = y + 130;
			observedSections.forEach(function (item) {
				if (item.el && item.el.offsetTop <= checkPos) {
					activeId = item.id;
				}
			});
			observedSections.forEach(function (item) {
				item.link.classList.toggle('is-active', item.id === activeId);
			});
		}
	}
	window.addEventListener('scroll', onScrollUpdate, { passive: true });
	onScrollUpdate();

	if (scrollTopEl) {
		scrollTopEl.addEventListener('click', function () {
			window.scrollTo({ top: 0, behavior: 'smooth' });
		});
	}

	// 3. Category Filter Tabs (Departments & Accreditation)
	function setupFilterGroup(containerSelector, itemSelector, attrName) {
		const bar = document.querySelector(containerSelector);
		if (!bar) return;
		const buttons = bar.querySelectorAll('.pill-btn');
		const items = document.querySelectorAll(itemSelector);

		buttons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				buttons.forEach(function (b) { b.classList.remove('active'); });
				btn.classList.add('active');
				const target = btn.getAttribute('data-filter') || 'all';
				items.forEach(function (card) {
					const val = card.getAttribute(attrName) || '';
					const match = (target === 'all') || (val.indexOf(target) !== -1);
					card.style.display = match ? '' : 'none';
				});
			});
		});
	}

	setupFilterGroup('#omid-acc-filters', '.omid-acc-card', 'data-acc-axis');

	// 4. Doctors Directory Live Search + Specialty Filter + Hero Search Two-Way Sync (Scope A1/A2/A3 + B2)
	const docSearch = document.getElementById('omid-doc-search');
	const heroSearchForm = document.getElementById('omid-hero-search-form');
	const heroSearchInput = document.getElementById('omid-hero-search-input');
	const docFilterBar = document.getElementById('omid-doc-filters');
	const docSpecSelect = document.getElementById('omid-doc-spec-select');
	const docAcceptingOnly = document.getElementById('omid-doc-accepting-only');
	const docCountEl = document.getElementById('omid-doc-count');
	const docResetBtn = document.getElementById('omid-doc-reset');
	const docEmptyEl = document.getElementById('omid-doc-empty');
	const homeDocGrid = document.getElementById('omid-home-doc-grid');
	const homeDefaultHtml = homeDocGrid ? homeDocGrid.innerHTML : '';
	const allHomeDoctors = (homeDocGrid && Array.isArray(window.OMID_ALL_DOCTORS)) ? window.OMID_ALL_DOCTORS : null;
	const docCards = document.querySelectorAll('.omid-doc-card');
	let activeDocSpec = 'all';

	function normalizeFa(str) {
		return String(str || '')
			.toLowerCase()
			.replace(/[يئ]/g, 'ی')
			.replace(/ك/g, 'ک')
			.replace(/[أإآ]/g, 'ا')
			.replace(/\u200c/g, ' ')
			.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
			.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); })
			.replace(/\s+/g, ' ')
			.trim();
	}

	function syncSearchInputs(val, sourceEl) {
		if (docSearch && sourceEl !== docSearch && docSearch.value !== val) {
			docSearch.value = val;
		}
		if (heroSearchInput && sourceEl !== heroSearchInput && heroSearchInput.value !== val) {
			heroSearchInput.value = val;
		}
	}

	function bindBookDoctorButtons(scope) {
		(scope || document).querySelectorAll('[data-book-doctor]').forEach(function (btn) {
			if (btn.getAttribute('data-book-bound') === '1') return;
			btn.setAttribute('data-book-bound', '1');
			btn.addEventListener('click', function () {
				const docId = btn.getAttribute('data-book-doctor');
				const select = document.querySelector('#omid-booking-form select[name="doctor_id"]');
				if (select && docId) {
					select.value = docId;
					select.dispatchEvent(new Event('change'));
				}
				activatePortalTab('book');
				const section = document.getElementById('appointment');
				if (section) section.scrollIntoView({ behavior: 'smooth' });
			});
		});
	}

	function renderHomeDocCard(doc) {
		const mediaHtml = doc.photo
			? '<img src="' + escapeHtml(doc.photo) + '" alt="' + escapeHtml(doc.title) + '" loading="lazy" />'
			: '<div class="doc-avatar-monogram" style="width:96px;height:96px;font-size:26px;" aria-hidden="true"><span>' + escapeHtml(doc.initials || 'د') + '</span></div>';
		return (
			'<article class="v10-doc-card omid-doc-card v8-spotlight" data-doc-spec="' + escapeHtml(doc.slugs || '') + '" data-doc-search="' + escapeHtml(doc.haystack || '') + '">' +
				'<a href="' + escapeHtml(doc.url || '#') + '" class="v10-doc-media">' + mediaHtml + '</a>' +
				'<div class="v10-doc-body">' +
					'<h3><a href="' + escapeHtml(doc.url || '#') + '" style="color:inherit;">' + escapeHtml(doc.title || '') + '</a></h3>' +
					'<div class="v10-doc-title">' + escapeHtml(doc.degree || 'پزشک متخصص') + '</div>' +
					'<div class="v10-doc-meta"><span>' + escapeHtml(doc.schedule || 'کلینیک تخصصی امید') + '</span></div>' +
					'<div class="v10-doc-actions">' +
						'<button type="button" class="btn btn-gold btn-sm" style="flex:1;" data-book-doctor="' + escapeHtml(String(doc.id || '')) + '">دریافت نوبت</button>' +
						'<a href="' + escapeHtml(doc.url || '#') + '" class="btn btn-outline btn-sm">پروفایل</a>' +
					'</div>' +
				'</div>' +
			'</article>'
		);
	}

	function applyDoctorFilters() {
		const q = docSearch ? normalizeFa(docSearch.value) : '';
		const activeSpecNorm = normalizeFa(activeDocSpec);
		const onlyAccepting = Boolean(docAcceptingOnly && docAcceptingOnly.checked);
		const hasFilter = Boolean(q || (activeSpecNorm && activeSpecNorm !== 'all') || onlyAccepting);
		const curLang = (window.OMID_I18N && window.OMID_I18N.getLang) ? window.OMID_I18N.getLang() : 'fa';

		// Homepage full-index dynamic filtering (searches all 197 doctors, not just 8 featured)
		if (homeDocGrid && allHomeDoctors) {
			if (!hasFilter) {
				homeDocGrid.innerHTML = homeDefaultHtml;
				bindBookDoctorButtons(homeDocGrid);
				if (docEmptyEl) docEmptyEl.style.display = 'none';
				if (docResetBtn) docResetBtn.style.display = 'none';
				if (docCountEl) {
					const total = allHomeDoctors.length;
					const shown = homeDocGrid.querySelectorAll('.omid-doc-card').length;
					if (curLang === 'en') {
						docCountEl.innerHTML = 'Showing <strong style="color:var(--gold);">' + shown + '</strong> featured of <strong>' + total + '</strong> Omid Hospital physicians';
					} else if (curLang === 'ar') {
						docCountEl.innerHTML = 'عرض <strong style="color:var(--gold);">' + shown + '</strong> طبيباً مختاراً من أصل <strong>' + total + '</strong> طبيباً في مستشفى أميد';
					} else {
						docCountEl.innerHTML = 'نمایش <strong style="color:var(--gold);">' + shown + '</strong> پزشک منتخب از <strong>' + total + '</strong> پزشک بیمارستان امید';
					}
				}
				return;
			}

			const matched = allHomeDoctors.filter(function (doc) {
				const spec = normalizeFa(doc.slugs || '');
				const hay = normalizeFa(doc.haystack || '');
				const matchSpec = (activeSpecNorm === 'all' || !activeSpecNorm) || (spec === activeSpecNorm || spec.indexOf(activeSpecNorm) !== -1);
				const matchText = (!q) || (hay.indexOf(q) !== -1);
				return matchSpec && matchText;
			});

			const slice = matched.slice(0, 12);
			homeDocGrid.innerHTML = slice.map(renderHomeDocCard).join('');
			bindBookDoctorButtons(homeDocGrid);
			if (window.OMID_I18N && window.OMID_I18N.translateContainer && curLang !== 'fa') {
				window.OMID_I18N.translateContainer(homeDocGrid);
			}

			if (docEmptyEl) docEmptyEl.style.display = matched.length === 0 ? 'block' : 'none';
			if (docResetBtn) docResetBtn.style.display = '';
			if (docCountEl) {
				const total = allHomeDoctors.length;
				if (curLang === 'en') {
					docCountEl.innerHTML = 'Found <strong style="color:var(--gold);">' + matched.length + '</strong> of <strong>' + total + '</strong> physicians';
				} else if (curLang === 'ar') {
					docCountEl.innerHTML = 'تم العثور على <strong style="color:var(--gold);">' + matched.length + '</strong> من أصل <strong>' + total + '</strong> طبيباً';
				} else {
					docCountEl.innerHTML = 'یافت شد: <strong style="color:var(--gold);">' + matched.length + '</strong> از <strong>' + total + '</strong> پزشک بیمارستان امید' + (matched.length > 12 ? ' <a href="' + escapeHtml((window.OMID_DOCTORS_URL || '/omid/doctors/') + (q ? '?q=' + encodeURIComponent(docSearch.value.trim()) : '?spec=' + encodeURIComponent(activeDocSpec))) + '" style="color:var(--gold);text-decoration:underline;margin-right:8px;">مشاهده همه نتایج</a>' : '');
				}
			}
			return;
		}

		// Archive /doctors/ DOM filtering (unified with Insurance, Day, Shift, Gender & Slug/Label Specialty)
		const insSel = document.getElementById('omid-doc-ins-select');
		const daySel = document.getElementById('omid-doc-day-select');
		const shiftSel = document.getElementById('omid-doc-shift-select');
		const genderSel = document.getElementById('omid-doc-gender-select');
		const insVal = insSel ? normalizeFa(insSel.value) : 'all';
		const dayVal = daySel ? daySel.value : 'all';
		const shiftVal = shiftSel ? shiftSel.value : 'all';
		const genderVal = genderSel ? genderSel.value : 'all';
		const hasAnyFilter = Boolean(
			hasFilter ||
			(insVal && insVal !== 'all') ||
			(dayVal && dayVal !== 'all') ||
			(shiftVal && shiftVal !== 'all') ||
			(genderVal && genderVal !== 'all')
		);

		let visibleCount = 0;
		docCards.forEach(function (card) {
			const spec = normalizeFa(card.getAttribute('data-doc-spec') || '');
			const rawSlug = card.getAttribute('data-doc-spec-slug') || '';
			let decSlug = rawSlug;
			try { decSlug = decodeURIComponent(rawSlug); } catch (_) {}
			const specSlug = normalizeFa(rawSlug + ' ' + decSlug);
			const hay = normalizeFa(card.getAttribute('data-doc-search') || '');
			const acc = (card.getAttribute('data-doc-accepting') || 'yes').toLowerCase();
			const cIns = normalizeFa(card.getAttribute('data-doc-ins') || '');
			const cDays = (card.getAttribute('data-doc-days') || '').toLowerCase();
			const cShift = (card.getAttribute('data-doc-shift') || '').toLowerCase();
			const cGender = (card.getAttribute('data-doc-gender') || '').toLowerCase();

			const matchSpec = (activeSpecNorm === 'all' || !activeSpecNorm) ||
				(spec === activeSpecNorm || spec.indexOf(activeSpecNorm) !== -1 || specSlug.indexOf(activeSpecNorm) !== -1);
			const matchText = (!q) || (hay.indexOf(q) !== -1);
			const matchAcc = (!onlyAccepting) || (acc === 'yes');
			const matchIns = (insVal === 'all' || !insVal) || (cIns.indexOf(insVal) !== -1);
			const matchDay = (dayVal === 'all' || !dayVal) || (cDays.indexOf(dayVal) !== -1);
			const matchShift = (shiftVal === 'all' || !shiftVal) || (cShift.indexOf(shiftVal) !== -1);
			const matchGender = (genderVal === 'all' || !genderVal) || (cGender === genderVal);

			const isVisible = matchSpec && matchText && matchAcc && matchIns && matchDay && matchShift && matchGender;
			card.style.display = isVisible ? '' : 'none';
			if (isVisible) visibleCount++;
		});

		if (docCountEl) {
			const total = Number(docCountEl.getAttribute('data-total')) || docCards.length;
			if (curLang === 'en') {
				docCountEl.innerHTML = 'Showing <strong style="color:var(--navy);">' + visibleCount + '</strong> of <strong>' + total + '</strong> Omid Hospital physicians';
			} else if (curLang === 'ar') {
				docCountEl.innerHTML = 'عرض <strong style="color:var(--navy);">' + visibleCount + '</strong> من أصل <strong>' + total + '</strong> طبيباً في مستشفى أميد';
			} else {
				docCountEl.innerHTML = 'نمایش <strong style="color:var(--navy);">' + visibleCount + '</strong> از <strong>' + total + '</strong> پزشک بیمارستان امید';
			}
		}
		if (docEmptyEl) {
			docEmptyEl.style.display = (docCards.length > 0 && visibleCount === 0) ? 'block' : 'none';
		}
		if (docResetBtn) {
			docResetBtn.style.display = hasAnyFilter ? '' : 'none';
		}
	}

	function selectDocSpecialty(slug, clearSearchText) {
		let resolved = slug || 'all';
		if (resolved !== 'all' && docCards.length > 0 && !homeDocGrid) {
			let decResolved = resolved;
			try { decResolved = decodeURIComponent(resolved); } catch (_) {}
			const normIn = normalizeFa(decResolved);
			const rawIn = normalizeFa(resolved);
			let matchedLabel = '';
			docCards.forEach(function (card) {
				if (matchedLabel) return;
				const cLabel = card.getAttribute('data-doc-spec') || '';
				const cSlug = card.getAttribute('data-doc-spec-slug') || '';
				let decCSlug = cSlug;
				try { decCSlug = decodeURIComponent(cSlug); } catch (_) {}
				if (normalizeFa(cLabel) === normIn || normalizeFa(cSlug) === rawIn || normalizeFa(decCSlug) === normIn) {
					matchedLabel = cLabel;
				}
			});
			if (matchedLabel) resolved = matchedLabel;
		}
		activeDocSpec = resolved;
		if (clearSearchText) {
			syncSearchInputs('', null);
		}
		const normTarget = normalizeFa(activeDocSpec);
		if (docFilterBar) {
			docFilterBar.querySelectorAll('.pill-btn').forEach(function (b) {
				b.classList.toggle('active', normalizeFa(b.getAttribute('data-filter') || 'all') === normTarget);
			});
		}
		if (docSpecSelect) {
			let matched = false;
			Array.from(docSpecSelect.options).forEach(function (opt) {
				if (normalizeFa(opt.value) === normTarget) {
					docSpecSelect.value = opt.value;
					matched = true;
				}
			});
			if (!matched) docSpecSelect.value = 'all';
		}
		applyDoctorFilters();
	}

	function resetAllDoctorFilters() {
		syncSearchInputs('', null);
		if (docAcceptingOnly) docAcceptingOnly.checked = false;
		['omid-doc-ins-select', 'omid-doc-day-select', 'omid-doc-shift-select', 'omid-doc-gender-select'].forEach(function (id) {
			const el = document.getElementById(id);
			if (el) el.value = 'all';
		});
		selectDocSpecialty('all', false);
	}

	if (docFilterBar) {
		docFilterBar.querySelectorAll('.pill-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				// Scope A1: clear stale Hero/doctor search text when user explicitly selects a specialty pill
				selectDocSpecialty(btn.getAttribute('data-filter') || 'all', true);
			});
		});
	}
	if (docSpecSelect) {
		docSpecSelect.addEventListener('change', function () {
			selectDocSpecialty(docSpecSelect.value || 'all', false);
		});
	}
	if (docAcceptingOnly) {
		docAcceptingOnly.addEventListener('change', applyDoctorFilters);
	}
	['omid-doc-ins-select', 'omid-doc-day-select', 'omid-doc-shift-select', 'omid-doc-gender-select'].forEach(function (id) {
		const el = document.getElementById(id);
		if (el) el.addEventListener('change', applyDoctorFilters);
	});
	if (docSearch) {
		docSearch.addEventListener('input', function () {
			syncSearchInputs(docSearch.value, docSearch);
			applyDoctorFilters();
		});
	}
	if (heroSearchInput) {
		heroSearchInput.addEventListener('input', function () {
			syncSearchInputs(heroSearchInput.value, heroSearchInput);
			if (homeDocGrid && allHomeDoctors) applyDoctorFilters();
		});
	}
	if (docResetBtn) {
		docResetBtn.addEventListener('click', resetAllDoctorFilters);
	}
	document.querySelectorAll('[data-omid-doc-reset]').forEach(function (btn) {
		btn.addEventListener('click', resetAllDoctorFilters);
	});
	if (docCountEl) {
		window.addEventListener('omid:langchange', applyDoctorFilters);
	}

	// 4B. Departments Archive Live Search + Category Filter (Doctor Plus Complete)
	const deptSearch = document.getElementById('omid-dept-search');
	const deptFilterBar = document.getElementById('omid-dept-filters');
	const deptResetBtn = document.getElementById('omid-dept-reset');
	const deptCountEl = document.getElementById('omid-dept-count');
	const deptEmptyEl = document.getElementById('omid-dept-empty');
	const deptCards = document.querySelectorAll('.omid-dept-card[data-dept-search]');
	if ((deptSearch || deptFilterBar) && deptCards.length > 0) {
		let activeDeptCat = 'all';
		const applyDeptFilter = function () {
			const q = deptSearch ? normalizeFa(deptSearch.value) : '';
			let visible = 0;
			deptCards.forEach(function (card) {
				const hay = normalizeFa(card.getAttribute('data-dept-search') || card.textContent || '');
				const cat = (card.getAttribute('data-dept-cat') || '');
				const showCat = (activeDeptCat === 'all') || (cat.indexOf(activeDeptCat) !== -1);
				const showTxt = !q || hay.indexOf(q) !== -1;
				const show = showCat && showTxt;
				card.style.display = show ? '' : 'none';
				if (show) visible++;
			});
			if (deptCountEl) {
				const total = Number(deptCountEl.getAttribute('data-total')) || deptCards.length;
				deptCountEl.innerHTML = 'نمایش <strong>' + visible + '</strong> از <strong>' + total + '</strong> بخش و کلینیک فعال بیمارستان امید';
			}
			if (deptEmptyEl) deptEmptyEl.style.display = visible === 0 ? 'block' : 'none';
			if (deptResetBtn) deptResetBtn.style.display = (q || activeDeptCat !== 'all') ? '' : 'none';
		};
		if (deptSearch) deptSearch.addEventListener('input', applyDeptFilter);
		if (deptFilterBar) {
			deptFilterBar.querySelectorAll('.pill-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					activeDeptCat = btn.getAttribute('data-filter') || 'all';
					deptFilterBar.querySelectorAll('.pill-btn').forEach(function (b) {
						b.classList.toggle('active', b === btn);
					});
					applyDeptFilter();
				});
			});
		}
		if (deptResetBtn) {
			deptResetBtn.addEventListener('click', function () {
				if (deptSearch) deptSearch.value = '';
				activeDeptCat = 'all';
				if (deptFilterBar) {
					deptFilterBar.querySelectorAll('.pill-btn').forEach(function (b) {
						b.classList.toggle('active', b.getAttribute('data-filter') === 'all');
					});
				}
				applyDeptFilter();
				if (deptSearch) deptSearch.focus();
			});
		}
	}

	// Support ?spec= and ?q= query parameters on /doctors/ archive
	if (docCards.length > 0 && window.URLSearchParams) {
		const params = new URLSearchParams(window.location.search);
		const qParam = params.get('q');
		const specParam = params.get('spec');
		if (qParam && docSearch) docSearch.value = qParam;
		if (specParam) {
			selectDocSpecialty(specParam);
		} else if (qParam) {
			applyDoctorFilters();
		}
	}

	// Hero Search Box -> Syncs with Doctor Search, Filters All Doctors & Scrolls Smoothly
	if (heroSearchForm && heroSearchInput) {
		heroSearchForm.addEventListener('submit', function (e) {
			e.preventDefault();
			const val = heroSearchInput.value.trim();
			syncSearchInputs(val, heroSearchInput);
			selectDocSpecialty('all', false);
			const docSection = document.getElementById('doctors');
			if (docSection) docSection.scrollIntoView({ behavior: 'smooth' });
		});
	}

	document.querySelectorAll('[data-quick-spec]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			selectDocSpecialty(btn.getAttribute('data-quick-spec') || 'all', true);
			const docSection = document.getElementById('doctors');
			if (docSection) docSection.scrollIntoView({ behavior: 'smooth' });
		});
	});

	// Pre-select Doctor into Booking Form (Buttons + ?book_doctor= / ?book_dept= Deep Links)
	bindBookDoctorButtons(document);

	if (window.URLSearchParams) {
		const bookingParams = new URLSearchParams(window.location.search);
		const bookDoc = bookingParams.get('book_doctor');
		const bookDept = bookingParams.get('book_dept');
		const bookingForm = document.getElementById('omid-booking-form');
		if (bookingForm && (bookDoc || bookDept)) {
			if (bookDoc) {
				const docSel = bookingForm.querySelector('select[name="doctor_id"]');
				if (docSel) docSel.value = bookDoc;
			}
			if (bookDept) {
				const deptSel = bookingForm.querySelector('select[name="department_id"]');
				if (deptSel) deptSel.value = bookDept;
			}
			activatePortalTab('book');
			const apptSection = document.getElementById('appointment');
			if (apptSection) {
				setTimeout(function () { apptSection.scrollIntoView({ behavior: 'smooth' }); }, 160);
			}
		}
	}

	// 5. Appointment / Tracking Portal Tabs
	function activatePortalTab(tabKey) {
		document.querySelectorAll('.portal-tab-btn').forEach(function (b) {
			b.classList.toggle('active', b.getAttribute('data-tab') === tabKey);
		});
		document.querySelectorAll('.portal-pane').forEach(function (p) {
			p.classList.toggle('active', p.getAttribute('data-pane') === tabKey);
		});
	}

	document.querySelectorAll('.portal-tab-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			activatePortalTab(btn.getAttribute('data-tab'));
		});
	});

	document.querySelectorAll('[data-open-portal-tab]').forEach(function (el) {
		el.addEventListener('click', function () {
			activatePortalTab(el.getAttribute('data-open-portal-tab'));
			const section = document.getElementById('appointment');
			if (section) section.scrollIntoView({ behavior: 'smooth' });
		});
	});

	// 6. AJAX Helper & Status Messages
	async function postAjax(action, formData) {
		formData.append('action', action);
		formData.append('nonce', window.OMID_APP ? window.OMID_APP.nonce : '');
		const res = await fetch(window.OMID_APP ? window.OMID_APP.ajaxUrl : '/omid/wp-admin/admin-ajax.php', {
			method: 'POST',
			body: formData
		});
		return await res.json();
	}

	function showMsg(el, type, text) {
		if (!el) return;
		el.dataset.msgType = type;
		el.style.display = 'block';
		if (type === 'success') {
			el.style.background = 'rgba(16, 185, 129, 0.16)';
			el.style.color = '#6ee7b7';
			el.style.border = '1px solid rgba(52, 211, 153, 0.38)';
		} else if (type === 'info') {
			el.style.background = 'rgba(59, 158, 255, 0.15)';
			el.style.color = '#93c5fd';
			el.style.border = '1px solid rgba(96, 179, 255, 0.34)';
		} else {
			el.style.background = 'rgba(239, 68, 68, 0.16)';
			el.style.color = '#fca5a5';
			el.style.border = '1px solid rgba(248, 113, 113, 0.38)';
		}
		el.textContent = text;
	}

	// Printable Official Appointment Slip (PDF / Print)
	let lastBookedReceipt = null;
	let lastTrackedReceipt = null;

	function printAppointmentReceipt(d) {
		if (!d) return;
		const app = window.OMID_APP || {};
		const hName = app.hospitalName || 'بیمارستان تخصصی و فوق تخصصی امید';
		const hAddr = app.address || '';
		const hPhone = app.phone || '';
		const win = window.open('', '_blank', 'width=760,height=680');
		if (!win) {
			alert('لطفاً اجازه باز شدن پنجره چاپ را در مرورگر فعال کنید.');
			return;
		}
		const html =
			'<!DOCTYPE html><html lang="fa-IR" dir="rtl"><head><meta charset="utf-8" />' +
			'<title>رسید نوبت آنلاین — ' + escapeHtml(d.tracking_code || '') + '</title>' +
			'<style>' +
				'body{font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl;background:#f6f9fc;margin:0;padding:24px;color:#0b2239;}' +
				'.slip{max-width:640px;margin:0 auto;background:#fff;border:1px solid #cde0f5;border-top:5px solid #0f5ca8;border-radius:14px;overflow:hidden;}' +
				'.slip-head{background:#0b2239;color:#fff;padding:22px 26px;display:flex;justify-content:space-between;align-items:center;gap:12px;}' +
				'.slip-head h1{margin:0;font-size:18px;}.slip-head p{margin:4px 0 0;font-size:12.5px;color:#cbd5e1;}' +
				'.code-box{background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.28);padding:8px 14px;border-radius:10px;text-align:center;}' +
				'.code-box small{display:block;font-size:11px;color:#cbd5e1;}.code-box strong{font-size:15.5px;letter-spacing:1px;}' +
				'.slip-body{padding:24px 26px;}' +
				'.row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px dashed #e2eaf2;font-size:13.8px;gap:12px;}' +
				'.row span{color:#5c6e82;}.row strong{color:#0b2239;}' +
				'.note-box{margin-top:16px;background:#eef5fc;border:1px solid #cde0f5;border-radius:10px;padding:12px 15px;font-size:12.8px;color:#0f5ca8;}' +
				'.slip-foot{background:#f6f9fc;padding:14px 26px;font-size:12px;color:#5c6e82;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;border-top:1px solid #e2eaf2;}' +
				'.no-print{text-align:center;margin-top:18px;}' +
				'.no-print button{background:#0f5ca8;color:#fff;border:none;padding:10px 24px;border-radius:10px;font-family:inherit;font-weight:700;cursor:pointer;font-size:13.8px;}' +
				'@media print{body{background:#fff;padding:0;}.no-print{display:none;}}' +
			'</style></head><body>' +
			'<div class="slip">' +
				'<div class="slip-head">' +
					'<div><h1>' + escapeHtml(hName) + '</h1><p>رسید رسمی ثبت درخواست نوبت الکترونیک</p></div>' +
					'<div class="code-box"><small>کد پیگیری</small><strong dir="ltr">' + escapeHtml(d.tracking_code || '') + '</strong></div>' +
				'</div>' +
				'<div class="slip-body">' +
					'<div class="row"><span>نام و نام خانوادگی بیمار:</span><strong>' + escapeHtml(d.patient_name || '—') + '</strong></div>' +
					'<div class="row"><span>بخش / کلینیک تخصصی:</span><strong>' + escapeHtml(d.department || '—') + '</strong></div>' +
					'<div class="row"><span>پزشک مورد نظر:</span><strong>' + escapeHtml(d.doctor || '—') + '</strong></div>' +
					'<div class="row"><span>تاریخ و شیفت درخواستی:</span><strong>' + escapeHtml((d.preferred_date || '—') + ' — ' + (d.time_slot || '')) + '</strong></div>' +
					(d.insurance ? '<div class="row"><span>بیمه درمانی:</span><strong>' + escapeHtml(d.insurance) + '</strong></div>' : '') +
					'<div class="row"><span>وضعیت نوبت:</span><strong>' + escapeHtml(d.status_label || 'در انتظار تایید پذیرش') + '</strong></div>' +
					(d.admin_note ? '<div class="note-box"><strong>یادداشت واحد پذیرش:</strong> ' + escapeHtml(d.admin_note) + '</div>' : '') +
					'<div class="note-box">لطفاً هنگام مراجعه، کارت ملی، دفترچه یا کد بیمه و این کد پیگیری را به واحد پذیرش ارائه دهید.</div>' +
				'</div>' +
				'<div class="slip-foot">' +
					'<span>نشانی: ' + escapeHtml(hAddr) + '</span>' +
					'<span dir="ltr">تلفن پذیرش: ' + escapeHtml(hPhone) + '</span>' +
				'</div>' +
			'</div>' +
			'<div class="no-print"><button onclick="window.print()">چاپ یا ذخیره PDF رسید</button></div>' +
			'</body></html>';
		win.document.open();
		win.document.write(html);
		win.document.close();
		setTimeout(function () { win.focus(); win.print(); }, 400);
	}

	// Field-by-field Persian Validation Helpers (Scope A4 & A5)
	function toEnDigits(str) {
		return String(str || '')
			.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
			.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
	}

	function isValidIrMobile(raw) {
		const d = toEnDigits(raw).replace(/[\s\-()]/g, '');
		return /^09\d{9}$/.test(d);
	}

	function isValidIrNationalId(raw) {
		const d = toEnDigits(raw).replace(/[\s\-]/g, '');
		if (!/^\d{10}$/.test(d)) return false;
		if (/^(\d)\1{9}$/.test(d)) return false;
		let sum = 0;
		for (let i = 0; i < 9; i++) {
			sum += parseInt(d.charAt(i), 10) * (10 - i);
		}
		const rem = sum % 11;
		const ctrl = parseInt(d.charAt(9), 10);
		return rem < 2 ? ctrl === rem : ctrl === (11 - rem);
	}

	function isValidBookingDate(raw) {
		if (window.OmidJalali && typeof window.OmidJalali.isValidBookingDate === 'function') {
			return window.OmidJalali.isValidBookingDate(raw);
		}
		const s = toEnDigits(raw).trim();
		if (!/^\d{4}-\d{2}-\d{2}$/.test(s)) return false;
		const parts = s.split('-').map(Number);
		const dt = new Date(parts[0], parts[1] - 1, parts[2]);
		if (dt.getFullYear() !== parts[0] || dt.getMonth() !== (parts[1] - 1) || dt.getDate() !== parts[2]) return false;
		const today = new Date();
		today.setHours(0, 0, 0, 0);
		const maxDt = new Date(today.getTime() + 120 * 86400000);
		return dt >= today && dt <= maxDt;
	}

	function formatBookingDateDisplay(raw) {
		if (window.OmidJalali && typeof window.OmidJalali.formatLabelFa === 'function') {
			return window.OmidJalali.formatLabelFa(raw);
		}
		return String(raw || '—');
	}

	function clearFieldErrors(form) {
		if (!form) return;
		form.querySelectorAll('.omid-field-err').forEach(function (el) { el.remove(); });
		form.querySelectorAll('.is-invalid').forEach(function (el) {
			el.classList.remove('is-invalid');
			el.removeAttribute('aria-invalid');
		});
	}

	function setFieldError(form, fieldName, message) {
		if (!form) return;
		const input = form.querySelector('[name="' + fieldName + '"]');
		if (!input) return;
		input.classList.add('is-invalid');
		input.setAttribute('aria-invalid', 'true');
		const wrap = input.closest('.form-field') || input.parentElement;
		if (!wrap) return;
		let err = wrap.querySelector('.omid-field-err');
		if (!err) {
			err = document.createElement('span');
			err.className = 'omid-field-err';
			err.setAttribute('role', 'alert');
			wrap.appendChild(err);
		}
		err.textContent = message;
	}

	function attachLiveClear(form, msgEl) {
		if (!form) return;
		form.setAttribute('novalidate', 'novalidate');
		form.querySelectorAll('input, select, textarea').forEach(function (el) {
			const ev = (el.tagName === 'SELECT' || el.type === 'date' || el.type === 'checkbox') ? 'change' : 'input';
			const clearFn = function () {
				el.classList.remove('is-invalid');
				el.removeAttribute('aria-invalid');
				const wrap = el.closest('.form-field') || el.parentElement;
				const err = wrap ? wrap.querySelector('.omid-field-err') : null;
				if (err) err.remove();
				if (msgEl && msgEl.dataset && msgEl.dataset.msgType === 'error') {
					msgEl.style.display = 'none';
					msgEl.textContent = '';
					delete msgEl.dataset.msgType;
				}
			};
			el.addEventListener(ev, clearFn);
			if (ev === 'input') el.addEventListener('change', clearFn);
		});
	}

	// Booking Submit (with Client + Server Validation & Dept/Doctor/Shift Compatibility)
	const bookingForm = document.getElementById('omid-booking-form');
	const bookingMsg = document.getElementById('omid-booking-msg');
	if (bookingForm) {
		attachLiveClear(bookingForm, bookingMsg);
		const deptSel = bookingForm.querySelector('select[name="department_id"]');
		const docSel = bookingForm.querySelector('select[name="doctor_id"]');
		const shiftSel = bookingForm.querySelector('select[name="time_slot"]');

		// Sync doctor list & shift hint when department or doctor changes (Smart Spec-Label Matching)
		if (deptSel && docSel) {
			deptSel.addEventListener('change', function () {
				const selOpt = deptSel.selectedIndex > 0 ? deptSel.options[deptSel.selectedIndex] : null;
				const deptText = selOpt ? normalizeFa(selOpt.textContent) : '';
				const deptSpec = selOpt ? normalizeFa(selOpt.getAttribute('data-spec-label') || '') : '';
				let matchedCnt = 0;
				Array.from(docSel.options).forEach(function (opt) {
					if (opt.value === '0') return;
					const dName = normalizeFa(opt.getAttribute('data-dept-name') || '');
					const dSpec = normalizeFa(opt.getAttribute('data-spec-label') || '');
					const match = !deptText ||
						(deptSpec && dSpec && dSpec === deptSpec) ||
						(!dName) ||
						(dName.indexOf(deptText) !== -1 || deptText.indexOf(dName) !== -1);
					opt.hidden = !match;
					if (match) matchedCnt++;
				});
				// Fallback for VIP / general clinics: never leave doctor dropdown empty
				if (deptText && matchedCnt === 0) {
					Array.from(docSel.options).forEach(function (opt) { opt.hidden = false; });
				}
				if (docSel.selectedOptions[0] && docSel.selectedOptions[0].hidden) {
					docSel.value = '0';
				}
			});
			docSel.addEventListener('change', function () {
				const opt = docSel.selectedOptions[0];
				if (!opt || opt.value === '0') return;
				const dShift = opt.getAttribute('data-shift') || 'both';
				if (shiftSel) {
					if (dShift === 'morning' && shiftSel.value.indexOf('عصر') !== -1) {
						shiftSel.value = 'شیفت صبح (۹ تا ۱۳)';
					} else if (dShift === 'evening' && shiftSel.value.indexOf('صبح') !== -1) {
						shiftSel.value = 'شیفت عصر (۱۵ تا ۲۰)';
					}
				}
			});
		}

		bookingForm.addEventListener('submit', async function (e) {
			e.preventDefault();
			clearFieldErrors(bookingForm);

			const nameVal = ((bookingForm.querySelector('[name="patient_name"]') || {}).value || '').trim();
			const phoneVal = ((bookingForm.querySelector('[name="phone"]') || {}).value || '').trim();
			const nidVal = ((bookingForm.querySelector('[name="national_code"]') || {}).value || '').trim();
			const dateVal = ((bookingForm.querySelector('[name="preferred_date"]') || {}).value || '').trim();
			const errors = {};

			if (nameVal.length < 3) {
				errors.patient_name = 'لطفاً نام و نام خانوادگی بیمار را کامل وارد کنید (حداقل ۳ حرف).';
			}
			if (!phoneVal) {
				errors.phone = 'وارد کردن شماره تلفن همراه الزامی است.';
			} else if (!isValidIrMobile(phoneVal)) {
				errors.phone = 'شماره موبایل معتبر نیست؛ باید ۱۱ رقم و با 09 شروع شود (مثلاً 09123456789).';
			}
			if (!nidVal) {
				errors.national_code = 'وارد کردن کد ملی ۱۰ رقمی بیمار الزامی است.';
			} else if (!isValidIrNationalId(nidVal)) {
				errors.national_code = 'کد ملی واردشده نامعتبر است (رقم کنترلی صحیح نیست).';
			}
			if (!dateVal) {
				errors.preferred_date = 'لطفاً تاریخ پیشنهادی مراجعه را از تقویم انتخاب کنید.';
			} else if (!isValidBookingDate(dateVal)) {
				errors.preferred_date = 'تاریخ انتخابی باید از امروز تا ۱۲۰ روز آینده باشد.';
			}
			if (docSel && docSel.value !== '0' && shiftSel) {
				const opt = docSel.selectedOptions[0];
				const dShift = opt ? (opt.getAttribute('data-shift') || 'both') : 'both';
				if (dShift === 'morning' && shiftSel.value.indexOf('عصر') !== -1) {
					errors.time_slot = 'این پزشک فقط در شیفت صبح حضور دارد؛ لطفاً شیفت صبح یا اولین وقت خالی را انتخاب کنید.';
				} else if (dShift === 'evening' && shiftSel.value.indexOf('صبح') !== -1) {
					errors.time_slot = 'این پزشک فقط در شیفت عصر حضور دارد؛ لطفاً شیفت عصر یا اولین وقت خالی را انتخاب کنید.';
				}
			}

			const errKeys = Object.keys(errors);
			if (errKeys.length > 0) {
				errKeys.forEach(function (k) { setFieldError(bookingForm, k, errors[k]); });
				showMsg(bookingMsg, 'error', 'لطفاً خطاهای مشخص‌شده در فیلدهای فرم نوبت‌دهی را اصلاح کنید.');
				const firstBad = bookingForm.querySelector('.is-invalid');
				if (firstBad) firstBad.focus();
				return;
			}

			showMsg(bookingMsg, 'info', 'در حال ثبت درخواست نوبت در سامانه پذیرش...');
			try {
				const json = await postAjax('omid_book_appointment', new FormData(bookingForm));
				if (json.success) {
					lastBookedReceipt = json.data;
					bookingMsg.style.display = 'block';
					bookingMsg.style.background = 'rgba(16, 185, 129, 0.16)';
					bookingMsg.style.color = '#6ee7b7';
					bookingMsg.style.border = '1px solid rgba(52, 211, 153, 0.38)';
					bookingMsg.innerHTML =
						'<div>' + escapeHtml(json.data.message) + '</div>' +
						'<div style="margin-top:10px;">' +
							'<button type="button" id="btn-print-booked-slip" class="btn btn-gold btn-sm">چاپ یا ذخیره PDF رسید نوبت</button>' +
						'</div>';
					const pBtn = document.getElementById('btn-print-booked-slip');
					if (pBtn) pBtn.addEventListener('click', function () { printAppointmentReceipt(lastBookedReceipt); });
					bookingForm.reset();
					if (docSel) Array.from(docSel.options).forEach(function (o) { o.hidden = false; });
				} else {
					if (json.data && json.data.field_errors && typeof json.data.field_errors === 'object') {
						Object.keys(json.data.field_errors).forEach(function (k) {
							setFieldError(bookingForm, k, json.data.field_errors[k]);
						});
					}
					showMsg(bookingMsg, 'error', (json.data && json.data.message) ? json.data.message : 'خطا در ثبت نوبت.');
				}
			} catch (err) {
				showMsg(bookingMsg, 'error', 'خطا در ارتباط با سرور. لطفاً مجدداً تلاش کنید.');
			}
		});
	}

	// Tracking Submit
	const trackForm = document.getElementById('omid-track-form');
	const trackMsg = document.getElementById('omid-track-msg');
	const trackBox = document.getElementById('omid-track-result');
	if (trackForm) {
		attachLiveClear(trackForm);
		trackForm.addEventListener('submit', async function (e) {
			e.preventDefault();
			clearFieldErrors(trackForm);
			if (trackBox) trackBox.style.display = 'none';
			const codeVal = ((trackForm.querySelector('[name="tracking_code"]') || {}).value || '').trim();
			const phVal = ((trackForm.querySelector('[name="phone"]') || {}).value || '').trim();
			if (!codeVal && !phVal) {
				setFieldError(trackForm, 'tracking_code', 'کد پیگیری نوبت یا شماره موبایل بیمار را وارد کنید.');
				showMsg(trackMsg, 'error', 'لطفاً کد پیگیری یا شماره موبایل ثبت‌شده را وارد کنید.');
				return;
			}
			if (phVal && !isValidIrMobile(phVal)) {
				setFieldError(trackForm, 'phone', 'شماره موبایل باید ۱۱ رقم و با 09 شروع شود.');
				showMsg(trackMsg, 'error', 'شماره موبایل واردشده معتبر نیست.');
				return;
			}
			showMsg(trackMsg, 'info', 'در حال جستجوی نوبت شما...');
			try {
				const json = await postAjax('omid_track_appointment', new FormData(trackForm));
				if (json.success) {
					trackMsg.style.display = 'none';
					if (trackBox) {
						const d = json.data;
						lastTrackedReceipt = d;
						trackBox.innerHTML =
							'<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;gap:8px;flex-wrap:wrap;">' +
								'<strong style="color:var(--fg);font-size:15px;">' + escapeHtml(d.patient_name) + '</strong>' +
								'<span class="chip chip-blue" dir="ltr">' + escapeHtml(d.tracking_code) + '</span>' +
							'</div>' +
							'<div style="font-size:13.4px;line-height:1.95;color:var(--fg-muted);">' +
								'<div><strong style="color:var(--fg);">وضعیت فعلی:</strong> <span class="chip chip-green">' + escapeHtml(d.status_label) + '</span></div>' +
								'<div><strong style="color:var(--fg);">بخش / کلینیک:</strong> ' + escapeHtml(d.department) + '</div>' +
								'<div><strong style="color:var(--fg);">پزشک:</strong> ' + escapeHtml(d.doctor) + '</div>' +
								'<div><strong style="color:var(--fg);">زمان پیشنهادی:</strong> ' + escapeHtml(d.preferred_date) + ' — ' + escapeHtml(d.time_slot) + '</div>' +
								(d.admin_note ? '<div style="margin-top:8px;padding:8px 10px;background:rgba(255,255,255,0.06);border-radius:10px;border:1px solid var(--border);"><strong style="color:var(--gold);">یادداشت پذیرش:</strong> ' + escapeHtml(d.admin_note) + '</div>' : '') +
							'</div>' +
							'<div style="margin-top:12px;">' +
								'<button type="button" id="btn-print-tracked-slip" class="btn btn-gold btn-sm">چاپ یا ذخیره PDF رسید نوبت</button>' +
							'</div>';
						trackBox.style.display = 'block';
						const tBtn = document.getElementById('btn-print-tracked-slip');
						if (tBtn) tBtn.addEventListener('click', function () { printAppointmentReceipt(lastTrackedReceipt); });
					}
				} else {
					showMsg(trackMsg, 'error', (json.data && json.data.message) ? json.data.message : 'نوبتی یافت نشد.');
				}
			} catch (err) {
				showMsg(trackMsg, 'error', 'خطا در ارتباط با سرور.');
			}
		});
	}

	// Patient Voice / Inquiry Submit
	const inquiryForm = document.getElementById('omid-inquiry-form');
	const inquiryMsg = document.getElementById('omid-inquiry-msg');
	if (inquiryForm) {
		attachLiveClear(inquiryForm, inquiryMsg);
		inquiryForm.addEventListener('submit', async function (e) {
			e.preventDefault();
			clearFieldErrors(inquiryForm);
			const fName = ((inquiryForm.querySelector('[name="full_name"]') || {}).value || '').trim();
			const fPhone = ((inquiryForm.querySelector('[name="phone"]') || {}).value || '').trim();
			const fNid = ((inquiryForm.querySelector('[name="national_code"]') || {}).value || '').trim();
			const fMsg = ((inquiryForm.querySelector('[name="message"]') || {}).value || '').trim();
			let hasErr = false;
			if (fName.length < 2) { setFieldError(inquiryForm, 'full_name', 'لطفاً نام و نام خانوادگی خود را وارد کنید.'); hasErr = true; }
			if (!isValidIrMobile(fPhone)) { setFieldError(inquiryForm, 'phone', 'شماره موبایل معتبر ۱۱ رقمی با شروع 09 وارد کنید.'); hasErr = true; }
			if (fNid && !isValidIrNationalId(fNid)) { setFieldError(inquiryForm, 'national_code', 'کد ملی واردشده نامعتبر است.'); hasErr = true; }
			if (fMsg.length < 5) { setFieldError(inquiryForm, 'message', 'لطفاً شرح پیام یا شکایت را بنویسید (حداقل ۵ کاراکتر).'); hasErr = true; }
			if (hasErr) {
				showMsg(inquiryMsg, 'error', 'لطفاً فیلدهای مشخص‌شده را به درستی تکمیل کنید.');
				return;
			}
			showMsg(inquiryMsg, 'info', 'در حال ثبت پیام در واحد رسیدگی...');
			try {
				const json = await postAjax('omid_submit_inquiry', new FormData(inquiryForm));
				if (json.success) {
					showMsg(inquiryMsg, 'success', json.data.message);
					inquiryForm.reset();
				} else {
					showMsg(inquiryMsg, 'error', (json.data && json.data.message) ? json.data.message : 'خطا در ثبت پیام.');
				}
			} catch (err) {
				showMsg(inquiryMsg, 'error', 'خطا در ارتباط با سرور.');
			}
		});
	}

	// 7. FAQ Accordion
	document.querySelectorAll('.faq-q').forEach(function (qBtn) {
		qBtn.addEventListener('click', function () {
			const item = qBtn.closest('.faq-item');
			if (item) item.classList.toggle('open');
		});
	});

	// 8. Lab / PACS Online Results Modal
	const portalModal = document.getElementById('omid-portal-modal');
	document.querySelectorAll('[data-open-lab-modal]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (portalModal) portalModal.classList.add('open');
		});
	});
	document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (portalModal) portalModal.classList.remove('open');
		});
	});
	if (portalModal) {
		portalModal.addEventListener('click', function (e) {
			if (e.target === portalModal) portalModal.classList.remove('open');
		});
	}

	// 9. Interactive Tariffs & Insurance Cost Estimator
	const tService = document.getElementById('omid-tariff-service');
	const tBasic = document.getElementById('omid-tariff-basic');
	const tSupp = document.getElementById('omid-tariff-supp');
	const tariffsData = (window.OMID_APP && Array.isArray(window.OMID_APP.tariffs)) ? window.OMID_APP.tariffs : [];

	function fmtToman(num) {
		return Math.round(num).toLocaleString('fa-IR') + ' تومان';
	}

	function updateTariffCalc() {
		if (!tService || !tariffsData.length) return;
		const item = tariffsData[parseInt(tService.value, 10) || 0];
		if (!item) return;

		const basicType = tBasic ? tBasic.value : 'tamin';
		const hasSupp = tSupp ? (tSupp.value === 'yes') : false;

		let covPct = 0;
		if (basicType === 'tamin') covPct = Number(item.tamin || 0);
		else if (basicType === 'salamat') covPct = Number(item.salamat || 0);
		else if (basicType === 'armed') covPct = Number(item.armed || 0);

		if (hasSupp) {
			covPct = Math.max(covPct, Number(item.supp || 85));
		}
		covPct = Math.max(0, Math.min(100, covPct));

		const base = Number(item.base || 0);
		const covered = Math.round(base * (covPct / 100));
		const payable = Math.max(0, base - covered);

		const elPay = document.getElementById('omid-tariff-payable');
		const elBase = document.getElementById('omid-tariff-base');
		const elCov = document.getElementById('omid-tariff-covered');
		const elPct = document.getElementById('omid-tariff-pct');
		const elName = document.getElementById('omid-tariff-service-name');
		const elNote = document.getElementById('omid-tariff-note');

		if (elPay) elPay.textContent = fmtToman(payable);
		if (elBase) elBase.textContent = fmtToman(base);
		if (elCov) elCov.textContent = fmtToman(covered);
		if (elPct) elPct.textContent = covPct.toLocaleString('fa-IR');
		if (elName) elName.textContent = item.title || '';
		if (elNote) elNote.textContent = item.note ? item.note : 'ارقام برآورد تقریبی بر اساس تعرفه‌های مصوب است.';
	}

	if (tService) {
		tService.addEventListener('change', updateTariffCalc);
		if (tBasic) tBasic.addEventListener('change', updateTariffCalc);
		if (tSupp) tSupp.addEventListener('change', updateTariffCalc);
		updateTariffCalc();
	}

	function escapeHtml(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}
	window.omidPrintReceipt = printAppointmentReceipt;
})();


/* Omid Hospital v10.3 — Interactive Tariffs Estimator & Patient Accessibility Controls */
(function () {
	'use strict';

	function fmtFa(num) {
		try {
			return Number(num || 0).toLocaleString('fa-IR');
		} catch (e) {
			return String(num || 0);
		}
	}

	function initTariffs() {
		var grid = document.getElementById('omid-tariff-grid');
		if (!grid) return;

		var activeIns = 'free';
		var activeCat = 'all';
		var insBtns = document.querySelectorAll('[data-tariff-ins]');
		var catBtns = document.querySelectorAll('[data-tariff-cat]');
		var cards = grid.querySelectorAll('.omid-tariff-card');

		function render() {
			cards.forEach(function (card) {
				var cat = card.getAttribute('data-cat') || '';
				var show = activeCat === 'all' || cat === activeCat;
				card.classList.toggle('is-hidden', !show);

				var base = parseInt(card.getAttribute('data-base') || '0', 10);
				var covPct = activeIns === 'free' ? 0 : parseInt(card.getAttribute('data-' + activeIns) || '0', 10);
				var patientPay = Math.max(0, Math.round(base * (100 - covPct) / 100));

				var covEl = card.querySelector('[data-tariff-cov-label]');
				var payEl = card.querySelector('[data-tariff-pay]');
				if (covEl) {
					covEl.textContent = covPct > 0 ? ('پوشش تقریبی ' + fmtFa(covPct) + '٪') : 'تعرفه آزاد';
				}
				if (payEl) {
					payEl.innerHTML = fmtFa(patientPay) + ' <small>تومان</small>';
				}
			});
		}

		insBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				activeIns = btn.getAttribute('data-tariff-ins') || 'free';
				insBtns.forEach(function (b) {
					var on = b === btn;
					b.classList.toggle('active', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				render();
			});
		});

		catBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				activeCat = btn.getAttribute('data-tariff-cat') || 'all';
				catBtns.forEach(function (b) {
					var on = b === btn;
					b.classList.toggle('active', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				render();
			});
		});

		render();
	}

	function initAccessibility() {
		var toggle = document.getElementById('omid-a11y-toggle');
		var panel = document.getElementById('omid-a11y-panel');
		var closeBtn = document.getElementById('omid-a11y-close');
		var contrastBtn = document.getElementById('omid-a11y-contrast');
		var motionBtn = document.getElementById('omid-a11y-motion');
		if (!toggle || !panel) return;

		var scale = parseFloat(localStorage.getItem('omid_a11y_scale') || '1');
		if (isNaN(scale) || scale < 0.9 || scale > 1.25) scale = 1;
		var highContrast = localStorage.getItem('omid_a11y_contrast') === '1';
		var reduceMotion = localStorage.getItem('omid_a11y_motion') === '1';

		function applyState() {
			document.documentElement.style.fontSize = Math.round(scale * 100) + '%';
			document.documentElement.classList.toggle('omid-high-contrast', highContrast);
			document.documentElement.classList.toggle('omid-reduce-motion', reduceMotion);
			if (contrastBtn) {
				contrastBtn.setAttribute('aria-pressed', highContrast ? 'true' : 'false');
				contrastBtn.textContent = highContrast ? 'روشن' : 'خاموش';
			}
			if (motionBtn) {
				motionBtn.setAttribute('aria-pressed', reduceMotion ? 'true' : 'false');
				motionBtn.textContent = reduceMotion ? 'روشن' : 'خاموش';
			}
		}

		toggle.addEventListener('click', function () {
			var open = panel.hasAttribute('hidden');
			if (open) {
				panel.removeAttribute('hidden');
			} else {
				panel.setAttribute('hidden', '');
			}
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});

		var drawerToggle = document.getElementById('omid-a11y-toggle-drawer');
		if (drawerToggle) {
			drawerToggle.addEventListener('click', function () {
				var drawer = document.getElementById('omid-mobile-drawer');
				var backdrop = document.getElementById('omid-drawer-backdrop');
				if (drawer) {
					drawer.classList.remove('open');
					drawer.setAttribute('aria-hidden', 'true');
				}
				if (backdrop) {
					backdrop.classList.remove('open');
				}
				document.body.style.overflow = '';
				panel.removeAttribute('hidden');
				toggle.setAttribute('aria-expanded', 'true');
			});
		}

		if (closeBtn) {
			closeBtn.addEventListener('click', function () {
				panel.setAttribute('hidden', '');
				toggle.setAttribute('aria-expanded', 'false');
			});
		}

		panel.querySelectorAll('[data-a11y-font]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var act = btn.getAttribute('data-a11y-font');
				if (act === 'up') scale = Math.min(1.25, +(scale + 0.08).toFixed(2));
				else if (act === 'down') scale = Math.max(0.9, +(scale - 0.08).toFixed(2));
				else scale = 1;
				localStorage.setItem('omid_a11y_scale', String(scale));
				applyState();
			});
		});

		if (contrastBtn) {
			contrastBtn.addEventListener('click', function () {
				highContrast = !highContrast;
				localStorage.setItem('omid_a11y_contrast', highContrast ? '1' : '0');
				applyState();
			});
		}

		if (motionBtn) {
			motionBtn.addEventListener('click', function () {
				reduceMotion = !reduceMotion;
				localStorage.setItem('omid_a11y_motion', reduceMotion ? '1' : '0');
				applyState();
			});
		}

		applyState();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			initTariffs();
			initAccessibility();
		});
	} else {
		initTariffs();
		initAccessibility();
	}
})();


/* Omid Hospital v10.4 — Extended Doctor Filters (Insurance/Day/Shift/Gender), Complaint Tracking, Contact, Lab/PACS Auth & Newsletter */
(function () {
	'use strict';

	function normalizeFa2(str) {
		return String(str || '')
			.toLowerCase()
			.replace(/[يئ]/g, 'ی')
			.replace(/ك/g, 'ک')
			.replace(/[أإآ]/g, 'ا')
			.replace(/\u200c/g, ' ')
			.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
			.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); })
			.replace(/\s+/g, ' ')
			.trim();
	}

	function escHtml(str) {
		return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
	}

	function showBoxMsg(el, type, text, htmlMode) {
		if (!el) return;
		el.style.display = 'block';
		if (type === 'success') {
			el.style.background = 'rgba(16, 185, 129, 0.16)';
			el.style.color = '#6ee7b7';
			el.style.border = '1px solid rgba(52, 211, 153, 0.38)';
		} else if (type === 'info') {
			el.style.background = 'rgba(59, 158, 255, 0.15)';
			el.style.color = '#93c5fd';
			el.style.border = '1px solid rgba(96, 179, 255, 0.34)';
		} else {
			el.style.background = 'rgba(239, 68, 68, 0.16)';
			el.style.color = '#fca5a5';
			el.style.border = '1px solid rgba(248, 113, 113, 0.38)';
		}
		if (htmlMode) el.innerHTML = text;
		else el.textContent = text;
	}

	async function postWpAjax(action, fd) {
		fd.append('action', action);
		fd.append('nonce', window.OMID_APP ? window.OMID_APP.nonce : '');
		var url = (window.OMID_APP && window.OMID_APP.ajaxUrl) ? window.OMID_APP.ajaxUrl : '/omid/wp-admin/admin-ajax.php';
		var res = await fetch(url, { method: 'POST', body: fd });
		return await res.json();
	}

	// A. Extended Doctor Filters (Unified in primary archive engine above — kept as no-op)
	function initExtraDocFilters() {}

	function toEn2(str) {
		return String(str || '')
			.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
			.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
	}
	function isIrMobile2(raw) {
		var d = toEn2(raw).replace(/[\s\-()]/g, '');
		return /^09\d{9}$/.test(d);
	}
	function isIrPhoneOrMobile2(raw) {
		var d = toEn2(raw).replace(/[\s\-()]/g, '');
		return /^09\d{9}$/.test(d) || /^0[1-8]\d{7,9}$/.test(d) || /^\+?\d{8,15}$/.test(d);
	}
	function isIrNid2(raw) {
		var d = toEn2(raw).replace(/[\s\-]/g, '');
		if (!/^\d{10}$/.test(d) || /^(\d)\1{9}$/.test(d)) return false;
		var sum = 0;
		for (var i = 0; i < 9; i++) sum += parseInt(d.charAt(i), 10) * (10 - i);
		var rem = sum % 11;
		var ctrl = parseInt(d.charAt(9), 10);
		return rem < 2 ? ctrl === rem : ctrl === (11 - rem);
	}
	function isEmail2(raw) {
		return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(raw || '').trim());
	}
	function clearErrs2(form) {
		if (!form) return;
		form.querySelectorAll('.omid-field-err').forEach(function (el) { el.remove(); });
		form.querySelectorAll('.is-invalid').forEach(function (el) {
			el.classList.remove('is-invalid');
			el.removeAttribute('aria-invalid');
		});
	}
	function setErr2(form, name, text) {
		var input = form.querySelector('[name="' + name + '"]');
		if (!input) return;
		input.classList.add('is-invalid');
		input.setAttribute('aria-invalid', 'true');
		var wrap = input.closest('.form-field') || input.parentElement;
		if (!wrap) return;
		var err = wrap.querySelector('.omid-field-err');
		if (!err) {
			err = document.createElement('span');
			err.className = 'omid-field-err';
			err.setAttribute('role', 'alert');
			wrap.appendChild(err);
		}
		err.textContent = text;
	}

	// B. Patient Voice Tabs + Complaint/Inquiry Tracking
	function initVoiceTracking() {
		var tabs = document.querySelectorAll('[data-voice-tab]');
		var panes = document.querySelectorAll('[data-voice-pane]');
		tabs.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var target = btn.getAttribute('data-voice-tab');
				tabs.forEach(function (b) {
					var on = b.getAttribute('data-voice-tab') === target;
					b.classList.toggle('active', on);
					b.setAttribute('aria-selected', on ? 'true' : 'false');
				});
				panes.forEach(function (p) {
					p.style.display = (p.getAttribute('data-voice-pane') === target) ? '' : 'none';
				});
			});
		});

		var form = document.getElementById('omid-inquiry-track-form');
		var msg = document.getElementById('omid-inquiry-track-msg');
		var box = document.getElementById('omid-inquiry-track-result');
		if (form) {
			form.addEventListener('submit', async function (e) {
				e.preventDefault();
				clearErrs2(form);
				if (box) box.style.display = 'none';
				var cVal = ((form.querySelector('[name="tracking_code"]') || {}).value || '').trim();
				var pVal = ((form.querySelector('[name="phone"]') || {}).value || '').trim();
				var bad = false;
				if (!cVal) { setErr2(form, 'tracking_code', 'کد رهگیری پیام (مانند MSG-...) را وارد کنید.'); bad = true; }
				if (!isIrMobile2(pVal)) { setErr2(form, 'phone', 'شماره موبایل ثبت‌شده را به‌صورت ۱۱ رقمی (شروع با 09) وارد کنید.'); bad = true; }
				if (bad) { showBoxMsg(msg, 'error', 'لطفاً کد رهگیری و شماره تماس معتبر را وارد کنید.'); return; }
				showBoxMsg(msg, 'info', 'در حال استعلام پرونده...');
				try {
					var json = await postWpAjax('omid_track_inquiry', new FormData(form));
					if (json && json.success && json.data) {
						msg.style.display = 'none';
						var d = json.data;
						if (box) {
							box.innerHTML =
								'<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;">' +
									'<strong style="color:var(--fg);">' + escHtml(d.full_name) + '</strong>' +
									'<span class="chip chip-blue" dir="ltr">' + escHtml(d.tracking_code) + '</span>' +
								'</div>' +
								'<div style="font-size:13.2px;line-height:1.9;color:var(--fg-muted);">' +
									'<div><strong style="color:var(--fg);">نوع پیام:</strong> ' + escHtml(d.type_label) + '</div>' +
									'<div><strong style="color:var(--fg);">وضعیت رسیدگی:</strong> <span class="chip chip-green">' + escHtml(d.status_label) + '</span></div>' +
									'<div><strong style="color:var(--fg);">بخش مرتبط:</strong> ' + escHtml(d.department_name) + '</div>' +
									(d.admin_reply ? '<div style="margin-top:8px;padding:8px 10px;border-radius:10px;background:rgba(255,255,255,0.06);border:1px solid var(--border);"><strong style="color:var(--gold);">پاسخ / وضعیت CRM:</strong> ' + escHtml(d.admin_reply) + '</div>' : '') +
								'</div>';
							box.style.display = 'block';
						}
					} else {
						showBoxMsg(msg, 'error', (json && json.data && json.data.message) ? json.data.message : 'پرونده‌ای یافت نشد.');
					}
				} catch (_) {
					showBoxMsg(msg, 'error', 'خطا در ارتباط با سرور.');
				}
			});
		}
	}

	// C. Dedicated Contact Form (/contact/) — POST + Field-by-Field Persian Validation + Tracking Code (Scope B5)
	function initContactForm() {
		var form = document.getElementById('omid-contact-form');
		var msg = document.getElementById('omid-contact-msg');
		if (!form) return;
		form.addEventListener('submit', async function (e) {
			e.preventDefault();
			clearErrs2(form);
			var nameV = ((form.querySelector('[name="full_name"]') || {}).value || '').trim();
			var phoneV = ((form.querySelector('[name="phone"]') || {}).value || '').trim();
			var msgV = ((form.querySelector('[name="message"]') || {}).value || '').trim();
			var bad = false;
			if (nameV.length < 2) { setErr2(form, 'full_name', 'لطفاً نام و نام خانوادگی خود را وارد کنید.'); bad = true; }
			if (!isIrMobile2(phoneV)) { setErr2(form, 'phone', 'شماره موبایل معتبر ۱۱ رقمی با شروع 09 وارد کنید.'); bad = true; }
			if (msgV.length < 5) { setErr2(form, 'message', 'لطفاً شرح پیام خود را بنویسید (حداقل ۵ کاراکتر).'); bad = true; }
			if (bad) {
				showBoxMsg(msg, 'error', 'لطفاً خطاهای مشخص‌شده در فرم تماس را اصلاح کنید.');
				return;
			}
			showBoxMsg(msg, 'info', 'در حال ارسال پیام به واحد روابط عمومی...');
			try {
				var json = await postWpAjax('omid_submit_inquiry', new FormData(form));
				if (json && json.success && json.data) {
					showBoxMsg(msg, 'success', json.data.message);
					form.reset();
				} else {
					showBoxMsg(msg, 'error', (json && json.data && json.data.message) ? json.data.message : 'خطا در ارسال پیام.');
				}
			} catch (_) {
				showBoxMsg(msg, 'error', 'خطا در ارتباط با سرور.');
			}
		});
	}

	// D. Secure Authenticated Lab & PACS Lookup
	function initLabPacsForm() {
		var form = document.getElementById('omid-lab-pacs-form');
		var msg = document.getElementById('omid-lab-pacs-msg');
		if (!form) return;
		form.addEventListener('submit', async function (e) {
			e.preventDefault();
			clearErrs2(form);
			var nidV = ((form.querySelector('[name="national_code"]') || {}).value || '').trim();
			var recV = ((form.querySelector('[name="receipt_code"]') || {}).value || '').trim();
			var bad = false;
			if (!isIrNid2(nidV)) { setErr2(form, 'national_code', 'کد ملی ۱۰ رقمی معتبر وارد کنید.'); bad = true; }
			if (recV.length < 4) { setErr2(form, 'receipt_code', 'کد پذیرش یا شماره قبض (حداقل ۴ کاراکتر) را وارد کنید.'); bad = true; }
			if (bad) {
				showBoxMsg(msg, 'error', 'برای احراز هویت امن، کد ملی معتبر و کد پذیرش الزامی است.');
				return;
			}
			showBoxMsg(msg, 'info', 'در حال احراز هویت امن بیمار...');
			try {
				var json = await postWpAjax('omid_lookup_lab_pacs', new FormData(form));
				if (json && json.success && json.data) {
					var html = '<div>' + escHtml(json.data.message) + '</div>';
					if (json.data.has_external && json.data.redirect_url) {
						html += '<div style="margin-top:10px;"><a href="' + escHtml(json.data.redirect_url) + '" target="_blank" rel="noopener" class="btn btn-gold btn-sm">ورود امن به سامانه نتایج</a></div>';
					}
					showBoxMsg(msg, 'success', html, true);
				} else {
					showBoxMsg(msg, 'error', (json && json.data && json.data.message) ? json.data.message : 'احراز هویت ناموفق بود.');
				}
			} catch (_) {
				showBoxMsg(msg, 'error', 'خطا در برقراری ارتباط با سرور.');
			}
		});
	}

	// E. Health Newsletter Subscription (Scope B6)
	function initNewsletterForm() {
		var form = document.getElementById('omid-newsletter-form');
		var msg = document.getElementById('omid-newsletter-msg');
		if (!form) return;
		form.addEventListener('submit', async function (e) {
			e.preventDefault();
			clearErrs2(form);
			var emailIn = form.querySelector('[name="contact"], [name="email"]');
			var emailV = emailIn ? emailIn.value.trim() : '';
			if (!isEmail2(emailV) && !isIrMobile2(emailV)) {
				if (emailIn) emailIn.classList.add('is-invalid');
				showBoxMsg(msg, 'error', 'لطفاً یک نشانی ایمیل معتبر (مثلاً name@example.com) یا شماره موبایل ۱۱ رقمی (با شروع 09) وارد کنید.');
				return;
			}
			showBoxMsg(msg, 'info', 'در حال ثبت عضویت...');
			try {
				var json = await postWpAjax('omid_subscribe_newsletter', new FormData(form));
				if (json && json.success && json.data) {
					showBoxMsg(msg, 'success', json.data.message);
					form.reset();
				} else {
					showBoxMsg(msg, 'error', (json && json.data && json.data.message) ? json.data.message : 'خطا در ثبت عضویت.');
				}
			} catch (_) {
				showBoxMsg(msg, 'error', 'خطا در ارتباط با سرور.');
			}
		});
	}

	// F. Live-Clear Stale Errors for All v10.4 Forms + Defensively Disable Native Browser Tooltips
	function attachLiveClear2(form, msgEl) {
		if (!form) return;
		form.setAttribute('novalidate', 'novalidate');
		form.querySelectorAll('input, select, textarea').forEach(function (el) {
			var ev = (el.tagName === 'SELECT' || el.type === 'date' || el.type === 'checkbox') ? 'change' : 'input';
			var fn = function () {
				el.classList.remove('is-invalid');
				el.removeAttribute('aria-invalid');
				var wrap = el.closest('.form-field') || el.parentElement;
				var err = wrap ? wrap.querySelector('.omid-field-err') : null;
				if (err) err.remove();
				if (msgEl && msgEl.style.display !== 'none') {
					var bg = (msgEl.style.background || '').toLowerCase();
					if (bg.indexOf('239') !== -1 || bg.indexOf('fee2e2') !== -1) {
						msgEl.style.display = 'none';
						msgEl.textContent = '';
					}
				}
			};
			el.addEventListener(ev, fn);
			if (ev === 'input') el.addEventListener('change', fn);
		});
	}

	// G. Scope C2 — Persian Inline Validation for Header & Site Search Forms (Zero Native Tooltips)
	function initSearchFormsValidation() {
		document.querySelectorAll('.omid-top-search-form').forEach(function (form) {
			form.setAttribute('novalidate', 'novalidate');
			var inp = form.querySelector('input[name="s"]');
			if (!inp) return;
			inp.addEventListener('input', function () {
				inp.classList.remove('is-invalid');
				inp.removeAttribute('aria-invalid');
				var existing = form.querySelector('.omid-top-search-err');
				if (existing) existing.remove();
			});
			form.addEventListener('submit', function (e) {
				if (!inp.value.trim()) {
					e.preventDefault();
					inp.classList.add('is-invalid');
					inp.setAttribute('aria-invalid', 'true');
					var tip = form.querySelector('.omid-top-search-err');
					if (!tip) {
						tip = document.createElement('span');
						tip.className = 'omid-top-search-err';
						tip.setAttribute('role', 'alert');
						form.appendChild(tip);
					}
					tip.textContent = 'لطفاً عبارت مورد نظر برای جستجو را وارد کنید.';
					inp.focus();
				}
			});
		});

		var siteSearchForm = document.getElementById('omid-site-search-form');
		var siteSearchMsg = document.getElementById('omid-site-search-msg');
		if (siteSearchForm) {
			attachLiveClear2(siteSearchForm, siteSearchMsg);
			siteSearchForm.addEventListener('submit', function (e) {
				var inp = siteSearchForm.querySelector('input[name="s"]');
				if (inp && !inp.value.trim()) {
					e.preventDefault();
					inp.classList.add('is-invalid');
					inp.setAttribute('aria-invalid', 'true');
					showBoxMsg(siteSearchMsg, 'error', 'لطفاً عبارت مورد نظر (نام پزشک، بخش یا خدمت) را وارد کنید.');
					inp.focus();
				}
			});
		}
	}

	// H. Scope C1 — Accessible Responsive Gallery Lightbox (Keyboard + Touch Swipe + Counter)
	function initGalleryLightbox() {
		var selector = '.gallery-tile img, .lux-article-prose img, .wp-block-gallery img, .wp-block-image img';
		var imgs = Array.from(document.querySelectorAll(selector)).filter(function (img) {
			if (!img.getAttribute('src')) return false;
			if (img.closest('.omid-lb-backdrop') || img.classList.contains('v10-footer-bg') || img.classList.contains('v10-prefooter-bg')) return false;
			return true;
		});
		if (!imgs.length) return;

		var items = imgs.map(function (img) {
			var link = img.closest('a');
			var href = (link && /\.(jpe?g|png|webp|gif)(\?.*)?$/i.test(link.getAttribute('href') || '')) ? link.getAttribute('href') : img.currentSrc || img.getAttribute('src');
			var capEl = link ? link.querySelector('.gallery-tile-cap') : null;
			var figCap = img.closest('figure') ? img.closest('figure').querySelector('figcaption') : null;
			var cap = (capEl && capEl.textContent.trim()) || (figCap && figCap.textContent.trim()) || img.getAttribute('alt') || 'تصویر بیمارستان امید';
			return { img: img, link: link, src: href, cap: cap };
		});

		var backdrop = document.createElement('div');
		backdrop.className = 'omid-lb-backdrop';
		backdrop.setAttribute('role', 'dialog');
		backdrop.setAttribute('aria-modal', 'true');
		backdrop.setAttribute('aria-label', 'نمایش بزرگ تصویر گالری');
		backdrop.innerHTML =
			'<div class="omid-lb-dialog">' +
				'<button type="button" class="omid-lb-close" aria-label="بستن گالری">&times;</button>' +
				'<button type="button" class="omid-lb-nav omid-lb-prev" aria-label="تصویر قبلی">&#8250;</button>' +
				'<figure class="omid-lb-figure">' +
					'<img class="omid-lb-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="" />' +
					'<figcaption class="omid-lb-footer">' +
						'<span class="omid-lb-cap"></span>' +
						'<span class="omid-lb-counter" dir="ltr"></span>' +
					'</figcaption>' +
				'</figure>' +
				'<button type="button" class="omid-lb-nav omid-lb-next" aria-label="تصویر بعدی">&#8249;</button>' +
			'</div>';
		document.body.appendChild(backdrop);

		var lbImg = backdrop.querySelector('.omid-lb-img');
		var lbCap = backdrop.querySelector('.omid-lb-cap');
		var lbCounter = backdrop.querySelector('.omid-lb-counter');
		var btnClose = backdrop.querySelector('.omid-lb-close');
		var btnPrev = backdrop.querySelector('.omid-lb-prev');
		var btnNext = backdrop.querySelector('.omid-lb-next');
		var currentIdx = 0;

		function renderLb(idx) {
			currentIdx = (idx + items.length) % items.length;
			var it = items[currentIdx];
			lbImg.src = it.src;
			lbImg.alt = it.cap;
			lbCap.textContent = it.cap;
			lbCounter.textContent = (currentIdx + 1) + ' / ' + items.length;
			btnPrev.style.display = items.length > 1 ? '' : 'none';
			btnNext.style.display = items.length > 1 ? '' : 'none';
		}
		function openLb(idx) {
			renderLb(idx);
			backdrop.classList.add('is-open');
			document.body.style.overflow = 'hidden';
			btnClose.focus();
		}
		function closeLb() {
			backdrop.classList.remove('is-open');
			document.body.style.overflow = '';
		}

		items.forEach(function (it, idx) {
			it.img.style.cursor = 'zoom-in';
			var targetEl = it.link || it.img;
			targetEl.addEventListener('click', function (e) {
				e.preventDefault();
				openLb(idx);
			});
		});

		btnClose.addEventListener('click', closeLb);
		btnPrev.addEventListener('click', function () { renderLb(currentIdx - 1); });
		btnNext.addEventListener('click', function () { renderLb(currentIdx + 1); });
		backdrop.addEventListener('click', function (e) {
			if (e.target === backdrop) closeLb();
		});
		document.addEventListener('keydown', function (e) {
			if (!backdrop.classList.contains('is-open')) return;
			if (e.key === 'Escape') closeLb();
			else if (e.key === 'ArrowLeft') renderLb(currentIdx + 1);
			else if (e.key === 'ArrowRight') renderLb(currentIdx - 1);
		});

		var swipeX = 0;
		backdrop.addEventListener('touchstart', function (e) {
			if (e.touches && e.touches.length) swipeX = e.touches[0].clientX;
		}, { passive: true });
		backdrop.addEventListener('touchend', function (e) {
			if (!e.changedTouches || !e.changedTouches.length) return;
			var dx = e.changedTouches[0].clientX - swipeX;
			if (Math.abs(dx) > 45) renderLb(dx > 0 ? currentIdx - 1 : currentIdx + 1);
		}, { passive: true });
	}

	// I. Scope C7 — Transient Image Retry & Graceful Fallback
	function initImageResilience() {
		document.querySelectorAll('img').forEach(function (img) {
			if (!img.getAttribute('decoding')) img.setAttribute('decoding', 'async');
			img.addEventListener('error', function () {
				var retries = parseInt(img.getAttribute('data-omid-retry') || '0', 10);
				var origSrc = img.getAttribute('data-omid-orig-src') || img.getAttribute('src') || '';
				if (!origSrc || origSrc.indexOf('data:') === 0) return;
				if (retries < 1) {
					img.setAttribute('data-omid-orig-src', origSrc);
					img.setAttribute('data-omid-retry', String(retries + 1));
					setTimeout(function () {
						var sep = origSrc.indexOf('?') === -1 ? '?' : '&';
						img.src = origSrc + sep + 'r=' + Date.now();
					}, 650);
				} else {
					img.classList.add('omid-img-fallback');
				}
			});
		});
	}

	function initBookingV11() {
		var app = window.OMID_APP || {};
		if (!app.ajaxUrl) return;

		function postV11(action, params) {
			var fd = new FormData();
			fd.append('action', action);
			fd.append('nonce', app.nonce || '');
			Object.keys(params || {}).forEach(function (k) { fd.append(k, params[k]); });
			return fetch(app.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
		}

		// 1) Live Shift Capacity Checker
		var bForm = document.getElementById('omid-booking-form');
		var capBox = document.getElementById('omid-capacity-indicator');
		if (bForm && capBox) {
			var refreshCap = function () {
				var dept = (bForm.querySelector('[name="department_id"]') || {}).value || '0';
				var doc = (bForm.querySelector('[name="doctor_id"]') || {}).value || '0';
				var dt = (bForm.querySelector('[name="preferred_date"]') || {}).value || '';
				var sl = (bForm.querySelector('[name="time_slot"]') || {}).value || 'شیفت صبح (۹ تا ۱۳)';
				if (!dt && dept === '0' && doc === '0') {
					capBox.style.display = 'none';
					return;
				}
				postV11('omid_check_availability', {
					department_id: dept,
					doctor_id: doc,
					preferred_date: dt,
					time_slot: sl
				}).then(function (res) {
					if (!res || !res.success || !res.data) return;
					var d = res.data;
					capBox.className = 'omid-capacity-pill' + (!d.available ? ' is-full' : (d.remaining <= 3 ? ' is-low' : ''));
					capBox.innerHTML =
						'<span>' + (d.status_text || '') + '</span>' +
						'<span class="omid-capacity-badge" dir="ltr">' + d.remaining + ' / ' + d.capacity + '</span>';
					capBox.style.display = 'flex';
				}).catch(function () {});
			};
			['department_id', 'doctor_id', 'preferred_date', 'time_slot'].forEach(function (nm) {
				var el = bForm.querySelector('[name="' + nm + '"]');
				if (el) el.addEventListener('change', refreshCap);
			});
		}

		// 2) Patient Appointment History + Self-Service Cancel & Reschedule
		var histBtn = document.getElementById('btn-patient-history');
		var tForm = document.getElementById('omid-track-form');
		var tMsg = document.getElementById('omid-track-msg');
		var hBox = document.getElementById('omid-history-result');

		function setTrackNotice(type, txt) {
			if (!tMsg) return;
			tMsg.className = 'form-msg ' + type;
			tMsg.textContent = txt;
			tMsg.style.display = 'block';
		}

		if (histBtn && tForm && hBox) {
			histBtn.addEventListener('click', function () {
				var ph = ((tForm.querySelector('[name="phone"]') || {}).value || '').trim();
				if (!ph) {
					setTrackNotice('error', 'برای مشاهده سوابق نوبت‌ها، ابتدا شماره موبایل ثبت‌شده را وارد کنید.');
					return;
				}
				setTrackNotice('info', 'در حال دریافت سوابق نوبت‌های شما...');
				hBox.style.display = 'none';
				postV11('omid_patient_history', { phone: ph }).then(function (res) {
					if (!res || !res.success || !res.data || !res.data.items) {
						setTrackNotice('error', (res && res.data && res.data.message) ? res.data.message : 'سابقه‌ای یافت نشد.');
						return;
					}
					if (tMsg) tMsg.style.display = 'none';
					hBox.innerHTML = res.data.items.map(function (it) {
						var actions = it.can_modify
							? '<div class="omid-track-actions">' +
								'<button type="button" class="btn btn-outline btn-sm js-omid-open-resched" data-code="' + it.tracking_code + '">تغییر زمان نوبت</button>' +
								'<button type="button" class="btn btn-outline btn-sm js-omid-cancel-appt" data-code="' + it.tracking_code + '" style="border-color:rgba(248,113,113,0.45);color:#fca5a5;">لغو نوبت</button>' +
							  '</div>' +
							  '<div class="omid-reschedule-panel" id="resched-' + it.tracking_code + '" style="display:none;">' +
								'<div style="display:grid;gap:8px;">' +
									'<input type="date" class="js-resched-date" dir="ltr" value="' + (it.preferred_date || '') + '" />' +
									'<select class="js-resched-slot">' +
										'<option value="شیفت صبح (۹ تا ۱۳)">شیفت صبح (۹ تا ۱۳)</option>' +
										'<option value="شیفت عصر (۱۵ تا ۲۰)">شیفت عصر (۱۵ تا ۲۰)</option>' +
										'<option value="اولین وقت خالی">اولین وقت خالی</option>' +
									'</select>' +
									'<button type="button" class="btn btn-gold btn-sm js-omid-save-resched" data-code="' + it.tracking_code + '">ثبت زمان جدید</button>' +
								'</div>' +
							  '</div>'
							: '';
						return '<div class="omid-history-item">' +
							'<div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">' +
								'<strong>' + (it.department || '') + ' — ' + (it.doctor || '') + '</strong>' +
								'<span class="chip chip-blue" dir="ltr">' + it.tracking_code + '</span>' +
							'</div>' +
							'<div style="color:var(--fg-muted);margin-top:4px;">زمان: ' + (it.preferred_date || '') + ' | ' + (it.time_slot || '') + ' | وضعیت: <strong>' + (it.status_label || '') + '</strong></div>' +
							actions +
						'</div>';
					}).join('');
					hBox.style.display = 'grid';

					hBox.querySelectorAll('.js-omid-open-resched').forEach(function (btn) {
						btn.addEventListener('click', function () {
							var p = document.getElementById('resched-' + btn.getAttribute('data-code'));
							if (p) p.style.display = (p.style.display === 'none') ? 'block' : 'none';
						});
					});
					hBox.querySelectorAll('.js-omid-save-resched').forEach(function (btn) {
						btn.addEventListener('click', function () {
							var code = btn.getAttribute('data-code');
							var p = document.getElementById('resched-' + code);
							var nd = p ? (p.querySelector('.js-resched-date') || {}).value : '';
							var ns = p ? (p.querySelector('.js-resched-slot') || {}).value : '';
							setTrackNotice('info', 'در حال ثبت زمان جدید نوبت...');
							postV11('omid_reschedule_appointment', { tracking_code: code, phone: ph, new_date: nd, new_time_slot: ns }).then(function (r) {
								if (r && r.success) {
									setTrackNotice('success', r.data.message);
									histBtn.click();
								} else {
									setTrackNotice('error', (r && r.data && r.data.message) ? r.data.message : 'خطا در تغییر زمان.');
								}
							});
						});
					});
					hBox.querySelectorAll('.js-omid-cancel-appt').forEach(function (btn) {
						btn.addEventListener('click', function () {
							var code = btn.getAttribute('data-code');
							setTrackNotice('info', 'در حال لغو نوبت...');
							postV11('omid_cancel_appointment', { tracking_code: code, phone: ph }).then(function (r) {
								if (r && r.success) {
									setTrackNotice('success', r.data.message);
									histBtn.click();
								} else {
									setTrackNotice('error', (r && r.data && r.data.message) ? r.data.message : 'خطا در لغو نوبت.');
								}
							});
						});
					});
				}).catch(function () {
					setTrackNotice('error', 'خطا در ارتباط با سرور.');
				});
			});
		}
	}

	function bootV104() {
		initExtraDocFilters();
		initVoiceTracking();
		initContactForm();
		initLabPacsForm();
		initNewsletterForm();
		attachLiveClear2(document.getElementById('omid-inquiry-track-form'), document.getElementById('omid-inquiry-track-msg'));
		attachLiveClear2(document.getElementById('omid-contact-form'), document.getElementById('omid-contact-msg'));
		attachLiveClear2(document.getElementById('omid-lab-pacs-form'), document.getElementById('omid-lab-pacs-msg'));
		attachLiveClear2(document.getElementById('omid-newsletter-form'), document.getElementById('omid-newsletter-msg'));
		initSearchFormsValidation();
		initGalleryLightbox();
		initImageResilience();
		initBookingV11();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', bootV104);
	} else {
		bootV104();
	}
})();
