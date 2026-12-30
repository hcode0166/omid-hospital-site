(function () {
	'use strict';

	function parseConfig(root) {
		var el = root.querySelector('.omid-spatial-config');
		if (!el) return null;
		try {
			return JSON.parse(el.textContent || '{}');
		} catch (err) {
			return null;
		}
	}

	function clamp(val, min, max) {
		return Math.max(min, Math.min(max, val));
	}

	/* ==========================================================
	 * 1. VIRTUAL TOUR CONTROLLER
	 * ========================================================== */
	function initVirtualTour(root) {
		var cfg = parseConfig(root);
		if (!cfg || !Array.isArray(cfg.scenes) || !cfg.scenes.length) return;

		var stage = root.querySelector('[data-tour-stage]');
		var panLayer = root.querySelector('[data-tour-pan-layer]');
		var imgEl = root.querySelector('[data-tour-img]');
		var hotspotsEl = root.querySelector('[data-tour-hotspots]');
		var titleEl = root.querySelector('[data-tour-title]');
		var subEl = root.querySelector('[data-tour-subtitle]');
		var floorBadgeEl = root.querySelector('[data-tour-floor-badge]');
		var link3dEl = root.querySelector('[data-tour-3d-link]');
		var embedLayer = root.querySelector('[data-tour-embed-layer]');
		var embedBtn = root.querySelector('[data-tour-toggle-embed]');
		var autoBtn = root.querySelector('[data-tour-autopan]');
		var zoomInBtn = root.querySelector('[data-tour-zoom-in]');
		var zoomOutBtn = root.querySelector('[data-tour-zoom-out]');
		var resetBtn = root.querySelector('[data-tour-reset]');
		var fsBtn = root.querySelector('[data-tour-fullscreen]');
		var thumbBtns = Array.prototype.slice.call(root.querySelectorAll('[data-tour-scene-btn]'));

		var state = {
			sceneId: cfg.defaultScene || cfg.scenes[0].id,
			panX: 0,
			panY: 0,
			zoom: 1.18,
			dragging: false,
			lastX: 0,
			lastY: 0,
			autoPan: true,
			autoDir: 1,
			rafId: null
		};

		// Support ?scene=<id> deep-link from 3D building viewer
		try {
			var params = new URLSearchParams(window.location.search);
			var requested = params.get('scene');
			if (requested && cfg.scenes.some(function (s) { return s.id === requested; })) {
				state.sceneId = requested;
			}
		} catch (e) {}

		function applyTransform() {
			var maxX = Math.max(0, (state.zoom - 1) * 42);
			var maxY = Math.max(0, (state.zoom - 1) * 28);
			state.panX = clamp(state.panX, -maxX, maxX);
			state.panY = clamp(state.panY, -maxY, maxY);
			if (panLayer) {
				panLayer.style.transform =
					'translate3d(' + state.panX.toFixed(2) + '%, ' + state.panY.toFixed(2) + '%, 0) scale(' + state.zoom.toFixed(3) + ')';
			}
		}

		function renderHotspots(scene) {
			if (!hotspotsEl) return;
			hotspotsEl.innerHTML = '';
			var list = Array.isArray(scene.hotspots) ? scene.hotspots : [];
			list.forEach(function (hs) {
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'omid-tour-hotspot';
				btn.style.left = clamp(Number(hs.x) || 50, 8, 92) + '%';
				btn.style.top = clamp(Number(hs.y) || 50, 14, 78) + '%';
				btn.textContent = hs.label || 'مشاهده بخش';
				btn.addEventListener('click', function (ev) {
					ev.stopPropagation();
					if (hs.targetScene) {
						loadScene(hs.targetScene);
					}
				});
				hotspotsEl.appendChild(btn);
			});
		}

		function loadScene(sceneId) {
			var found = cfg.scenes.filter(function (s) { return s.id === sceneId; })[0] || cfg.scenes[0];
			if (!found) return;
			state.sceneId = found.id;
			state.panX = 0;
			state.panY = 0;
			state.zoom = 1.18;

			if (panLayer) panLayer.classList.add('is-fading');
			setTimeout(function () {
				if (imgEl) {
					imgEl.src = found.resolvedImage || found.fallbackImage || '';
					imgEl.alt = found.title || '';
				}
				if (titleEl) titleEl.textContent = found.title || '';
				if (subEl) subEl.textContent = found.subtitle || '';
				if (floorBadgeEl) floorBadgeEl.textContent = found.floor || '';
				if (link3dEl && cfg.building3dUrl) {
					link3dEl.href = cfg.building3dUrl + (found.floorId ? ('?floor=' + encodeURIComponent(found.floorId)) : '');
				}
				renderHotspots(found);
				applyTransform();
				if (panLayer) panLayer.classList.remove('is-fading');
			}, 120);

			thumbBtns.forEach(function (btn) {
				var active = btn.getAttribute('data-tour-scene-btn') === found.id;
				btn.classList.toggle('is-active', active);
				btn.setAttribute('aria-selected', active ? 'true' : 'false');
			});
		}

		function tickAutoPan() {
			if (state.autoPan && !state.dragging && (!embedLayer || embedLayer.hidden)) {
				var maxX = Math.max(2, (state.zoom - 1) * 40);
				state.panX += 0.035 * state.autoDir;
				if (state.panX >= maxX) {
					state.panX = maxX;
					state.autoDir = -1;
				} else if (state.panX <= -maxX) {
					state.panX = -maxX;
					state.autoDir = 1;
				}
				applyTransform();
			}
			state.rafId = window.requestAnimationFrame(tickAutoPan);
		}

		function onPointerDown(ev) {
			if (ev.target && ev.target.closest && ev.target.closest('button, a, iframe')) return;
			state.dragging = true;
			state.lastX = ev.clientX;
			state.lastY = ev.clientY;
			if (stage) stage.classList.add('is-dragging');
		}

		function onPointerMove(ev) {
			if (!state.dragging || !stage) return;
			var rect = stage.getBoundingClientRect();
			var dx = ((ev.clientX - state.lastX) / Math.max(rect.width, 1)) * 100;
			var dy = ((ev.clientY - state.lastY) / Math.max(rect.height, 1)) * 100;
			state.lastX = ev.clientX;
			state.lastY = ev.clientY;
			state.panX += dx;
			state.panY += dy;
			applyTransform();
		}

		function onPointerUp() {
			state.dragging = false;
			if (stage) stage.classList.remove('is-dragging');
		}

		if (stage) {
			stage.addEventListener('pointerdown', onPointerDown);
			window.addEventListener('pointermove', onPointerMove);
			window.addEventListener('pointerup', onPointerUp);
			stage.addEventListener('wheel', function (ev) {
				if (embedLayer && !embedLayer.hidden) return;
				ev.preventDefault();
				var delta = ev.deltaY < 0 ? 0.12 : -0.12;
				state.zoom = clamp(state.zoom + delta, 1.0, 2.2);
				applyTransform();
			}, { passive: false });
		}

		thumbBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (embedLayer && !embedLayer.hidden) {
					embedLayer.hidden = true;
					if (embedBtn) embedBtn.classList.remove('is-active');
				}
				loadScene(btn.getAttribute('data-tour-scene-btn'));
			});
		});

		if (autoBtn) {
			autoBtn.addEventListener('click', function () {
				state.autoPan = !state.autoPan;
				autoBtn.setAttribute('aria-pressed', state.autoPan ? 'true' : 'false');
			});
		}

		if (zoomInBtn) {
			zoomInBtn.addEventListener('click', function () {
				state.zoom = clamp(state.zoom + 0.18, 1.0, 2.2);
				applyTransform();
			});
		}

		if (zoomOutBtn) {
			zoomOutBtn.addEventListener('click', function () {
				state.zoom = clamp(state.zoom - 0.18, 1.0, 2.2);
				applyTransform();
			});
		}

		if (resetBtn) {
			resetBtn.addEventListener('click', function () {
				state.panX = 0;
				state.panY = 0;
				state.zoom = 1.18;
				applyTransform();
			});
		}

		if (fsBtn && stage) {
			fsBtn.addEventListener('click', function () {
				if (!document.fullscreenElement) {
					if (stage.requestFullscreen) stage.requestFullscreen();
				} else if (document.exitFullscreen) {
					document.exitFullscreen();
				}
			});
		}

		if (embedBtn && embedLayer) {
			embedBtn.addEventListener('click', function () {
				embedLayer.hidden = !embedLayer.hidden;
				embedBtn.classList.toggle('is-active', !embedLayer.hidden);
			});
		}

		// Respect prefers-reduced-motion
		if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			state.autoPan = false;
			if (autoBtn) autoBtn.setAttribute('aria-pressed', 'false');
		}

		loadScene(state.sceneId);
		tickAutoPan();
	}

	/* ==========================================================
	 * 2. 3D BUILDING CONTROLLER
	 * ========================================================== */
	function initBuilding3D(root) {
		var cfg = parseConfig(root);
		if (!cfg || !Array.isArray(cfg.floors) || !cfg.floors.length) return;

		var viewport = root.querySelector('[data-b3d-viewport]');
		var tower = root.querySelector('[data-b3d-tower]');
		var slabs = Array.prototype.slice.call(root.querySelectorAll('[data-b3d-slab]'));
		var selectBtns = Array.prototype.slice.call(root.querySelectorAll('[data-b3d-select]'));
		var explodeBtn = root.querySelector('[data-b3d-explode]');
		var autoBtn = root.querySelector('[data-b3d-autorotate]');
		var resetBtn = root.querySelector('[data-b3d-reset]');
		var glbToggleBtn = root.querySelector('[data-b3d-toggle-glb]');
		var glbStage = root.querySelector('[data-b3d-glb-stage]');

		var imgEl = root.querySelector('[data-b3d-img]');
		var codeEl = root.querySelector('[data-b3d-code]');
		var titleEl = root.querySelector('[data-b3d-title]');
		var subEl = root.querySelector('[data-b3d-sub]');
		var unitsEl = root.querySelector('[data-b3d-units]');
		var tourLinkEl = root.querySelector('[data-b3d-tour-link]');

		var state = {
			floorId: cfg.floors[0].id,
			rotX: 58,
			rotZ: -34,
			scale: 1,
			exploded: false,
			autoRotate: false,
			dragging: false,
			lastX: 0,
			lastY: 0,
			glbLoaded: false
		};

		// Support ?floor=fl-2 deep-link
		try {
			var params = new URLSearchParams(window.location.search);
			var reqFloor = params.get('floor');
			if (reqFloor && cfg.floors.some(function (f) { return f.id === reqFloor; })) {
				state.floorId = reqFloor;
			}
		} catch (e) {}

		function applyTowerTransform() {
			if (!tower) return;
			tower.style.transform =
				'scale(' + state.scale.toFixed(3) + ') rotateX(' + state.rotX.toFixed(1) + 'deg) rotateZ(' + state.rotZ.toFixed(1) + 'deg)';
		}

		function selectFloor(floorId) {
			var floor = cfg.floors.filter(function (f) { return f.id === floorId; })[0] || cfg.floors[0];
			if (!floor) return;
			state.floorId = floor.id;
			var activeLevel = Number(floor.level || 0);

			slabs.forEach(function (slab) {
				var sid = slab.getAttribute('data-b3d-slab');
				var lvl = Number(slab.getAttribute('data-floor-level') || 0);
				slab.classList.toggle('is-selected', sid === floor.id);
				slab.classList.toggle('is-above-selected', lvl > activeLevel);
			});

			selectBtns.forEach(function (btn) {
				var active = btn.getAttribute('data-b3d-select') === floor.id;
				btn.classList.toggle('is-active', active);
				btn.setAttribute('aria-selected', active ? 'true' : 'false');
			});

			if (imgEl && floor.image) {
				imgEl.src = floor.image;
				imgEl.alt = floor.label || '';
			}
			if (codeEl) codeEl.textContent = floor.code || '';
			if (titleEl) titleEl.textContent = floor.label || '';
			if (subEl) subEl.textContent = floor.shortTitle || '';

			if (unitsEl) {
				unitsEl.innerHTML = '';
				var units = Array.isArray(floor.units) ? floor.units : [];
				units.forEach(function (u) {
					var row = document.createElement('div');
					row.className = 'omid-b3d-unit' + (u.style === 'red' ? ' is-emergency' : '');

					var textWrap = document.createElement('div');
					var st = document.createElement('strong');
					st.textContent = u.title || '';
					var sp = document.createElement('span');
					sp.textContent = u.desc || '';
					textWrap.appendChild(st);
					textWrap.appendChild(sp);
					row.appendChild(textWrap);

					if (u.badge) {
						var badge = document.createElement('span');
						badge.className = 'omid-b3d-unit-badge';
						badge.setAttribute('dir', 'ltr');
						badge.textContent = u.badge;
						row.appendChild(badge);
					}
					unitsEl.appendChild(row);
				});
			}

			if (tourLinkEl && cfg.virtualTourUrl) {
				tourLinkEl.href = cfg.virtualTourUrl + (floor.tourSceneId ? ('?scene=' + encodeURIComponent(floor.tourSceneId)) : '');
			}

			// If GLB model-viewer is active, smoothly orbit camera
			if (glbStage && !glbStage.hidden && floor.cameraOrbit) {
				var mv = glbStage.querySelector('model-viewer');
				if (mv) {
					mv.setAttribute('camera-orbit', floor.cameraOrbit);
				}
			}
		}

		function tickAutoRotate() {
			if (state.autoRotate && !state.dragging) {
				state.rotZ = (state.rotZ + 0.3) % 360;
				applyTowerTransform();
			}
			window.requestAnimationFrame(tickAutoRotate);
		}

		if (viewport) {
			viewport.addEventListener('pointerdown', function (ev) {
				if (ev.target && ev.target.closest && ev.target.closest('.omid-b3d-slab, model-viewer')) return;
				state.dragging = true;
				state.lastX = ev.clientX;
				state.lastY = ev.clientY;
				viewport.classList.add('is-dragging');
			});

			window.addEventListener('pointermove', function (ev) {
				if (!state.dragging) return;
				var dx = ev.clientX - state.lastX;
				var dy = ev.clientY - state.lastY;
				state.lastX = ev.clientX;
				state.lastY = ev.clientY;
				state.rotZ -= dx * 0.45;
				state.rotX = clamp(state.rotX - dy * 0.35, 32, 76);
				applyTowerTransform();
			});

			window.addEventListener('pointerup', function () {
				state.dragging = false;
				viewport.classList.remove('is-dragging');
			});
		}

		slabs.forEach(function (slab) {
			slab.addEventListener('click', function () {
				selectFloor(slab.getAttribute('data-b3d-slab'));
			});
		});

		selectBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				selectFloor(btn.getAttribute('data-b3d-select'));
			});
		});

		if (explodeBtn && tower) {
			explodeBtn.addEventListener('click', function () {
				state.exploded = !state.exploded;
				tower.classList.toggle('is-exploded', state.exploded);
				explodeBtn.setAttribute('aria-pressed', state.exploded ? 'true' : 'false');
			});
		}

		if (autoBtn) {
			autoBtn.addEventListener('click', function () {
				state.autoRotate = !state.autoRotate;
				autoBtn.setAttribute('aria-pressed', state.autoRotate ? 'true' : 'false');
			});
		}

		if (resetBtn) {
			resetBtn.addEventListener('click', function () {
				state.rotX = 58;
				state.rotZ = -34;
				state.scale = 1;
				state.exploded = false;
				if (tower) tower.classList.remove('is-exploded');
				if (explodeBtn) explodeBtn.setAttribute('aria-pressed', 'false');
				applyTowerTransform();
			});
		}

		if (glbToggleBtn && glbStage && cfg.hasAnyGlb) {
			glbToggleBtn.addEventListener('click', function () {
				var showingGlb = !glbStage.hidden;
				if (!showingGlb && !state.glbLoaded) {
					var isMob = window.innerWidth <= 768;
					var src = (isMob && cfg.hasMobileGlb)
						? cfg.models.mobile
						: (cfg.hasDesktopGlb ? cfg.models.desktop : cfg.models.mobile);

					var mv = document.createElement('model-viewer');
					mv.setAttribute('src', src);
					mv.setAttribute('poster', cfg.poster || '');
					mv.setAttribute('camera-controls', '');
					mv.setAttribute('auto-rotate', '');
					mv.setAttribute('shadow-intensity', '1');
					mv.setAttribute('alt', cfg.hospital || 'مدل سه‌بعدی بیمارستان امید');
					glbStage.appendChild(mv);
					state.glbLoaded = true;
				}
				glbStage.hidden = showingGlb;
				glbToggleBtn.classList.toggle('is-active', !showingGlb);
			});
		}

		applyTowerTransform();
		selectFloor(state.floorId);
		tickAutoRotate();
	}

	document.addEventListener('DOMContentLoaded', function () {
		var tours = document.querySelectorAll('[data-omid-virtual-tour]');
		Array.prototype.forEach.call(tours, initVirtualTour);

		var buildings = document.querySelectorAll('[data-omid-building-3d]');
		Array.prototype.forEach.call(buildings, initBuilding3D);
	});
})();
