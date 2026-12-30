(function () {
	'use strict';

	const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	const isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);

	// 1. Top Reading Progress Luminous Bar
	const progressBar = document.getElementById('omid-scroll-progress');
	if (progressBar) {
		const updateProgress = function () {
			const doc = document.documentElement;
			const maxScroll = Math.max(1, doc.scrollHeight - window.innerHeight);
			const ratio = Math.min(1, Math.max(0, (window.scrollY || 0) / maxScroll));
			progressBar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
		};
		window.addEventListener('scroll', updateProgress, { passive: true });
		updateProgress();
	}

	// 2. Interactive Ambient Cursor Aura + Specular Glass Card Spotlight (Desktop)
	if (!prefersReduced && !isTouch) {
		const auraCanvas = document.querySelector('.omid-aura-canvas');
		if (auraCanvas) {
			let rafPending = false;
			let lastX = window.innerWidth * 0.5;
			let lastY = window.innerHeight * 0.3;
			window.addEventListener('pointermove', function (e) {
				lastX = e.clientX;
				lastY = e.clientY;
				if (!rafPending) {
					rafPending = true;
					requestAnimationFrame(function () {
						auraCanvas.style.setProperty('--cx', lastX + 'px');
						auraCanvas.style.setProperty('--cy', lastY + 'px');
						rafPending = false;
					});
				}
			}, { passive: true });
		}

		// Attach Specular Spotlight to Glass Cards
		const spotlightSelectors = [
			'.v8-spotlight',
			'.v10-dock-card',
			'.v10-doc-card',
			'.v10-diag-card',
			'.v10-booking-card',
			'.v10-accred-card',
			'.v10-footer-contact-card',
			'.v9-journey-step',
			'.v9-panel-glass',
			'.v9-survey-shell',
			'.card',
			'.v6-dept-card',
			'.v6-doc-card',
			'.v6-glass-panel',
			'.v6-hub-card',
			'.service-shortcut',
			'.wc-symptom-btn',
			'.wc-pathway-card',
			'.lux-bento-item',
			'.portal-card',
			'.lux-side-card',
			'.about-kpi-card',
			'.about-leader-card',
			'.about-cert-card',
			'.about-nav-card'
		].join(',');

		document.querySelectorAll(spotlightSelectors).forEach(function (el) {
			el.classList.add('v8-spotlight');
			el.addEventListener('pointermove', function (e) {
				const rect = el.getBoundingClientRect();
				el.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
				el.style.setProperty('--my', (e.clientY - rect.top) + 'px');
			}, { passive: true });
		});

		// 3. Subtle 3D Perspective Tilt on Hero Stage Frame
		const heroStage = document.querySelector('.v6-stage-frame');
		if (heroStage) {
			heroStage.addEventListener('pointermove', function (e) {
				const r = heroStage.getBoundingClientRect();
				const px = (e.clientX - r.left) / r.width;
				const py = (e.clientY - r.top) / r.height;
				const rotY = (px - 0.5) * 6;
				const rotX = (0.5 - py) * 5;
				heroStage.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
				heroStage.style.setProperty('--my', (py * 100).toFixed(1) + '%');
				heroStage.style.transform = 'perspective(1100px) rotateX(' + rotX.toFixed(2) + 'deg) rotateY(' + rotY.toFixed(2) + 'deg) translateY(-2px)';
			}, { passive: true });
			heroStage.addEventListener('pointerleave', function () {
				heroStage.style.transform = '';
			});
		}
	}

	// 4. Smooth Farsi-Digit KPI Count-Up Animation
	const faDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
	function toFa(num) {
		return String(num).replace(/\d/g, function (d) { return faDigits[Number(d)]; });
	}
	function toEn(str) {
		return String(str)
			.replace(/[۰-۹]/g, function (d) { return String(faDigits.indexOf(d)); })
			.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
	}

	const statNums = document.querySelectorAll('.v6-stat-num, .quality-score-box strong');
	if (!prefersReduced && statNums.length && 'IntersectionObserver' in window) {
		const countObserver = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (!entry.isIntersecting) return;
				const el = entry.target;
				countObserver.unobserve(el);
				const raw = el.textContent.trim();
				const en = toEn(raw);
				const match = en.match(/^(\d+(?:\.\d+)?)(.*)$/);
				if (!match) return;
				const targetVal = parseFloat(match[1]);
				const suffix = match[2] || '';
				const isFloat = match[1].indexOf('.') !== -1;
				const duration = 1100;
				const start = performance.now();

				function step(now) {
					const t = Math.min(1, (now - start) / duration);
					const eased = 1 - Math.pow(1 - t, 3);
					const cur = targetVal * eased;
					const formatted = isFloat ? cur.toFixed(1) : Math.round(cur);
					el.textContent = toFa(formatted) + suffix;
					if (t < 1) requestAnimationFrame(step);
				}
				requestAnimationFrame(step);
			});
		}, { threshold: 0.35 });

		statNums.forEach(function (el) { countObserver.observe(el); });
	}
})();
