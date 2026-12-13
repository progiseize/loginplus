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
 * Simple formatted text editor of the LoginPlus admin pages (text of the side box):
 * bold, italic, underline, strike, link, lists, remove the formatting.
 * The HTML is kept in a hidden textarea (the field of the form), cleaned like LoginPlus::cleanRichText() in PHP.
 */
window.lpaRte = (function () {
	'use strict';

	var TAGS = {B: 'b', STRONG: 'b', I: 'i', EM: 'i', U: 'u', S: 's', STRIKE: 's', DEL: 's', P: 'p', DIV: 'p', UL: 'ul', OL: 'ol', LI: 'li', BR: 'br', A: 'a'};
	var DROPPED = {SCRIPT: 1, STYLE: 1, IFRAME: 1, OBJECT: 1, EMBED: 1, TEMPLATE: 1, HEAD: 1, TITLE: 1, SVG: 1, MATH: 1, NOSCRIPT: 1, TEXTAREA: 1, SELECT: 1};
	var HREF = /^(https?:\/\/|mailto:)[^\s"<>]+$/i;

	// Same escaping as htmlspecialchars(ENT_QUOTES) in PHP
	function esc(s) {
		return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
	}

	// Same trim as PHP (not the unicode spaces, a non-breaking space is kept)
	function phpTrim(s) {
		return s.replace(/^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g, '');
	}

	function walk(node) {
		var out = '';
		Array.prototype.forEach.call(node.childNodes, function (child) {
			if (child.nodeType === 3 || child.nodeType === 4) {
				out += esc(child.nodeValue);
				return;
			}
			if (child.nodeType !== 1) {
				return;
			}
			var name = child.nodeName.toUpperCase();
			if (DROPPED[name]) {
				return;
			}
			var tag = TAGS[name];
			if (!tag) {
				out += walk(child);
				return;
			}
			if (tag === 'br') {
				out += '<br>';
				return;
			}
			var inner = walk(child);
			if (tag === 'a') {
				var href = phpTrim(child.getAttribute('href') || '');
				out += HREF.test(href) ? '<a href="' + esc(href) + '">' + inner + '</a>' : inner;
				return;
			}
			out += '<' + tag + '>' + inner + '</' + tag + '>';
		});
		return out;
	}

	// Clean HTML: only the formatting of the editor, links in http, https or mailto (no script, no style, no attribute)
	function clean(html) {
		var tpl = document.createElement('template');
		tpl.innerHTML = String(html || '');
		var out = phpTrim(walk(tpl.content));
		// Nothing written (an empty paragraph left by the browser)
		return phpTrim(out.replace(/<[^>]*>/g, '')) === '' ? '' : out;
	}

	// Address typed in the link field: https:// added when missing, mailto: for an email address
	function linkUrl(value) {
		var v = phpTrim(String(value || ''));
		if (!v) {
			return '';
		}
		if (!/^[a-z][a-z0-9+.-]*:/i.test(v)) {
			v = /^[^\s@\/]+@[^\s@\/]+\.[^\s@\/]+$/.test(v) ? 'mailto:' + v : 'https://' + v;
		}
		return HREF.test(v) ? v : '';
	}

	function init(wrap) {
		var area = wrap.querySelector('.lpa-rte-area');
		var input = wrap.querySelector('textarea');
		var bar = wrap.querySelector('.lpa-rte-bar');
		var linkBox = wrap.querySelector('.lpa-rte-link');
		var linkInput = linkBox.querySelector('input');
		var savedRange = null;
		var editedLink = null;
		var syncing = false;

		// Value of the field in the format of the editor: the form does not count it as changed
		var initial = clean(input.value);
		input.value = initial;
		input.defaultValue = initial;
		area.innerHTML = initial;

		function inArea(node) {
			return !!node && (node === area || area.contains(node));
		}

		function selectionInArea() {
			var sel = window.getSelection();
			return sel && sel.rangeCount > 0 && inArea(sel.getRangeAt(0).commonAncestorContainer) ? sel.getRangeAt(0) : null;
		}

		function refreshState() {
			var active = !!selectionInArea();
			bar.querySelectorAll('button[data-state]').forEach(function (btn) {
				var on = false;
				if (active) {
					try {
						on = document.queryCommandState(btn.getAttribute('data-cmd'));
					} catch (e) {
						on = false;
					}
				}
				btn.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
		}

		function push() {
			var value = clean(area.innerHTML);
			if (value !== input.value) {
				input.value = value;
				syncing = true;
				input.dispatchEvent(new Event('input', {bubbles: true}));
				syncing = false;
			}
			refreshState();
		}

		function exec(cmd, arg) {
			area.focus();
			try {
				document.execCommand('styleWithCSS', false, false);
				document.execCommand('defaultParagraphSeparator', false, 'p');
			} catch (e) {
				// Not supported: default of the browser
			}
			document.execCommand(cmd, false, arg === undefined ? null : arg);
			push();
		}

		/* ---------- Link ---------- */

		function closestLink(node) {
			while (node && node !== area) {
				if (node.nodeName === 'A') {
					return node;
				}
				node = node.parentNode;
			}
			return null;
		}

		function openLink() {
			savedRange = selectionInArea();
			if (!savedRange) {
				area.focus();
				savedRange = selectionInArea();
			}
			editedLink = savedRange ? closestLink(savedRange.startContainer) : null;
			linkInput.value = editedLink ? editedLink.getAttribute('href') : '';
			linkInput.classList.remove('is-invalid');
			linkBox.hidden = false;
			linkInput.focus();
			linkInput.select();
		}

		function closeLink(backToText) {
			linkBox.hidden = true;
			if (backToText) {
				area.focus();
				if (savedRange) {
					var sel = window.getSelection();
					sel.removeAllRanges();
					sel.addRange(savedRange);
				}
			}
		}

		function applyLink() {
			var url = linkUrl(linkInput.value);
			if (!url) {
				linkInput.classList.add('is-invalid');
				linkInput.focus();
				return;
			}
			closeLink(true);
			if (editedLink) {
				editedLink.setAttribute('href', url);
				push();
			} else if (!savedRange || savedRange.collapsed) {
				exec('insertHTML', '<a href="' + esc(url) + '">' + esc(url.replace(/^mailto:/i, '')) + '</a>');
			} else {
				exec('createLink', url);
			}
		}

		function removeLink() {
			closeLink(true);
			if (editedLink) {
				var parent = editedLink.parentNode;
				while (editedLink.firstChild) {
					parent.insertBefore(editedLink.firstChild, editedLink);
				}
				parent.removeChild(editedLink);
				push();
			} else {
				exec('unlink');
			}
		}

		/* ---------- Events ---------- */

		area.addEventListener('input', push);
		area.addEventListener('paste', function (e) {
			// Plain text only: no formatting copied from a web page or a document
			e.preventDefault();
			var text = (e.clipboardData || window.clipboardData).getData('text/plain') || '';
			document.execCommand('insertText', false, text);
		});
		area.addEventListener('keydown', function (e) {
			if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
				e.preventDefault();
				openLink();
			}
		});
		area.addEventListener('click', function (e) {
			// A link of the text is not followed while it is edited
			if (closestLink(e.target)) {
				e.preventDefault();
			}
		});

		// Toolbar: keep the selection of the text (no focus on the button), then run the command
		bar.addEventListener('mousedown', function (e) {
			if (e.target.closest('button')) {
				e.preventDefault();
			}
		});
		bar.addEventListener('click', function (e) {
			var btn = e.target.closest('button[data-cmd]');
			if (!btn) {
				return;
			}
			var cmd = btn.getAttribute('data-cmd');
			if (cmd === 'link') {
				openLink();
			} else {
				exec(cmd);
			}
		});

		linkBox.addEventListener('click', function (e) {
			var btn = e.target.closest('button[data-link]');
			if (!btn) {
				return;
			}
			if (btn.getAttribute('data-link') === 'apply') {
				applyLink();
			} else if (btn.getAttribute('data-link') === 'remove') {
				removeLink();
			} else {
				closeLink(true);
			}
		});
		linkInput.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				applyLink();
			} else if (e.key === 'Escape') {
				e.preventDefault();
				e.stopPropagation();
				closeLink(true);
			}
		});
		linkInput.addEventListener('input', function () {
			linkInput.classList.remove('is-invalid');
		});

		document.addEventListener('selectionchange', function () {
			if (document.activeElement === area) {
				refreshState();
			}
		});

		// Value changed elsewhere (direct editing in the preview): shown in the editor
		input.addEventListener('input', function () {
			if (!syncing && document.activeElement !== area) {
				area.innerHTML = input.value;
			}
		});
		if (input.form) {
			input.form.addEventListener('reset', function () {
				// The event comes before the reset of the values
				setTimeout(function () {
					area.innerHTML = input.value;
					closeLink(false);
					refreshState();
				}, 0);
			});
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.lpa-rte').forEach(init);
	});

	return {clean: clean};
})();
