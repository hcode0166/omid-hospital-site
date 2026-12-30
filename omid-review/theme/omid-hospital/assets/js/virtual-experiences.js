/* Omid Hospital — Virtual Tour & 3D Building Explorer (Vanilla JS, Zero CDN Dependencies) */
(function () {
	'use strict';

	function parseJsonNode(root, selector) {
		var el = root.querySelector(selector);
		if (!el) return null;
		try {
			return JSON.parse(el.textContent || '{}');
		} catch (err) {
			return null;
		}
	}

	function escapeHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	/* =========================================================
	   1. INTERACTIVE VIRTUAL TOUR VIEWER
	   ========================================================= */
	function initVirtualTour(root) {
		var config = parseJsonNode(root, 'script[data-omid-vt-config]');
		if (!config || !Array.isArray(config.scenes) || !config.scenes.length) {
			return;
		}

		var viewport = root.querySelector('[data-vt-viewport]');
		var layer = root.querySelector('[data-vt-layer]');
		var panoBg = root.querySelector('[data-vt-pano]');
		var hotspotsEl = root.querySelector('[data-vt-hotspots]');
		var titleEl = root.querySelector('[data-vt-title]');
		var descEl = root.querySelector('[data-vt-desc]');
		var floorEl = root.querySelector('[data-vt-floor]');
		var assetBadgeEl = root.querySelector('[data-vt-asset-badge]');
		var angleEl = root.querySelector('[data-vt-angle]');
		var thumbBtns = Array.prototype.slice.call(root.querySelectorAll('[data-vt-scene]'));
		var btnAuto = root.querySelector('[data-vt-action="autorotate"]');
		var btnZoomIn = root.querySelector('[data-vt-action="zoom-in"]');
		var btnZoomOut = root.querySelector('[data-vt-action="zoom-out"]');
		var btnReset = root.querySelector('[data-vt-action="reset"]');
		var btnFs = root.querySelector('[data-vt-action="fullscreen"]');
		var btnEmbedToggle = root.querySelector('[data-vt-action="toggle-embed"]');
		var embedWrap = root.querySelector('[data-vt-embed-wrap]');
		var stageWrap = root.querySelector('[data-vt-stage-wrap]');

		var sceneMap = {};
		config.scenes.forEach(function (scene) {
			sceneMap[scene.id] = scene;
		});

		var state = {
			sceneId: config.defaultScene && sceneMap[config.defaultScene] ? config.defaultScene : config.scenes[0].id,
			panX: 50,
			panY: 50,
			zoom: 1.08,
			autoRotate: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
			dragging: false,
			startX: 0,
			startY: 0,
			rafId: null,
			embedMode: false
		};

		function readHashScene() {
			var hash = window.location.hash || '';
			var m = hash.match(/scene=([a-zA-Z0-9_-]+)/);
			if (m && sceneMap[m[1]]) {
				return m[1];
			}
			return null;
		}

		var hashScene = readHashScene();
		if (hashScene) {
			state.sceneId = hashScene;
		}

		function applyTransform() {
			if (!panoBg) return;
			var normAngle = Math.round(((state.panX % 100) + 100) % 100 * 3.6);
			panoBg.style.backgroundPosition = state.panX.toFixed(2) + '% ' + state.panY.toFixed(2) + '%';
			panoBg.style.transform = 'scale(' + state.zoom.toFixed(2) + ')';
			if (angleEl) {
				angleEl.textContent = normAngle + '°';
			}
		}

		function renderHotspots(scene) {
			if (!hotspotsEl) return;
			var list = Array.isArray(scene.hotspots) ? scene.hotspots : [];
			hotspotsEl.innerHTML = list.map(function (hs) {
				var x = Number(hs.x) || 50;
				var y = Number(hs.y) || 50;
				var target = escapeHtml(hs.targetScene || '');
				var label = escapeHtml(hs.label || 'انتقال به بخش بعدی');
				return (
					'<button type="button" class="omid-vt-hotspot" data-target-scene="' + target + '" style="left:' + x + '%;top:' + y + '%;">' +
						'<span class="omid-vt-hotspot-dot" aria-hidden="true"></span>' +
						'<span>' + label + '</span>' +
					'</button>'
				);
			}).join('');

			Array.prototype.slice.call(hotspotsEl.querySelectorAll('[data-target-scene]')).forEach(function (btn) {
				btn.addEventListener('click', function (e) {
					e.stopPropagation();
					var nextId = btn.getAttribute('data-target-scene');
					if (nextId && sceneMap[nextId]) {
						setScene(nextId, true);
					}
				});
			});
		}

		function setScene(sceneId, updateHash) {
			var scene = sceneMap[sceneId];
			if (!scene) return;
			state.sceneId = sceneId;
			state.panX = 50;
			state.panY = 50;
			state.zoom = 1.08;

			if (layer) {
				layer.classList.add('is-switching');
			}

			var imgSrc = scene.activeImageUrl || scene.previewImage || '';
			if (panoBg && imgSrc) {
				panoBg.style.backgroundImage = 'url("' + imgSrc.replace(/"/g, '\\"') + '")';
			}
			if (titleEl) titleEl.textContent = scene.title || '';
			if (descEl) descEl.textContent = scene.description || '';
			if (floorEl) floorEl.textContent = (scene.floor || '') + (scene.badge ? ' · ' + scene.badge : '');
			if (assetBadgeEl) {
				if (scene.hasDedicated360) {
					assetBadgeEl.textContent = 'نمای ۳۶۰ درجه اختصاصی فعال';
					assetBadgeEl.className = 'omid-vx-pill is-live';
				} else {
					assetBadgeEl.textContent = 'نمای واقعی بیمارستان (آماده دریافت پانوراما ۳۶۰°)';
					assetBadgeEl.className = 'omid-vx-pill is-gold';
				}
			}

			renderHotspots(scene);
			applyTransform();

			thumbBtns.forEach(function (btn) {
				var active = btn.getAttribute('data-vt-scene') === sceneId;
				btn.classList.toggle('is-active', active);
				btn.setAttribute('aria-pressed', active ? 'true' : 'false');
			});

			if (updateHash && window.history && window.history.replaceState) {
				window.history.replaceState(null, '', '#scene=' + encodeURIComponent(sceneId));
			}

			window.setTimeout(function () {
				if (layer) layer.classList.remove('is-switching');
			}, 180);
		}

		function tick() {
			if (state.autoRotate && !state.dragging && !state.embedMode) {
				state.panX = (state.panX + 0.035) % 100;
				applyTransform();
			}
			state.rafId = window.requestAnimationFrame(tick);
		}

		if (viewport) {
			viewport.addEventListener('pointerdown', function (e) {
				if (e.target.closest('button, a')) return;
				state.dragging = true;
				state.startX = e.clientX;
				state.startY = e.clientY;
				viewport.classList.add('is-dragging');
				if (viewport.setPointerCapture) {
					try { viewport.setPointerCapture(e.pointerId); } catch (err) {}
				}
			});

			viewport.addEventListener('pointermove', function (e) {
				if (!state.dragging) return;
				var dx = e.clientX - state.startX;
				var dy = e.clientY - state.startY;
				state.startX = e.clientX;
				state.startY = e.clientY;
				state.panX = state.panX - dx * 0.14;
				state.panY = Math.max(20, Math.min(80, state.panY - dy * 0.10));
				applyTransform();
			});

			var endDrag = function () {
				state.dragging = false;
				viewport.classList.remove('is-dragging');
			};
			viewport.addEventListener('pointerup', endDrag);
			viewport.addEventListener('pointercancel', endDrag);
		}

		thumbBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var id = btn.getAttribute('data-vt-scene');
				if (id) setScene(id, true);
			});
		});

		if (btnAuto) {
			btnAuto.classList.toggle('is-active', state.autoRotate);
			btnAuto.addEventListener('click', function () {
				state.autoRotate = !state.autoRotate;
				btnAuto.classList.toggle('is-active', state.autoRotate);
			});
		}

		if (btnZoomIn) {
			btnZoomIn.addEventListener('click', function () {
				state.zoom = Math.min(2.2, state.zoom + 0.18);
				applyTransform();
			});
		}

		if (btnZoomOut) {
			btnZoomOut.addEventListener('click', function () {
				state.zoom = Math.max(1.0, state.zoom - 0.18);
				applyTransform();
			});
		}

		if (btnReset) {
			btnReset.addEventListener('click', function () {
				state.panX = 50;
				state.panY = 50;
				state.zoom = 1.08;
				applyTransform();
			});
		}

		if (btnFs && stageWrap) {
			btnFs.addEventListener('click', function () {
				if (!document.fullscreenElement) {
					if (stageWrap.requestFullscreen) stageWrap.requestFullscreen();
				} else if (document.exitFullscreen) {
					document.exitFullscreen();
				}
			});
		}

		if (btnEmbedToggle && embedWrap && viewport) {
			btnEmbedToggle.addEventListener('click', function () {
				state.embedMode = !state.embedMode;
				btnEmbedToggle.classList.toggle('is-active', state.embedMode);
				embedWrap.hidden = !state.embedMode;
				viewport.hidden = state.embedMode;
			});
		}

		window.addEventListener('hashchange', function () {
			var next = readHashScene();
			if (next && next !== state.sceneId) {
				setScene(next, false);
			}
		});

		setScene(state.sceneId, false);
		tick();
	}

	/* =========================================================
	   2. INTERACTIVE 3D BUILDING EXPLORER
	   ========================================================= */
	function initBuilding3D(root) {
		var config = parseJsonNode(root, 'script[data-omid-b3d-config]');
		if (!config || !Array.isArray(config.floors) || !config.floors.length) {
			return;
		}

		var stage = root.querySelector('[data-b3d-stage]');
		var tower = root.querySelector('[data-b3d-tower]');
		var slabs = Array.prototype.slice.call(root.querySelectorAll('[data-b3d-slab]'));
		var floorPills = Array.prototype.slice.call(root.querySelectorAll('[data-b3d-floor-btn]'));
		var btnExplode = root.querySelector('[data-b3d-action="explode"]');
		var btnReset = root.querySelector('[data-b3d-action="reset"]');
		var btnRotateLeft = root.querySelector('[data-b3d-action="rot-left"]');
		var btnRotateRight = root.querySelector('[data-b3d-action="rot-right"]');

		var previewImg = root.querySelector('[data-b3d-preview-img]');
		var previewBadge = root.querySelector('[data-b3d-preview-badge]');
		var floorTitle = root.querySelector('[data-b3d-floor-title]');
		var floorSub = root.querySelector('[data-b3d-floor-sub]');
		var unitsWrap = root.querySelector('[data-b3d-units]');
		var tourLink = root.querySelector('[data-b3d-tour-link]');

		var floorMap = {};
		config.floors.forEach(function (fl) {
			floorMap[fl.id] = fl;
		});

		var state = {
			activeId: config.floors[config.floors.length - 1].id, // Default Ground Floor (fl-0)
			rotX: 56,
			rotZ: -34,
			exploded: true,
			dragging: false,
			startX: 0,
			startY: 0
		};

		function updateTowerTransform() {
			if (!tower) return;
			tower.style.transform = 'rotateX(' + state.rotX.toFixed(1) + 'deg) rotateZ(' + state.rotZ.toFixed(1) + 'deg)';
			var gap = state.exploded ? 56 : 28;
			var centerIndex = (slabs.length - 1) / 2;

			slabs.forEach(function (slab) {
				var level = Number(slab.getAttribute('data-level')) || 0;
				var id = slab.getAttribute('data-b3d-slab');
				var isActive = id === state.activeId;
				var zOffset = (level - centerIndex) * gap;
				var pullX = isActive ? 22 : 0;
				var scale = isActive ? 1.05 : 1;
				slab.style.transform =
					'translate3d(' + pullX + 'px, 0px, ' + zOffset + 'px) scale(' + scale + ')';
				slab.classList.toggle('is-active', isActive);
				slab.setAttribute('aria-pressed', isActive ? 'true' : 'false');
			});
		}

		function selectFloor(floorId) {
			var fl = floorMap[floorId];
			if (!fl) return;
			state.activeId = floorId;

			if (previewImg && fl.previewImage) {
				previewImg.src = fl.previewImage;
				previewImg.alt = fl.label || '';
			}
			if (previewBadge) {
				previewBadge.textContent = (fl.code ? fl.code + ' · ' : '') + (fl.label || '');
			}
			if (floorTitle) floorTitle.textContent = fl.label || '';
			if (floorSub) floorSub.textContent = fl.shortLabel || '';

			if (unitsWrap) {
				var units = Array.isArray(fl.units) ? fl.units : [];
				unitsWrap.innerHTML = units.map(function (u) {
					var isRed = u.style === 'red';
					var badgeText = String(u.badge || '');
					var isPhone = /^0[0-9\-+]{7,}$/.test(badgeText.replace(/\s+/g, ''));
					var badgeHtml = isPhone
						? '<a class="omid-b3d-unit-badge" dir="ltr" href="tel:' + escapeHtml(badgeText.replace(/[^0-9+]/g, '')) + '">' + escapeHtml(badgeText) + '</a>'
						: (badgeText ? '<span class="omid-b3d-unit-badge">' + escapeHtml(badgeText) + '</span>' : '');
					return (
						'<div class="omid-b3d-unit' + (isRed ? ' is-red' : '') + '">' +
							'<div>' +
								'<strong>' + escapeHtml(u.title || '') + '</strong>' +
								'<p>' + escapeHtml(u.desc || '') + '</p>' +
							'</div>' +
							badgeHtml +
						'</div>'
					);
				}).join('');
			}

			if (tourLink && config.virtualTourUrl) {
				var scene = fl.tourScene || 'lobby';
				tourLink.href = config.virtualTourUrl + '#scene=' + encodeURIComponent(scene);
			}

			floorPills.forEach(function (pill) {
				var active = pill.getAttribute('data-b3d-floor-btn') === floorId;
				pill.classList.toggle('is-active', active);
				pill.setAttribute('aria-pressed', active ? 'true' : 'false');
			});

			updateTowerTransform();
		}

		slabs.forEach(function (slab) {
			slab.addEventListener('click', function (e) {
				e.stopPropagation();
				var id = slab.getAttribute('data-b3d-slab');
				if (id) selectFloor(id);
			});
		});

		floorPills.forEach(function (pill) {
			pill.addEventListener('click', function () {
				var id = pill.getAttribute('data-b3d-floor-btn');
				if (id) selectFloor(id);
			});
		});

		if (stage) {
			stage.addEventListener('pointerdown', function (e) {
				if (e.target.closest('button, a')) return;
				state.dragging = true;
				state.startX = e.clientX;
				state.startY = e.clientY;
				stage.classList.add('is-dragging');
				if (stage.setPointerCapture) {
					try { stage.setPointerCapture(e.pointerId); } catch (err) {}
				}
			});

			stage.addEventListener('pointermove', function (e) {
				if (!state.dragging) return;
				var dx = e.clientX - state.startX;
				var dy = e.clientY - state.startY;
				state.startX = e.clientX;
				state.startY = e.clientY;
				state.rotZ = state.rotZ + dx * 0.45;
				state.rotX = Math.max(24, Math.min(76, state.rotX - dy * 0.30));
				updateTowerTransform();
			});

			var stopDrag = function () {
				state.dragging = false;
				stage.classList.remove('is-dragging');
			};
			stage.addEventListener('pointerup', stopDrag);
			stage.addEventListener('pointercancel', stopDrag);
		}

		if (btnExplode) {
			btnExplode.classList.toggle('is-active', state.exploded);
			btnExplode.addEventListener('click', function () {
				state.exploded = !state.exploded;
				btnExplode.classList.toggle('is-active', state.exploded);
				btnExplode.textContent = state.exploded ? 'نمای فشرده طبقات' : 'باز کردن طبقات (منفجر)';
				updateTowerTransform();
			});
		}

		if (btnRotateLeft) {
			btnRotateLeft.addEventListener('click', function () {
				state.rotZ -= 30;
				updateTowerTransform();
			});
		}

		if (btnRotateRight) {
			btnRotateRight.addEventListener('click', function () {
				state.rotZ += 30;
				updateTowerTransform();
			});
		}

		if (btnReset) {
			btnReset.addEventListener('click', function () {
				state.rotX = 56;
				state.rotZ = -34;
				state.exploded = true;
				if (btnExplode) {
					btnExplode.classList.add('is-active');
					btnExplode.textContent = 'نمای فشرده طبقات';
				}
				updateTowerTransform();
			});
		}

		selectFloor(state.activeId);
	}

	function boot() {
		Array.prototype.slice.call(document.querySelectorAll('[data-omid-virtual-tour]')).forEach(initVirtualTour);
		Array.prototype.slice.call(document.querySelectorAll('[data-omid-building-3d]')).forEach(initBuilding3D);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
