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

/* Setup of the login page (admin/setup.php): live preview in a frame, click on the preview to edit a part, one save. */
document.addEventListener('DOMContentLoaded', function () {
	'use strict';

	var form = document.getElementById('lpa-studio');
	if (!form) {
		return;
	}

	var config = JSON.parse(form.getAttribute('data-config') || '{}');
	var L = config.labels || {};
	var frame = document.getElementById('lpa-preview');
	var device = document.getElementById('lpa-device');
	var stage = document.getElementById('lpa-stage');
	var main = document.getElementById('lpa-main');
	var insp = document.getElementById('lpa-insp');
	var stateEl = document.getElementById('lpa-state');
	var saveBtn = document.getElementById('lpa-save');
	var undoBtn = document.getElementById('lpa-undo');
	var hoverTip = document.getElementById('lpa-hovertip');

	var DEVICES = {
		desktop: {w: 1280, h: 800, chrome: 34, pad: 0, viewport: true},
		tablet: {w: 820, h: 1080, chrome: 0, pad: 22},
		mobile: {w: 390, h: 800, chrome: 0, pad: 14}
	};
	var store = window.sessionStorage || null;
	var view = {
		screen: (store && store.getItem('lpa-screen')) || 'login',
		device: (store && store.getItem('lpa-device')) || 'desktop'
	};
	if (!DEVICES[view.device]) {
		view.device = 'desktop';
	}

	/* ---------- Helpers ---------- */

	function field(name) {
		return form.elements[name];
	}

	function val(name) {
		var el = field(name);
		if (!el) {
			return '';
		}
		// Radio group, or checkbox with its hidden field before it
		if (typeof el.length === 'number' && !el.tagName) {
			for (var i = 0; i < el.length; i++) {
				if ((el[i].type === 'radio' || el[i].type === 'checkbox') && el[i].checked) {
					return el[i].value;
				}
			}
			for (var j = 0; j < el.length; j++) {
				if (el[j].type === 'hidden') {
					return el[j].value;
				}
			}
			return '';
		}
		return el.value;
	}

	function isOn(name) {
		return val(name) === '1';
	}

	// Darker (or lighter) variant of a color, for the hover state
	function shade(hex, percent) {
		var m = /^#?([0-9a-f]{6})/i.exec(hex || '');
		if (!m) {
			return hex;
		}
		var n = parseInt(m[1], 16);
		var r = n >> 16, g = (n >> 8) & 255, b = n & 255;
		var t = percent < 0 ? 0 : 255, p = Math.abs(percent) / 100;
		r = Math.round((t - r) * p) + r;
		g = Math.round((t - g) * p) + g;
		b = Math.round((t - b) * p) + b;
		return '#' + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
	}

	// Colors of a state (hover, focus) => normal color they replace in the preview while they are edited
	var STATE_OF = {
		'--loginplus-box-inputcolorfocus': '--loginplus-box-inputcolor',
		'--loginplus-box-inputbordercolorfocus': '--loginplus-box-inputbordercolor',
		'--loginplus-box-submitbackgroundhover': '--loginplus-box-submitbackground',
		'--loginplus-box-externalbackgroundhover': '--loginplus-box-externalbackground'
	};
	var stateField = null;

	function setColor(name, value) {
		var el = document.getElementById(name);
		if (!el) {
			return;
		}
		el.value = value;
		if (el.parentNode && el.parentNode.classList.contains('clr-field')) {
			el.parentNode.style.color = value;
		}
	}

	/* ---------- Images (chosen file not saved yet, or removal) ---------- */

	var objectUrls = {};

	function imageUrl(name) {
		var box = form.querySelector('.lpa-image[data-image="' + name + '"]');
		if (!box) {
			return '';
		}
		var input = document.getElementById(name);
		if (input && input.files && input.files[0]) {
			if (!objectUrls[name] || objectUrls[name].file !== input.files[0]) {
				if (objectUrls[name]) {
					URL.revokeObjectURL(objectUrls[name].url);
				}
				objectUrls[name] = {file: input.files[0], url: URL.createObjectURL(input.files[0])};
			}
			return objectUrls[name].url;
		}
		if (field('remove_' + name).value === '1') {
			return '';
		}
		return box.getAttribute('data-saved') || '';
	}

	function refreshImageField(name) {
		var box = form.querySelector('.lpa-image[data-image="' + name + '"]');
		if (!box) {
			return;
		}
		var url = imageUrl(name);
		var thumb = box.querySelector('.thumb');
		thumb.style.backgroundImage = url ? 'url("' + url + '")' : '';
		thumb.textContent = url ? '' : (L.noImage || '');
		var input = document.getElementById(name);
		var label = box.querySelector('.name');
		if (input.files && input.files[0]) {
			label.textContent = input.files[0].name;
		} else if (!url) {
			label.textContent = '';
		}
		box.querySelector('[data-remove]').hidden = !url;
	}

	form.querySelectorAll('.lpa-image input[type=file]').forEach(function (input) {
		input.addEventListener('change', function () {
			if (input.files && input.files[0]) {
				field('remove_' + input.name).value = '0';
			}
			refreshImageField(input.name);
			update();
		});
	});
	form.querySelectorAll('[data-remove]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var name = btn.getAttribute('data-remove');
			var input = document.getElementById(name);
			input.value = '';
			field('remove_' + name).value = '1';
			refreshImageField(name);
			update();
		});
	});

	/* ---------- Preview ---------- */

	function previewDoc() {
		try {
			return frame.contentDocument && frame.contentDocument.getElementById('lpp-box') ? frame.contentDocument : null;
		} catch (e) {
			return null;
		}
	}

	function toggle(el, cls, on) {
		if (el) {
			el.classList.toggle(cls, !!on);
		}
	}

	function applyPreview() {
		var doc = previewDoc();
		if (!doc) {
			return;
		}
		var root = doc.documentElement;
		var body = doc.body;
		var $ = function (id) {
			return doc.getElementById(id);
		};

		// CSS variables (colors, sizes, opacities)
		form.querySelectorAll('[data-var]').forEach(function (el) {
			var v = el.value;
			if (el.type === 'range') {
				v = el.getAttribute('data-scale') ? String(parseInt(v, 10) * parseFloat(el.getAttribute('data-scale'))) : v + (el.getAttribute('data-unit') || '');
			} else if (!/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(v)) {
				v = 'unset';
			}
			root.style.setProperty(el.getAttribute('data-var'), v);
		});
		// Color of a state (hover, focus) being edited: shown in place of the normal color, so it can be seen
		if (stateField && /^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(stateField.value)) {
			root.style.setProperty(STATE_OF[stateField.getAttribute('data-var')], stateField.value);
		}

		// Structure
		var template = val('LOGINPLUS_TEMPLATE') || 'template_one';
		var align = val('LOGINPLUS_BOX_ALIGN') || 'right';
		var side = isOn('LOGINPLUS_SHOW_SECONDARYBOX');
		body.classList.remove('template_one', 'template_two', 'loginbox-align-left', 'loginbox-align-center', 'loginbox-align-right');
		body.classList.add(template, 'loginbox-align-' + align);
		toggle(body, 'show-secondary', side);
		toggle(body, 'lp-inputbox', isOn('LOGINPLUS_BOX_INPUTSTYLE'));
		toggle(body, 'lp-edge', template === 'template_two' && (parseInt(val('LOGINPLUS_BOX_MARGIN'), 10) || 0) === 0);
		toggle(body, 'lpp-nolabels', !isOn('LOGINPLUS_SHOW_FORMLABELS'));
		var globalWrap = $('lpp-global');
		globalWrap.classList.remove('box-left', 'box-center', 'box-right');
		globalWrap.classList.add('box-' + align);
		toggle($('lpp-wrapper'), 'w2', isOn('LOGINPLUS_BOX_WIDTH'));
		toggle($('lpp-side'), 'lpp-hidden', !side);
		toggle($('lpp-box'), 'with-shadow', isOn('LOGINPLUS_SECONDARYBOX_SHADOW'));
		toggle(doc.getElementById('login_line1'), 'loginplus-viewlabel', isOn('LOGINPLUS_SHOW_FORMLABELS'));

		// Background image and shape
		var bg = imageUrl('bgimage');
		$('lpp-bg').style.backgroundImage = bg ? 'url("' + bg + '")' : '';
		toggle($('lpp-bg'), 'lpp-hidden', !bg);
		var shapeKey = val('LOGINPLUS_SHAPE_PATH') || 'no';
		var shape = (config.shapes || {})[shapeKey] || {type: 'none'};
		var shapeEl = $('lpp-shape');
		shapeEl.className = 'loginplus-shape' + (shape.type === 'none' ? ' lpp-hidden' : ' shape-' + shape.type + ' ' + shapeKey + (isOn('LOGINPLUS_SHAPE_ALT') ? ' alternate' : ''));
		if (shapeEl.getAttribute('data-shape') !== shapeKey) {
			shapeEl.innerHTML = shape.svg || '';
			shapeEl.setAttribute('data-shape', shapeKey);
		}

		// Secondary box
		var sideImg = imageUrl('sideimage');
		$('lpp-sideimg').style.backgroundImage = sideImg ? 'url("' + sideImg + '")' : '';
		toggle($('lpp-sideimg'), 'lpp-hidden', !sideImg);
		form.querySelectorAll('[data-text]').forEach(function (el) {
			var target = doc.querySelector(el.getAttribute('data-text'));
			if (!target) {
				return;
			}
			if (el.hasAttribute('data-html')) {
				// Formatted text, already clean (js/lpa-rte.js): not replaced while it is edited in the preview
				if (doc.activeElement !== target && target.innerHTML !== el.value) {
					target.innerHTML = el.value;
				}
			} else if (target.textContent !== el.value) {
				target.textContent = el.value;
			}
		});

		// Logo
		var logo = val('logomode') === 'alt' ? (imageUrl('logoimage') || config.logoCompany) : config.logoCompany;
		var img = doc.getElementById('img_logo');
		if (img && img.getAttribute('src') !== logo) {
			img.setAttribute('src', logo || '');
		}
		toggle($('lpp-logo'), 'lpp-hidden', !logo);

		// Advanced options
		var hideForm = isOn('LOGINPLUS_HIDE_ALLFORM') && view.screen !== 'totp';
		toggle($('lpp-formpart'), 'lpp-hidden', hideForm);
		toggle($('lpp-links'), 'lpp-hidden', hideForm && view.screen !== 'forgot');
		toggle($('lpp-externals'), 'lpp-hidden', !(document.getElementById('lpa-showexternal').checked || hideForm));
		toggle($('lpp-version'), 'lpp-hidden', !isOn('LOGINPLUS_SHOW_DOLILINK'));
	}

	// Click on a part of the preview: open the matching section
	function bindPreview() {
		var doc = previewDoc();
		if (!doc || doc.body.getAttribute('data-lpp-bound')) {
			return;
		}
		doc.body.setAttribute('data-lpp-bound', '1');
		var hovered = null;
		function target(el) {
			return el && el.closest ? el.closest('[data-lpp-sec]') : null;
		}
		doc.addEventListener('mouseover', function (e) {
			var t = target(e.target);
			if (hovered && hovered !== t) {
				hovered.classList.remove('lpp-hover');
			}
			hovered = t;
			if (t && t !== doc.body) {
				t.classList.add('lpp-hover');
			}
			var sec = t ? t.getAttribute('data-lpp-sec') : '';
			hoverTip.textContent = sec && L.sec && L.sec[sec] ? (L.editPart || '%s').replace('%s', L.sec[sec]) : L.clickToEdit;
		});
		doc.addEventListener('mouseleave', function () {
			if (hovered) {
				hovered.classList.remove('lpp-hover');
			}
			hoverTip.textContent = L.clickToEdit;
		});
		doc.addEventListener('click', function (e) {
			var link = e.target.closest ? e.target.closest('a') : null;
			if (link) {
				e.preventDefault();
			}
			var t = target(e.target);
			if (t) {
				openSection(t.getAttribute('data-lpp-sec'), true);
			}
		});
		doc.addEventListener('submit', function (e) {
			e.preventDefault();
		});
	}

	frame.addEventListener('load', function () {
		bindPreview();
		applyPreview();
	});

	function loadScreen(screen) {
		view.screen = screen;
		if (store) {
			store.setItem('lpa-screen', screen);
		}
		pressed('lpa-screen', screen);
		frame.src = config.preview + '?screen=' + encodeURIComponent(screen);
	}

	function pressed(groupId, value) {
		document.querySelectorAll('#' + groupId + ' button').forEach(function (b) {
			b.setAttribute('aria-pressed', b.getAttribute('data-v') === value ? 'true' : 'false');
		});
	}

	/* ---------- Device and scale ---------- */

	function fitHeight() {
		if (window.matchMedia('(max-width: 1100px)').matches) {
			main.style.height = '';
			return;
		}
		var top = main.getBoundingClientRect().top + window.pageYOffset;
		main.style.height = Math.max(560, window.innerHeight - top) + 'px';
	}

	function layoutDevice() {
		var d = DEVICES[view.device];
		if (d.viewport) {
			// Computer: size of this browser window, the one the login page will have here (same breakpoints, same proportions)
			d.w = Math.max(1024, window.innerWidth);
			d.h = Math.max(640, window.innerHeight);
		}
		device.className = 'lpa-device ' + view.device;
		frame.width = d.w;
		frame.height = d.h;
		var fw = d.w + d.pad * 2;
		var fh = d.h + d.chrome + d.pad * 2;
		var s = Math.min((stage.clientWidth - 40) / fw, (stage.clientHeight - 40) / fh, 1);
		device.style.transform = 'translate(-50%, -50%) scale(' + Math.max(s, 0.1) + ')';
		document.getElementById('lpa-size').textContent = d.w + ' × ' + d.h;
	}

	function setDevice(name) {
		view.device = name;
		if (store) {
			store.setItem('lpa-device', name);
		}
		pressed('lpa-devices', name);
		layoutDevice();
	}

	/* ---------- Inspector ---------- */

	function openSection(key, flash) {
		var sec = insp.querySelector('.lpa-sec[data-sec="' + key + '"]');
		if (!sec) {
			return;
		}
		insp.querySelectorAll('.lpa-sec').forEach(function (s) {
			var open = s === sec;
			s.classList.toggle('open', open);
			s.querySelector(':scope > button').setAttribute('aria-expanded', open ? 'true' : 'false');
		});
		document.getElementById('lpa-opensec').value = key;
		if (flash) {
			sec.classList.remove('flash');
			void sec.offsetWidth;
			sec.classList.add('flash');
			sec.scrollIntoView({block: 'nearest', behavior: 'smooth'});
		}
	}

	insp.querySelectorAll('.lpa-sec > button').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var sec = btn.parentNode;
			if (sec.classList.contains('open')) {
				sec.classList.remove('open');
				btn.setAttribute('aria-expanded', 'false');
			} else {
				openSection(sec.getAttribute('data-sec'), false);
			}
		});
	});

	function summaries() {
		var sum = function (key, text) {
			var el = insp.querySelector('[data-sum="' + key + '"]');
			if (el) {
				el.textContent = text;
			}
		};
		var tpl = val('LOGINPLUS_TEMPLATE') || 'template_one';
		sum('mise', (L.templates[tpl] || '') + ', ' + (L.align[val('LOGINPLUS_BOX_ALIGN')] || '').toLowerCase());
		var shapeKey = val('LOGINPLUS_SHAPE_PATH') || 'no';
		var shapeInput = form.querySelector('.lpa-shp input[value="' + shapeKey + '"]');
		var shapeLabel = shapeKey === 'no' ? L.noShape : (shapeInput ? shapeInput.parentNode.getAttribute('title') : '');
		sum('fond', shapeLabel || '');
		sum('formulaire', isOn('LOGINPLUS_SHOW_FORMLABELS') ? L.labelsFull : L.labelsIcons);
		sum('encart', isOn('LOGINPLUS_SHOW_SECONDARYBOX') ? L.shown : L.hidden);
		sum('logo', val('logomode') === 'alt' ? L.logoAlt : L.logoCompany);
	}

	// Fields shown only when they are useful
	function dependencies() {
		var tpl = val('LOGINPLUS_TEMPLATE');
		// Thumbnails of the layout follow the structure and the position
		var layout = document.getElementById('lpa-layout');
		if (layout) {
			layout.setAttribute('data-template', tpl || 'template_one');
			layout.setAttribute('data-align', val('LOGINPLUS_BOX_ALIGN') || 'right');
		}
		// Distance from the edge: 20 to 160px for the floating box, 0 to 160px for the fixed panel (the value follows if it was lower)
		var margin = field('LOGINPLUS_BOX_MARGIN');
		if (margin) {
			margin.min = tpl === 'template_two' ? 0 : 20;
		}
		form.querySelectorAll('[data-only-template]').forEach(function (el) {
			el.hidden = el.getAttribute('data-only-template') !== tpl;
		});
		// Margin: always for the fixed panel, for the floating box only when it is placed on a side
		form.querySelectorAll('[data-only-margin]').forEach(function (el) {
			el.hidden = tpl !== 'template_two' && (val('LOGINPLUS_BOX_ALIGN') || 'right') === 'center';
		});
		form.querySelectorAll('[data-only-image]').forEach(function (el) {
			el.hidden = !imageUrl(el.getAttribute('data-only-image'));
		});
		// Thumbnails of the shapes: chosen orientation, names of the two orientations of the shape
		var shapes = form.querySelector('.lpa-shapes');
		if (shapes) {
			shapes.setAttribute('data-alt', isOn('LOGINPLUS_SHAPE_ALT') ? '1' : '0');
			var curShape = form.querySelector('input[name="LOGINPLUS_SHAPE_PATH"]:checked');
			if (curShape) {
				form.querySelectorAll('[data-shape-or]').forEach(function (el) {
					el.textContent = curShape.getAttribute('data-o' + el.getAttribute('data-shape-or')) || '';
				});
			}
		}
		form.querySelectorAll('[data-only-shape]').forEach(function (el) {
			el.hidden = (val('LOGINPLUS_SHAPE_PATH') || 'no') === 'no';
		});
		form.querySelectorAll('[data-only-side]').forEach(function (el) {
			el.hidden = !isOn('LOGINPLUS_SHOW_SECONDARYBOX');
		});
		form.querySelectorAll('[data-only-logo]').forEach(function (el) {
			el.hidden = el.getAttribute('data-only-logo') !== val('logomode');
		});
		form.querySelectorAll('.lpa-range').forEach(function (r) {
			var input = r.querySelector('input');
			r.querySelector('output').textContent = input.value + (input.getAttribute('data-unit') || '');
			var min = parseFloat(input.min || 0), max = parseFloat(input.max || 100);
			input.style.setProperty('--lpa-p', max > min ? (parseFloat(input.value) - min) / (max - min) : 0);
		});
		document.getElementById('lpa-veil').classList.toggle('on', !document.getElementById('lpa-active').checked);
	}

	/* ---------- Changes not saved yet ---------- */

	function snapshot() {
		var data = {};
		Array.prototype.forEach.call(form.elements, function (el) {
			if (!el.name || el.name === 'token' || el.name === 'action' || el.name === 'sec') {
				return;
			}
			if ((el.type === 'radio' || el.type === 'checkbox') && !el.checked) {
				return;
			}
			if (el.type === 'file') {
				data[el.name] = el.files && el.files[0] ? el.files[0].name + el.files[0].size : '';
				return;
			}
			if (el.type === 'hidden' && (el.name in data)) {
				return;
			}
			data[el.name] = String(el.value).toLowerCase();
		});
		return data;
	}

	var initial = snapshot();
	var nbDirty = 0;

	function countDirty() {
		var now = snapshot();
		var n = 0;
		Object.keys(now).forEach(function (k) {
			if (k.indexOf('remove_') === 0) {
				return;
			}
			var changed = now[k] !== initial[k];
			// An image removed counts as a change of the image
			if (!changed && now['remove_' + k] === '1') {
				changed = true;
			}
			if (changed) {
				n++;
			}
		});
		return n;
	}

	function update() {
		dependencies();
		summaries();
		applyPreview();
		nbDirty = countDirty();
		stateEl.textContent = nbDirty === 0 ? L.saved : (nbDirty === 1 ? L.dirtyOne : (L.dirtyMany || '%s').replace('%s', nbDirty));
		stateEl.classList.toggle('dirty', nbDirty > 0);
		saveBtn.disabled = nbDirty === 0;
		undoBtn.disabled = nbDirty === 0;
	}

	form.addEventListener('input', update);
	form.addEventListener('change', update);
	document.getElementById('lpa-showexternal').addEventListener('change', applyPreview);

	// Color picker opened (event of Coloris): show what is edited in the preview
	form.addEventListener('open', function (e) {
		var el = e.target;
		if (!el.classList || !el.classList.contains('lpa-color')) {
			return;
		}
		stateField = STATE_OF[el.getAttribute('data-var')] ? el : null;
		if (/^LOGINPLUS_BOX_EXTERNAL/.test(el.name || '')) {
			// External buttons are not displayed by default: display one to see its colors
			document.getElementById('lpa-showexternal').checked = true;
		}
		applyPreview();
	});
	form.addEventListener('close', function (e) {
		if (stateField && e.target === stateField) {
			stateField = null;
			applyPreview();
		}
	});

	/* ---------- Colors of the form: 3 base colors, the detail follows them unless it is changed by hand ---------- */

	var HEX6 = /^#[0-9a-f]{6}$/i;

	function rgbOf(hex) {
		var m = /^#([0-9a-f]{6})/i.exec(hex || '');
		if (!m) {
			return null;
		}
		var n = parseInt(m[1], 16);
		return [n >> 16, (n >> 8) & 255, n & 255];
	}

	// Relative luminance (WCAG)
	function luminance(hex) {
		var c = rgbOf(hex) || [255, 255, 255];
		var l = c.map(function (v) {
			v = v / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
		});
		return 0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2];
	}

	// Of a light and a dark color, the one with the best contrast on a background
	function readableOn(bg, light, dark) {
		var lb = luminance(bg);
		var withLight = (luminance(light) + 0.05) / (lb + 0.05);
		var withDark = (lb + 0.05) / (luminance(dark) + 0.05);
		return withLight >= withDark ? light : dark;
	}

	function autoText(bg) {
		return readableOn(bg, '#d5d9e0', '#5f6573');
	}

	function onColor(c) {
		return readableOn(c, '#ffffff', '#1f2330');
	}

	// Rule of each color of the detail, from the base colors {bg, main, text}
	var DERIVED = {
		LOGINPLUS_BOX_ICONCOLOR: function (b) {
			return b.main;
		},
		LOGINPLUS_BOX_INPUTCOLORFOCUS: function (b) {
			return b.main;
		},
		LOGINPLUS_BOX_INPUTBORDERCOLORFOCUS: function (b) {
			return b.main;
		},
		LOGINPLUS_BOX_SUBMITBACKGROUND: function (b) {
			return b.main;
		},
		LOGINPLUS_BOX_SUBMITBACKGROUNDHOVER: function (b) {
			return shade(b.main, -18);
		},
		LOGINPLUS_BOX_SUBMITCOLOR: function (b) {
			return onColor(b.main);
		},
		LOGINPLUS_BOX_EXTERNALBACKGROUND: function (b) {
			return b.main;
		},
		LOGINPLUS_BOX_EXTERNALBACKGROUNDHOVER: function (b) {
			return shade(b.main, -18);
		},
		LOGINPLUS_BOX_EXTERNALCOLOR: function (b) {
			return onColor(b.main);
		},
		LOGINPLUS_BOX_LABELCOLOR: function (b) {
			return b.text;
		},
		LOGINPLUS_BOX_INPUTCOLOR: function (b) {
			return b.text;
		},
		LOGINPLUS_BOX_LINKSCOLOR: function (b) {
			return b.text;
		},
		LOGINPLUS_BOX_INPUTBORDERCOLOR: function (b) {
			return b.text + '59';
		}
	};

	// Same color, an opaque color with or without its alpha "ff"
	function sameColor(a, b) {
		a = String(a || '').toLowerCase().replace(/^(#[0-9a-f]{6})ff$/, '$1');
		b = String(b || '').toLowerCase().replace(/^(#[0-9a-f]{6})ff$/, '$1');
		return a === b;
	}

	var baseBg = document.getElementById('LOGINPLUS_BOX_BACKGROUND');
	var baseMain = document.getElementById('lpa-maincolor');
	var baseText = document.getElementById('lpa-textcolor');
	var textAutoBtn = document.getElementById('lpa-textauto');
	var recalcBtn = document.getElementById('lpa-recalc');
	var recalcAsk = document.getElementById('lpa-recalc-ask');
	var chipName = document.getElementById('lpa-chip-name');
	var chips = Array.prototype.slice.call(document.querySelectorAll('#lpa-detail .lpa-drow input.lpa-color'));

	// Current base colors, an invalid one (while it is typed) keeps its last valid value
	var lastBases = {bg: baseBg.value, main: baseMain.value, text: baseText.value};
	function bases() {
		return {
			bg: rgbOf(baseBg.value) ? baseBg.value : lastBases.bg,
			main: HEX6.test(baseMain.value) ? baseMain.value : lastBases.main,
			text: HEX6.test(baseText.value) ? baseText.value : lastBases.text
		};
	}

	function isAuto(name, b) {
		var el = document.getElementById(name);
		return !el || sameColor(el.value, DERIVED[name](b));
	}

	// A base color changed: the colors that followed the old base colors follow the new ones
	function followBases() {
		var now = bases();
		if (!sameColor(now.bg, lastBases.bg) && sameColor(baseText.value, autoText(lastBases.bg))) {
			setColor('lpa-textcolor', autoText(now.bg));
			now.text = baseText.value;
		}
		if (HEX6.test(lastBases.main) && HEX6.test(lastBases.text)) {
			Object.keys(DERIVED).forEach(function (name) {
				if (isAuto(name, lastBases)) {
					setColor(name, DERIVED[name](now));
				}
			});
		}
		lastBases = now;
	}
	[baseBg, baseMain, baseText].forEach(function (el) {
		// On the field itself: runs before the update of the preview (listener of the form)
		el.addEventListener('input', followBases);
	});

	function customChips() {
		var b = bases();
		return chips.filter(function (el) {
			return !isAuto(el.name, b);
		});
	}

	function chipCaption() {
		var n = customChips().length;
		return n === 0 ? L.chipNone : (n === 1 ? L.chipOne : String(L.chipMany).replace('%s', n));
	}

	function refreshColors() {
		var custom = customChips();
		chips.forEach(function (el) {
			var row = el.closest('.lpa-drow');
			row.classList.toggle('is-custom', custom.indexOf(el) >= 0);
			row.title = custom.indexOf(el) >= 0 ? L.chipCustom : '';
		});
		var auto = sameColor(bases().text, autoText(bases().bg));
		textAutoBtn.setAttribute('aria-pressed', auto ? 'true' : 'false');
		if (custom.length === 0) {
			recalcAsk.hidden = true;
		}
		recalcBtn.hidden = custom.length === 0 || !recalcAsk.hidden;
		chipName.textContent = chipCaption();
		chipName.classList.toggle('has-custom', custom.length > 0);
		var count = document.getElementById('lpa-detail-count');
		count.textContent = custom.length === 0 ? '' : (custom.length === 1 ? L.chipCountOne : String(L.chipCountMany).replace('%s', custom.length));
		count.classList.toggle('has-custom', custom.length > 0);
		document.getElementById('lpa-detail-auto').hidden = custom.length > 0;
	}

	function resetRecalc() {
		recalcAsk.hidden = true;
		recalcBtn.hidden = customChips().length === 0;
	}

	// Text color back to automatic (light or dark depending on the background of the box)
	textAutoBtn.addEventListener('click', function () {
		var b = bases();
		if (sameColor(b.text, autoText(b.bg))) {
			return;
		}
		setColor('lpa-textcolor', autoText(b.bg));
		baseText.dispatchEvent(new Event('input', {bubbles: true}));
	});

	// Recalculate the detail from the base colors, after a confirmation (the custom colors are overwritten)
	recalcBtn.addEventListener('click', function () {
		if (customChips().length === 0) {
			return;
		}
		recalcBtn.hidden = true;
		recalcAsk.hidden = false;
		document.getElementById('lpa-recalc-no').focus();
	});
	document.getElementById('lpa-recalc-no').addEventListener('click', function () {
		resetRecalc();
		if (!recalcBtn.hidden) {
			recalcBtn.focus();
		}
	});
	document.getElementById('lpa-recalc-yes').addEventListener('click', function () {
		var b = bases();
		chips.forEach(function (el) {
			setColor(el.name, DERIVED[el.name](b));
		});
		resetRecalc();
		form.dispatchEvent(new Event('input'));
	});
	recalcAsk.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			e.stopPropagation();
			document.getElementById('lpa-recalc-no').click();
		}
	});

	form.addEventListener('input', refreshColors);
	form.addEventListener('change', refreshColors);
	form.addEventListener('reset', function () {
		// The event comes before the reset of the values
		setTimeout(function () {
			lastBases = {bg: baseBg.value, main: baseMain.value, text: baseText.value};
			resetRecalc();
			refreshColors();
		}, 0);
	});
	refreshColors();

	undoBtn.addEventListener('click', function () {
		form.reset();
		form.querySelectorAll('input[name^="remove_"]').forEach(function (el) {
			el.value = '0';
		});
		form.querySelectorAll('.lpa-color').forEach(function (el) {
			if (el.parentNode && el.parentNode.classList.contains('clr-field')) {
				el.parentNode.style.color = el.value;
			}
		});
		['bgimage', 'sideimage', 'logoimage'].forEach(refreshImageField);
		update();
	});

	var submitting = false;
	form.addEventListener('submit', function () {
		submitting = true;
	});
	window.addEventListener('beforeunload', function (e) {
		if (nbDirty > 0 && !submitting) {
			e.preventDefault();
			e.returnValue = L.leave;
			return L.leave;
		}
	});
	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
			e.preventDefault();
			if (nbDirty > 0) {
				submitting = true;
				form.requestSubmit ? form.requestSubmit(saveBtn) : form.submit();
			}
		}
	});

	/* ---------- API for the direct editing in the preview (js/studio-direct.js) ---------- */

	window.lpaStudio = {
		form: form,
		frame: frame,
		config: config,
		labels: L,
		view: view,
		hoverTip: hoverTip,
		val: val,
		field: field,
		update: update,
		previewDoc: previewDoc,
		openSection: openSection,
		// Scale of the preview on the screen (the device is reduced to fit the stage)
		scale: function () {
			return frame.offsetWidth ? frame.getBoundingClientRect().width / frame.offsetWidth : 1;
		}
	};

	/* ---------- Start ---------- */

	document.querySelectorAll('#lpa-screen button').forEach(function (b) {
		b.addEventListener('click', function () {
			loadScreen(b.getAttribute('data-v'));
		});
	});
	document.querySelectorAll('#lpa-devices button').forEach(function (b) {
		b.addEventListener('click', function () {
			setDevice(b.getAttribute('data-v'));
		});
	});

	if (window.Coloris) {
		Coloris({el: '.lpa-color', format: 'hex', alpha: false, theme: 'polaroid', wrap: true, swatchesOnly: false});
		Coloris.setInstance('.lpa-color.alpha', {alpha: true});
	}

	// Eyedropper: pick a color anywhere on the screen (preview, image), where the browser has the EyeDropper API
	if (window.EyeDropper) {
		var DROPPER = '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 22 1-1h3l9-9"/><path d="M3 21v-3l9-9"/><path d="m15 6 3.4-3.4a2.1 2.1 0 1 1 3 3L18 9l.4.4a2.1 2.1 0 1 1-3 3l-3.8-3.8a2.1 2.1 0 1 1 3-3l.4.4Z"/></svg>';
		var picking = false;
		var pick = function (input) {
			if (picking) {
				return;
			}
			picking = true;
			if (window.Coloris && Coloris.close) {
				Coloris.close();
			}
			new window.EyeDropper().open().then(function (result) {
				var hex = String(result.sRGBHex || '').toLowerCase();
				if (!/^#[0-9a-f]{6}$/.test(hex)) {
					return;
				}
				// A color with transparency keeps its transparency
				var alpha = /^#[0-9a-f]{6}([0-9a-f]{2})$/i.exec(input.value);
				if (alpha && input.classList.contains('alpha')) {
					hex += alpha[1].toLowerCase();
				}
				input.value = hex;
				if (input.parentNode.classList.contains('clr-field')) {
					input.parentNode.style.color = hex;
				}
				input.dispatchEvent(new Event('input', {bubbles: true}));
				input.dispatchEvent(new Event('change', {bubbles: true}));
			}).catch(function () {
				// Picking cancelled (Escape)
			}).then(function () {
				picking = false;
			});
		};
		form.querySelectorAll('input.lpa-color').forEach(function (input) {
			var wrap = input.parentNode;
			if (!wrap.classList.contains('clr-field')) {
				return;
			}
			var btn = document.createElement('span');
			btn.className = 'lpa-eyedrop';
			btn.setAttribute('role', 'button');
			btn.tabIndex = 0;
			btn.title = L.eyedropper || '';
			btn.setAttribute('aria-label', L.eyedropper || '');
			btn.innerHTML = DROPPER;
			wrap.classList.add('lpa-has-eyedrop');
			wrap.appendChild(btn);
			btn.addEventListener('mousedown', function (e) {
				e.preventDefault();
			});
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				pick(input);
			});
			btn.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					pick(input);
				}
			});
		});
	}

	window.addEventListener('resize', function () {
		fitHeight();
		layoutDevice();
	});

	fitHeight();
	setDevice(view.device);
	if (view.screen !== 'login') {
		loadScreen(view.screen);
	} else {
		pressed('lpa-screen', 'login');
	}
	update();
	if (previewDoc()) {
		bindPreview();
		applyPreview();
	}
});
