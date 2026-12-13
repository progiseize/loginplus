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
 * Custom single select for the LoginPlus admin pages (select-only combobox, WAI-ARIA pattern).
 * The native <select class="lpa-input"> stays in the form (submitted, reset, read by the studio):
 * it is hidden and kept in sync, and a "change" event is fired on it when the user picks a value.
 */
document.addEventListener('DOMContentLoaded', function () {
	'use strict';

	var uid = 0;
	var openInstance = null;

	function icon(name) {
		return '<svg class="lpa-i" aria-hidden="true"><use href="#lpa-i-' + name + '"></use></svg>';
	}

	function enhance(select) {
		var id = 'lpa-sel-' + (++uid);
		var field = select.closest('.lpa-field');
		var labelEl = field ? field.querySelector(':scope > span') : null;
		if (labelEl && !labelEl.id) {
			labelEl.id = id + '-lbl';
		}

		var wrap = document.createElement('div');
		wrap.className = 'lpa-select';
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'lpa-select-btn';
		btn.id = id + '-btn';
		btn.setAttribute('role', 'combobox');
		btn.setAttribute('aria-haspopup', 'listbox');
		btn.setAttribute('aria-expanded', 'false');
		btn.setAttribute('aria-controls', id + '-list');
		if (labelEl) {
			btn.setAttribute('aria-labelledby', labelEl.id + ' ' + btn.id);
		}
		btn.innerHTML = '<span class="lpa-select-val"></span>' + icon('chev');

		var list = document.createElement('ul');
		list.className = 'lpa-select-list';
		list.id = id + '-list';
		list.setAttribute('role', 'listbox');
		list.tabIndex = -1;
		list.hidden = true;
		if (labelEl) {
			list.setAttribute('aria-labelledby', labelEl.id);
		}

		Array.prototype.forEach.call(select.options, function (opt, i) {
			var li = document.createElement('li');
			li.id = id + '-opt-' + i;
			li.setAttribute('role', 'option');
			li.dataset.index = i;
			li.innerHTML = '<span></span>' + icon('check');
			li.firstChild.textContent = opt.textContent;
			if (opt.disabled) {
				li.setAttribute('aria-disabled', 'true');
			}
			list.appendChild(li);
		});

		select.parentNode.insertBefore(wrap, select);
		wrap.appendChild(btn);
		wrap.appendChild(list);
		wrap.appendChild(select);
		select.hidden = true;
		select.tabIndex = -1;

		var items = Array.prototype.slice.call(list.children);
		var active = -1;
		var typed = '';
		var typedTimer = null;

		function refresh() {
			var i = select.selectedIndex;
			btn.querySelector('.lpa-select-val').textContent = i >= 0 ? select.options[i].textContent : '';
			items.forEach(function (li, n) {
				li.setAttribute('aria-selected', n === i ? 'true' : 'false');
			});
		}

		function setActive(n) {
			if (n < 0 || n >= items.length) {
				return;
			}
			if (active >= 0) {
				items[active].classList.remove('active');
			}
			active = n;
			items[n].classList.add('active');
			btn.setAttribute('aria-activedescendant', items[n].id);
			var top = items[n].offsetTop, bottom = top + items[n].offsetHeight;
			if (top < list.scrollTop) {
				list.scrollTop = top;
			} else if (bottom > list.scrollTop + list.clientHeight) {
				list.scrollTop = bottom - list.clientHeight;
			}
		}

		function step(from, dir) {
			var n = from;
			do {
				n += dir;
			} while (n >= 0 && n < items.length && items[n].getAttribute('aria-disabled') === 'true');
			return (n >= 0 && n < items.length) ? n : from;
		}

		function place() {
			// Fixed position, so the list is not clipped by the scrolling inspector
			var r = btn.getBoundingClientRect();
			var spaceBelow = window.innerHeight - r.bottom - 8;
			list.style.minWidth = r.width + 'px';
			list.style.left = Math.min(r.left, window.innerWidth - list.offsetWidth - 8) + 'px';
			if (spaceBelow < Math.min(list.scrollHeight, 240) && r.top > spaceBelow) {
				list.style.top = '';
				list.style.bottom = (window.innerHeight - r.top + 4) + 'px';
				list.style.maxHeight = Math.min(280, r.top - 12) + 'px';
			} else {
				list.style.bottom = '';
				list.style.top = (r.bottom + 4) + 'px';
				list.style.maxHeight = Math.min(280, spaceBelow) + 'px';
			}
		}

		function open() {
			if (openInstance && openInstance !== instance) {
				openInstance.close();
			}
			list.hidden = false;
			wrap.classList.add('open');
			btn.setAttribute('aria-expanded', 'true');
			place();
			setActive(select.selectedIndex >= 0 ? select.selectedIndex : step(-1, 1));
			openInstance = instance;
		}

		function close() {
			list.hidden = true;
			wrap.classList.remove('open');
			btn.setAttribute('aria-expanded', 'false');
			btn.removeAttribute('aria-activedescendant');
			if (active >= 0) {
				items[active].classList.remove('active');
			}
			active = -1;
			if (openInstance === instance) {
				openInstance = null;
			}
		}

		function choose(n) {
			if (n < 0 || items[n].getAttribute('aria-disabled') === 'true') {
				return;
			}
			if (select.selectedIndex !== n) {
				select.selectedIndex = n;
				select.dispatchEvent(new Event('input', {bubbles: true}));
				select.dispatchEvent(new Event('change', {bubbles: true}));
			}
			refresh();
		}

		function typeahead(ch) {
			clearTimeout(typedTimer);
			typed += ch.toLowerCase();
			typedTimer = setTimeout(function () { typed = ''; }, 600);
			var start = list.hidden ? select.selectedIndex : active;
			for (var k = 1; k <= items.length; k++) {
				var n = (start + k) % items.length;
				if (items[n].textContent.trim().toLowerCase().indexOf(typed) === 0 && items[n].getAttribute('aria-disabled') !== 'true') {
					if (list.hidden) {
						choose(n);
					} else {
						setActive(n);
					}
					return;
				}
			}
		}

		btn.addEventListener('click', function () {
			if (list.hidden) {
				open();
			} else {
				close();
			}
		});

		btn.addEventListener('keydown', function (e) {
			var isOpen = !list.hidden;
			switch (e.key) {
				case 'ArrowDown':
				case 'ArrowUp':
					e.preventDefault();
					if (!isOpen) {
						open();
					} else if (e.altKey && e.key === 'ArrowUp') {
						choose(active);
						close();
					} else {
						setActive(step(active, e.key === 'ArrowDown' ? 1 : -1));
					}
					break;
				case 'Home':
				case 'End':
					if (isOpen) {
						e.preventDefault();
						setActive(e.key === 'Home' ? step(-1, 1) : step(items.length, -1));
					}
					break;
				case 'PageDown':
				case 'PageUp':
					if (isOpen) {
						e.preventDefault();
						var n = active;
						for (var k = 0; k < 10; k++) {
							n = step(n, e.key === 'PageDown' ? 1 : -1);
						}
						setActive(n);
					}
					break;
				case 'Enter':
				case ' ':
					if (isOpen) {
						e.preventDefault();
						choose(active);
						close();
					} else if (e.key === ' ' || e.key === 'Enter') {
						e.preventDefault();
						open();
					}
					break;
				case 'Escape':
					if (isOpen) {
						e.preventDefault();
						e.stopPropagation();
						close();
					}
					break;
				case 'Tab':
					if (isOpen) {
						choose(active);
						close();
					}
					break;
				default:
					if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
						e.preventDefault();
						typeahead(e.key);
					}
			}
		});

		btn.addEventListener('blur', function () {
			// Click inside the list keeps the focus on the button (mousedown is prevented)
			setTimeout(function () {
				if (document.activeElement !== btn) {
					close();
				}
			}, 0);
		});

		list.addEventListener('mousedown', function (e) {
			e.preventDefault();
		});
		list.addEventListener('mousemove', function (e) {
			var li = e.target.closest('li[role="option"]');
			if (li && +li.dataset.index !== active && li.getAttribute('aria-disabled') !== 'true') {
				setActive(+li.dataset.index);
			}
		});
		list.addEventListener('click', function (e) {
			var li = e.target.closest('li[role="option"]');
			if (li) {
				choose(+li.dataset.index);
				close();
				btn.focus();
			}
		});

		// Value changed elsewhere (another script, form reset)
		select.addEventListener('change', refresh);
		if (select.form) {
			select.form.addEventListener('reset', function () {
				setTimeout(refresh, 0);
			});
		}

		var instance = {close: close, place: place, refresh: refresh, wrap: wrap};
		refresh();
		return instance;
	}

	var instances = Array.prototype.map.call(document.querySelectorAll('.lpa select.lpa-input:not([multiple])'), enhance);
	if (!instances.length) {
		return;
	}

	document.addEventListener('mousedown', function (e) {
		if (openInstance && !openInstance.wrap.contains(e.target)) {
			openInstance.close();
		}
	});
	window.addEventListener('scroll', function () {
		if (openInstance) {
			openInstance.place();
		}
	}, true);
	window.addEventListener('resize', function () {
		if (openInstance) {
			openInstance.close();
		}
	});
});
