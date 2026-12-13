/*
 * Copyright (C) 2026 ProgiSeize <contact@progiseize.fr>
 *
 * This program and files/directory inner it is free software: you can
 * redistribute it and/or modify it under the terms of the
 * GNU Affero General Public License (AGPL) as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU AGPL for more details.
 *
 * You should have received a copy of the GNU AGPL
 * along with this program.  If not, see <https://www.gnu.org/licenses/agpl-3.0.html>.
 */

/*
 * Direct editing in the preview of the studio (admin/setup.php), on top of js/studio.js (window.lpaStudio):
 * - move the box (snaps on left / center / right), space from the edge, rounded corners, width of the fixed panel
 * - texts of the side box edited in place
 * - image dropped on the logo, the side box or the background
 * Every change is written in the fields of the inspector, so saving, undo and the count of changes stay the same.
 * Mouse only: the inspector stays the way to set everything with the keyboard.
 */
document.addEventListener('DOMContentLoaded', function () {
	'use strict';

	var S = window.lpaStudio;
	if (!S) {
		return;
	}
	var D = (S.labels && S.labels.direct) || {};
	var A = (S.labels && S.labels.align) || {};
	var form = S.form;
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var IMAGE_TYPES = /^image\/(jpeg|png|webp)$/i;
	var MIN_WIDTH_FOR_LAYOUT = 780;	// Under this width, the login page centers the box (see newloginplus.css)

	var doc = null;			// Document of the preview
	var ui = null;			// Elements of the overlay
	var drag = null;		// Drag in progress
	var pending = null;		// Mouse down on the box, not moved enough yet to be a drag
	var justDragged = false;
	var observer = null;

	var CSS = [
		'#lpd {position: fixed;inset: 0;z-index: 2147483000;pointer-events: none;font-family: "Sora", system-ui, sans-serif;--lpd-a: #6c6aa8;}',
		'#lpd * {box-sizing: border-box;}',
		'#lpd [hidden] {display: none !important;}',
		'#lpd .lpd-ctl {position: absolute;pointer-events: auto;opacity: 0;transition: opacity .15s;touch-action: none;user-select: none;}',
		'#lpd.on .lpd-ctl, #lpd.dragging .lpd-ctl.active {opacity: 1;}',
		'#lpd:not(.on):not(.dragging) .lpd-ctl {pointer-events: none;}',
		'#lpd.dragging .lpd-ctl:not(.active) {opacity: 0;pointer-events: none;}',
		'#lpd .lpd-outline {position: absolute;border: calc(1.5px * var(--lpd-k)) dashed var(--lpd-a);border-radius: calc(var(--loginplus-box-radius) + 4px * var(--lpd-k));opacity: 0;transition: opacity .15s;}',
		'#lpd.on .lpd-outline, #lpd.dragging-move .lpd-outline {opacity: .85;}',
		'#lpd .lpd-pill {display: inline-flex;align-items: center;gap: calc(6px * var(--lpd-k));padding: calc(4px * var(--lpd-k)) calc(10px * var(--lpd-k));border-radius: 999px;background: var(--lpd-a);color: #fff;font-size: calc(11.5px * var(--lpd-k));font-weight: 600;line-height: 1.4;white-space: nowrap;font-variant-numeric: tabular-nums;box-shadow: 0 calc(2px * var(--lpd-k)) calc(8px * var(--lpd-k)) rgba(31,36,51,.28);}',
		'#lpd .lpd-move {transform: translate(-50%, -50%);cursor: grab;}',
		'#lpd .lpd-move svg {width: calc(13px * var(--lpd-k));height: calc(13px * var(--lpd-k));fill: currentColor;}',
		'#lpd.dragging-move .lpd-move {cursor: grabbing;}',
		'#lpd .lpd-radius {width: calc(14px * var(--lpd-k));height: calc(14px * var(--lpd-k));margin: calc(-7px * var(--lpd-k)) 0 0 calc(-7px * var(--lpd-k));border: calc(2px * var(--lpd-k)) solid var(--lpd-a);border-radius: 50%;background: #fff;box-shadow: 0 1px calc(3px * var(--lpd-k)) rgba(0,0,0,.3);cursor: nwse-resize;}',
		'#lpd .lpd-gap {height: calc(24px * var(--lpd-k));margin-top: calc(-12px * var(--lpd-k));display: flex;align-items: center;justify-content: center;cursor: ew-resize;}',
		'#lpd .lpd-gap::before {content: "";position: absolute;left: calc(3px * var(--lpd-k));right: calc(3px * var(--lpd-k));top: 50%;border-top: calc(1.5px * var(--lpd-k)) dashed var(--lpd-a);}',
		'#lpd .lpd-gap .lpd-pill {position: relative;}',
		'#lpd .lpd-width {width: calc(16px * var(--lpd-k));height: calc(64px * var(--lpd-k));margin: calc(-32px * var(--lpd-k)) 0 0 calc(-8px * var(--lpd-k));display: flex;align-items: center;justify-content: center;cursor: ew-resize;}',
		'#lpd .lpd-width::before {content: "";width: calc(5px * var(--lpd-k));height: 100%;border-radius: 999px;background: var(--lpd-a);box-shadow: 0 0 0 calc(2px * var(--lpd-k)) #fff, 0 1px calc(4px * var(--lpd-k)) rgba(0,0,0,.35);}',
		'#lpd .lpd-zones {position: absolute;inset: 0;display: flex;opacity: 0;transition: opacity .15s;}',
		'#lpd.dragging-move .lpd-zones {opacity: 1;}',
		'#lpd .lpd-zones > div {flex: 1;display: flex;align-items: flex-end;justify-content: center;padding-bottom: calc(20px * var(--lpd-k));border-left: calc(1px * var(--lpd-k)) dashed rgba(255,255,255,.6);background: rgba(31,36,51,.14);transition: background-color .12s;}',
		'#lpd .lpd-zones > div:first-child {border-left: 0;}',
		'#lpd .lpd-zones > div .lpd-pill {background: rgba(31,36,51,.72);}',
		'#lpd .lpd-zones > div.hot {background: rgba(108,106,168,.3);}',
		'#lpd .lpd-zones > div.hot .lpd-pill {background: var(--lpd-a);}',
		'#lpd .lpd-drop {position: absolute;display: flex;align-items: center;justify-content: center;border: calc(2px * var(--lpd-k)) dashed var(--lpd-a);border-radius: calc(8px * var(--lpd-k));background: rgba(108,106,168,.2);}',
		'#lpd .lpd-drop.bad {border-color: #b42318;background: rgba(180,35,24,.14);}',
		'#lpd .lpd-drop.bad .lpd-pill {background: #b42318;}',
		'#lpd .lpd-badge {position: absolute;transform: translate(-50%, calc(-100% - 12px * var(--lpd-k)));background: #1f2433;}',
		'body.lpd-busy, body.lpd-busy * {user-select: none !important;}',
		'body.lpd-busy .lpp-hover {outline: none !important;}',
		'body#loginplus [data-lpd-text] {cursor: text;white-space: pre-wrap;min-width: 2em;border-radius: calc(3px * var(--lpd-k));outline-offset: calc(4px * var(--lpd-k));}',
		'body#loginplus [data-lpd-text]:hover {outline: calc(1.5px * var(--lpd-k)) dashed rgba(255,255,255,.8) !important;}',
		'body#loginplus [data-lpd-text]:focus {outline: calc(2px * var(--lpd-k)) solid #fff !important;}',
		'body#loginplus [data-lpd-text]:empty::before {content: attr(data-lpd-placeholder);opacity: .55;}'
	].join('\n');

	var GRIP = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="5.5" r="1.7"/><circle cx="15" cy="5.5" r="1.7"/><circle cx="9" cy="12" r="1.7"/><circle cx="15" cy="12" r="1.7"/><circle cx="9" cy="18.5" r="1.7"/><circle cx="15" cy="18.5" r="1.7"/></svg>';

	/* ---------- Helpers ---------- */

	function esc(text) {
		var d = document.createElement('div');
		d.textContent = text == null ? '' : String(text);
		return d.innerHTML;
	}

	function tpl() {
		return S.val('LOGINPLUS_TEMPLATE') || 'template_one';
	}

	function align() {
		return S.val('LOGINPLUS_BOX_ALIGN') || 'right';
	}

	function sideShown() {
		return S.val('LOGINPLUS_SHOW_SECONDARYBOX') === '1';
	}

	function wrapper() {
		return doc ? doc.getElementById('lpp-wrapper') : null;
	}

	function viewportWidth() {
		return doc.documentElement.clientWidth;
	}

	// Placement handles only where the login page uses the placement (not on small screens)
	function layoutEnabled() {
		return doc && doc.defaultView.innerWidth > MIN_WIDTH_FOR_LAYOUT && !!wrapper();
	}

	function setRadio(name, value) {
		var el = form.querySelector('input[name="' + name + '"][value="' + value + '"]');
		if (el && !el.checked) {
			el.checked = true;
			el.dispatchEvent(new Event('change', {bubbles: true}));
		}
	}

	function setRange(name, value) {
		var el = S.field(name);
		if (!el) {
			return 0;
		}
		var min = parseFloat(el.min || 0), max = parseFloat(el.max || 100);
		var v = Math.round(Math.min(max, Math.max(min, value)));
		if (String(v) !== el.value) {
			el.value = v;
			el.dispatchEvent(new Event('input', {bubbles: true}));
		}
		return v;
	}

	function place(el, left, top, width, height) {
		el.style.left = left + 'px';
		el.style.top = top + 'px';
		if (width !== undefined) {
			el.style.width = Math.max(0, width) + 'px';
		}
		if (height !== undefined) {
			el.style.height = Math.max(0, height) + 'px';
		}
	}

	function tip(text) {
		if (text && S.hoverTip) {
			S.hoverTip.textContent = text;
		}
	}

	/* ---------- Overlay ---------- */

	function build() {
		var style = doc.createElement('style');
		style.id = 'lpd-style';
		style.textContent = CSS;
		doc.head.appendChild(style);

		var root = doc.createElement('div');
		root.id = 'lpd';
		root.setAttribute('aria-hidden', 'true');
		root.innerHTML = ''
			+ '<div class="lpd-zones">'
			+ '<div data-zone="left"><span class="lpd-pill">' + esc(A.left) + '</span></div>'
			+ '<div data-zone="center"><span class="lpd-pill">' + esc(A.center) + '</span></div>'
			+ '<div data-zone="right"><span class="lpd-pill">' + esc(A.right) + '</span></div>'
			+ '</div>'
			+ '<div class="lpd-outline"></div>'
			+ '<div class="lpd-ctl lpd-move lpd-pill" data-ctl="move">' + GRIP + esc(D.move) + '</div>'
			+ '<div class="lpd-ctl lpd-gap" data-ctl="gap"><span class="lpd-pill"></span></div>'
			+ '<div class="lpd-ctl lpd-width" data-ctl="width"></div>'
			+ '<div class="lpd-ctl lpd-radius" data-ctl="radius"></div>'
			+ '<div class="lpd-drop" hidden><span class="lpd-pill"></span></div>'
			+ '<div class="lpd-badge lpd-pill" hidden></div>';
		doc.body.appendChild(root);

		ui = {
			root: root,
			zones: root.querySelector('.lpd-zones'),
			outline: root.querySelector('.lpd-outline'),
			move: root.querySelector('.lpd-move'),
			gap: root.querySelector('.lpd-gap'),
			gapLabel: root.querySelector('.lpd-gap .lpd-pill'),
			width: root.querySelector('.lpd-width'),
			radius: root.querySelector('.lpd-radius'),
			drop: root.querySelector('.lpd-drop'),
			dropLabel: root.querySelector('.lpd-drop .lpd-pill'),
			badge: root.querySelector('.lpd-badge')
		};
	}

	// Position of the handles, from the box as it is displayed
	function layout() {
		if (!doc || !ui || !doc.body.contains(ui.root)) {
			return;
		}
		var k = 1 / (S.scale() || 1);
		doc.documentElement.style.setProperty('--lpd-k', k.toFixed(3));

		var enabled = layoutEnabled();
		[ui.outline, ui.move, ui.gap, ui.width, ui.radius].forEach(function (el) {
			el.hidden = !enabled;
		});
		if (!enabled) {
			return;
		}

		var r = wrapper().getBoundingClientRect();
		var vw = viewportWidth();
		var pad = 4 * k;
		place(ui.outline, r.left - pad, r.top - pad, r.width + pad * 2, r.height + pad * 2);

		// Move: pill above the box, inside it when the box touches the top
		var moveY = r.top > 40 * k ? r.top - 18 * k : r.top + 20 * k;
		place(ui.move, r.left + r.width / 2, moveY);

		// Rounded corners: handle in the top left corner, further inside when the radius grows
		var radius = parseInt(S.val('LOGINPLUS_BOX_RADIUS'), 10) || 0;
		var inset = 10 * k + radius * 0.7;
		place(ui.radius, r.left + inset, r.top + inset);

		// Space from the edge: on the side of the box (always for the fixed panel)
		var showGap = tpl() === 'template_two' || align() !== 'center';
		ui.gap.hidden = !showGap;
		if (showGap) {
			var minGrab = 30 * k;
			var y = r.top + r.height / 2;
			if (align() === 'right') {
				var w = Math.max(vw - r.right, minGrab);
				place(ui.gap, vw - w, y, w);
			} else {
				place(ui.gap, 0, y, Math.max(r.left, minGrab));
			}
			ui.gapLabel.textContent = (S.val('LOGINPLUS_BOX_MARGIN') || 0) + ' px';
		}

		// Width of the fixed panel (without side box: with it, the panel takes all the width)
		var showWidth = tpl() === 'template_two' && !sideShown();
		ui.width.hidden = !showWidth;
		if (showWidth) {
			place(ui.width, align() === 'right' ? r.left : r.right, r.top + r.height / 2);
		}
	}

	var raf = 0;
	function layoutSoon() {
		if (raf) {
			return;
		}
		raf = requestAnimationFrame(function () {
			raf = 0;
			layout();
		});
	}

	// Follow the box during a short animation
	function layoutDuring(ms) {
		var end = Date.now() + ms;
		(function loop() {
			layout();
			if (Date.now() < end) {
				requestAnimationFrame(loop);
			}
		})();
	}

	function showBadge(text, x, y) {
		ui.badge.hidden = false;
		ui.badge.textContent = text;
		place(ui.badge, x, y);
	}

	/* ---------- Drags ---------- */

	function startDrag(type, e, captureEl) {
		var r = wrapper().getBoundingClientRect();
		drag = {
			type: type,
			pointerId: e.pointerId,
			startX: e.clientX,
			startY: e.clientY,
			rect: r,
			before: {
				align: align(),
				margin: S.val('LOGINPLUS_BOX_MARGIN'),
				radius: S.val('LOGINPLUS_BOX_RADIUS'),
				width: S.val('LOGINPLUS_BOX_WIDTH')
			},
			zone: align(),
			el: captureEl
		};
		try {
			captureEl.setPointerCapture(e.pointerId);
		} catch (err) {
			// The drag still works while the mouse stays in the preview
		}
		doc.body.classList.add('lpd-busy');
		ui.root.classList.add('dragging', 'dragging-' + type);
		var ctl = ui.root.querySelector('[data-ctl="' + type + '"]');
		if (ctl) {
			ctl.classList.add('active');
		}
		S.openSection(type === 'radius' ? 'formulaire' : 'mise', false);
		if (type === 'move') {
			wrapper().style.transition = 'none';
			highlightZone(drag.zone);
		}
		tip(D[type + 'Tip']);
	}

	function highlightZone(zone) {
		ui.zones.querySelectorAll('[data-zone]').forEach(function (z) {
			z.classList.toggle('hot', z.getAttribute('data-zone') === zone);
		});
	}

	function moveDrag(e) {
		var r = drag.rect;
		var vw = viewportWidth();
		var k = 1 / (S.scale() || 1);
		if (drag.type === 'move') {
			var dx = e.clientX - drag.startX;
			wrapper().style.transform = 'translateX(' + dx + 'px)';
			var center = r.left + r.width / 2 + dx;
			drag.zone = center < vw / 3 ? 'left' : (center < vw * 2 / 3 ? 'center' : 'right');
			highlightZone(drag.zone);
			layout();
		} else if (drag.type === 'gap') {
			setRange('LOGINPLUS_BOX_MARGIN', align() === 'right' ? vw - e.clientX : e.clientX);
			layout();
		} else if (drag.type === 'radius') {
			var cur = wrapper().getBoundingClientRect();
			var inside = ((e.clientX - cur.left) + (e.clientY - cur.top)) / 2;
			var v = setRange('LOGINPLUS_BOX_RADIUS', (inside - 10 * k) / 0.7);
			layout();
			showBadge(v + ' px', e.clientX, e.clientY);
		} else if (drag.type === 'width') {
			var now = wrapper().getBoundingClientRect();
			var width = align() === 'right' ? now.right - e.clientX : e.clientX - now.left;
			var wide = width / vw > 0.375;
			setRadio('LOGINPLUS_BOX_WIDTH', wide ? '1' : '0');
			layout();
			showBadge((wide ? D.wide + ' ½' : D.narrow + ' ¼'), e.clientX, e.clientY);
		}
	}

	function endDrag(cancel) {
		var d = drag;
		drag = null;
		try {
			d.el.releasePointerCapture(d.pointerId);
		} catch (err) {
			// Already released
		}
		doc.body.classList.remove('lpd-busy');
		ui.root.classList.remove('dragging', 'dragging-' + d.type);
		ui.root.querySelectorAll('.lpd-ctl.active').forEach(function (el) {
			el.classList.remove('active');
		});
		ui.badge.hidden = true;

		if (d.type === 'move') {
			var w = wrapper();
			var first = w.getBoundingClientRect();
			w.style.transform = '';
			if (!cancel) {
				setRadio('LOGINPLUS_BOX_ALIGN', d.zone);
			}
			// The box slides from where it was dropped to its place
			var last = w.getBoundingClientRect();
			var shift = first.left - last.left;
			if (!reduceMotion && Math.abs(shift) > 1) {
				w.style.transform = 'translateX(' + shift + 'px)';
				void w.offsetWidth;
				w.style.transition = 'transform .24s cubic-bezier(.2, .8, .2, 1)';
				w.style.transform = '';
				setTimeout(function () {
					w.style.transition = '';
				}, 260);
				layoutDuring(280);
			} else {
				w.style.transition = '';
			}
		} else if (cancel) {
			if (d.type === 'gap') {
				setRange('LOGINPLUS_BOX_MARGIN', parseFloat(d.before.margin) || 0);
			} else if (d.type === 'radius') {
				setRange('LOGINPLUS_BOX_RADIUS', parseFloat(d.before.radius) || 0);
			} else if (d.type === 'width') {
				setRadio('LOGINPLUS_BOX_WIDTH', d.before.width || '0');
			}
		}
		layoutSoon();
	}

	function isEditable(el) {
		return !!(el && el.closest && el.closest('input, textarea, select, button, a, [contenteditable], #lpd'));
	}

	/* ---------- Texts of the side box ---------- */

	function bindTexts() {
		var plain = (function () {
			var t = doc.createElement('div');
			t.setAttribute('contenteditable', 'plaintext-only');
			return t.contentEditable === 'plaintext-only';
		})();
		form.querySelectorAll('[data-text]').forEach(function (input) {
			var target = doc.querySelector(input.getAttribute('data-text'));
			if (!target) {
				return;
			}
			var single = input.tagName !== 'TEXTAREA';
			var rich = input.hasAttribute('data-html') && !!window.lpaRte;
			var labelEl = input.closest('.lpa-field') ? input.closest('.lpa-field').querySelector(':scope > span') : null;
			target.setAttribute('contenteditable', plain && !rich ? 'plaintext-only' : 'true');
			target.setAttribute('spellcheck', 'false');
			target.setAttribute('data-lpd-text', input.name);
			target.setAttribute('data-lpd-placeholder', labelEl ? labelEl.textContent : '');
			target.addEventListener('input', function () {
				if (rich) {
					// Formatted text: bold, italic... with the keyboard shortcuts, cleaned like in the editor of the panel
					var html = window.lpaRte.clean(target.innerHTML);
					if (input.value !== html) {
						input.value = html;
						input.dispatchEvent(new Event('input', {bubbles: true}));
					}
					return;
				}
				var text = target.textContent;
				if (single) {
					text = text.replace(/[\r\n]+/g, ' ');
					if (input.maxLength > 0) {
						text = text.slice(0, input.maxLength);
					}
				}
				if (input.value !== text) {
					input.value = text;
					input.dispatchEvent(new Event('input', {bubbles: true}));
				}
			});
			target.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' || (single && e.key === 'Enter')) {
					e.preventDefault();
					target.blur();
				}
			});
			target.addEventListener('paste', function (e) {
				e.preventDefault();
				var text = (e.clipboardData || window.clipboardData).getData('text/plain') || '';
				doc.execCommand('insertText', false, single ? text.replace(/[\r\n]+/g, ' ') : text);
			});
		});
	}

	/* ---------- Images dropped on the preview ---------- */

	function hasFiles(e) {
		var types = e.dataTransfer ? e.dataTransfer.types : null;
		return !!types && Array.prototype.indexOf.call(types, 'Files') !== -1;
	}

	// Which image is replaced, from the part under the mouse
	function dropTarget(el) {
		var side = el && el.closest ? el.closest('#lpp-side') : null;
		if (side && !side.classList.contains('lpp-hidden')) {
			return {field: 'sideimage', sec: 'encart', label: D.dropSide, el: side};
		}
		var box = el && el.closest ? el.closest('#lpp-box') : null;
		if (box) {
			var logo = doc.getElementById('lpp-logo');
			var shown = logo && !logo.classList.contains('lpp-hidden');
			return {field: 'logoimage', sec: 'logo', label: D.dropLogo, el: shown ? logo : box};
		}
		return {field: 'bgimage', sec: 'fond', label: D.dropBg, el: null};
	}

	function showDrop(target, bad) {
		var k = 1 / (S.scale() || 1);
		var m = 12 * k;
		if (target.el) {
			var r = target.el.getBoundingClientRect();
			place(ui.drop, r.left - 6 * k, r.top - 6 * k, r.width + 12 * k, r.height + 12 * k);
		} else {
			place(ui.drop, m, m, viewportWidth() - m * 2, doc.documentElement.clientHeight - m * 2);
		}
		ui.drop.classList.toggle('bad', !!bad);
		ui.dropLabel.textContent = bad ? D.dropBad : target.label;
		ui.drop.hidden = false;
	}

	function hideDrop() {
		ui.drop.hidden = true;
	}

	function draggedTypeIsBad(e) {
		var items = e.dataTransfer && e.dataTransfer.items;
		if (!items || !items.length || !items[0].type) {
			return false;	// Type unknown during the drag: checked on drop
		}
		return !IMAGE_TYPES.test(items[0].type);
	}

	function useFile(target, file) {
		var input = document.getElementById(target.field);
		if (!input || typeof DataTransfer === 'undefined') {
			return;
		}
		if (target.field === 'logoimage') {
			setRadio('logomode', 'alt');
		}
		var dt = new DataTransfer();
		dt.items.add(file);
		input.files = dt.files;
		input.dispatchEvent(new Event('change', {bubbles: true}));
		S.openSection(target.sec, true);
	}

	/* ---------- Binding of the preview ---------- */

	function bind() {
		var d = S.previewDoc();
		if (!d || d.getElementById('lpd')) {
			return;
		}
		doc = d;
		build();
		bindTexts();

		var root = doc.documentElement;
		root.addEventListener('mouseenter', function () {
			ui.root.classList.add('on');
		});
		root.addEventListener('mouseleave', function () {
			if (!drag) {
				ui.root.classList.remove('on');
			}
		});

		// Handles
		ui.root.addEventListener('pointerdown', function (e) {
			var ctl = e.target.closest('[data-ctl]');
			if (!ctl || e.button !== 0) {
				return;
			}
			e.preventDefault();
			startDrag(ctl.getAttribute('data-ctl'), e, ctl);
		});
		// Clicks on the overlay do not reach the preview (that opens a section)
		ui.root.addEventListener('click', function (e) {
			e.stopPropagation();
			if (e.target.closest('[data-ctl="move"]')) {
				S.openSection('mise', true);
			}
		});

		// The box itself can be dragged (not from a field, a link or a text being edited)
		doc.addEventListener('pointerdown', function (e) {
			if (drag || e.button !== 0 || !layoutEnabled() || isEditable(e.target)) {
				return;
			}
			var w = wrapper();
			if (w && w.contains(e.target)) {
				pending = {x: e.clientX, y: e.clientY, target: e.target, pointerId: e.pointerId};
			}
		});
		doc.addEventListener('pointermove', function (e) {
			if (drag) {
				if (e.pointerId === drag.pointerId) {
					moveDrag(e);
				}
				return;
			}
			if (pending && Math.abs(e.clientX - pending.x) + Math.abs(e.clientY - pending.y) > 5) {
				var p = pending;
				pending = null;
				startDrag('move', {clientX: p.x, clientY: p.y, pointerId: p.pointerId}, p.target);
				moveDrag(e);
			}
		});
		function stop(e) {
			pending = null;
			if (drag && (!e || e.pointerId === drag.pointerId)) {
				justDragged = true;
				setTimeout(function () {
					justDragged = false;
				}, 0);
				endDrag(e && e.type === 'pointercancel');
			}
		}
		doc.addEventListener('pointerup', stop);
		doc.addEventListener('pointercancel', stop);
		// No click (open a section) at the end of a drag
		doc.addEventListener('click', function (e) {
			if (justDragged) {
				e.stopPropagation();
				e.preventDefault();
			}
		}, true);

		// Help text for the handles and the texts (after the one of studio.js)
		doc.addEventListener('mouseover', function (e) {
			if (drag) {
				tip(D[drag.type + 'Tip']);
				return;
			}
			var ctl = e.target.closest ? e.target.closest('[data-ctl]') : null;
			if (ctl) {
				tip(D[ctl.getAttribute('data-ctl') + 'Tip']);
			} else if (e.target.closest && e.target.closest('[data-lpd-text]')) {
				tip(D.textTip);
			}
		});

		// Escape cancels the drag in progress
		doc.addEventListener('keydown', escape);

		// Images
		doc.addEventListener('dragover', function (e) {
			if (!hasFiles(e)) {
				return;
			}
			e.preventDefault();
			var bad = draggedTypeIsBad(e);
			e.dataTransfer.dropEffect = bad ? 'none' : 'copy';
			showDrop(dropTarget(e.target), bad);
		});
		doc.addEventListener('dragleave', function (e) {
			if (!e.relatedTarget || e.relatedTarget.ownerDocument !== doc) {
				hideDrop();
			}
		});
		doc.addEventListener('drop', function (e) {
			if (!hasFiles(e)) {
				return;
			}
			e.preventDefault();
			var target = dropTarget(e.target);
			var file = e.dataTransfer.files && e.dataTransfer.files[0];
			if (!file || !IMAGE_TYPES.test(file.type)) {
				showDrop(target, true);
				setTimeout(hideDrop, 1600);
				return;
			}
			hideDrop();
			useFile(target, file);
		});

		doc.defaultView.addEventListener('resize', layoutSoon);
		doc.defaultView.addEventListener('scroll', layoutSoon, true);
		if (observer) {
			observer.disconnect();
		}
		if (window.ResizeObserver) {
			observer = new ResizeObserver(layoutSoon);
			observer.observe(wrapper() || doc.body);
		}
		layout();
	}

	function escape(e) {
		if (e.key === 'Escape' && drag) {
			e.preventDefault();
			endDrag(true);
		}
	}

	S.frame.addEventListener('load', bind);
	form.addEventListener('input', layoutSoon);
	form.addEventListener('change', layoutSoon);
	document.getElementById('lpa-undo').addEventListener('click', layoutSoon);
	window.addEventListener('resize', layoutSoon);
	document.addEventListener('keydown', escape);

	// A file dropped next to the preview must not open the image in the browser
	['dragover', 'drop'].forEach(function (type) {
		window.addEventListener(type, function (e) {
			if (hasFiles(e) && !(e.target.closest && e.target.closest('.lpa-image'))) {
				e.preventDefault();
			}
		});
	});

	bind();
});
