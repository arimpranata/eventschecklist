/* Event Checklist Pro — progressive enhancement (works without JS). */
(function () {
	'use strict';
	var cfg = window.ECL || { rest: '', nonce: '', i18n: {} };
	var $ = function (s, c) { return (c || document).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

	function toast(msg, bad, action, onAction) {
		var t = document.createElement('div');
		t.className = 'ecl-toast' + (bad ? ' is-bad' : '');
		t.setAttribute('role', 'status');
		t.textContent = msg;
		var close = function () { t.classList.remove('is-in'); setTimeout(function () { t.remove(); }, 300); };
		if (action) {
			var b = document.createElement('button');
			b.type = 'button'; b.textContent = action;
			b.addEventListener('click', function () { close(); onAction(); });
			t.appendChild(b);
		}
		document.body.appendChild(t);
		setTimeout(function () { t.classList.add('is-in'); }, 10);
		setTimeout(close, action ? 6000 : 2600);
	}

	function api(id, body) {
		return fetch(cfg.rest + 'items/' + id, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
			body: JSON.stringify(body)
		}).then(function (r) {
			return r.json().then(function (j) { if (!r.ok) { throw new Error(j.message || cfg.i18n.error); } return j; });
		});
	}

	// Event switcher.
	$$('[data-ecl-nav]').forEach(function (s) {
		s.addEventListener('change', function () { if (s.value) { window.location.href = s.value; } });
	});

	// Toggles (sidebar, lost password).
	$$('[data-ecl-toggle]').forEach(function (b) {
		b.addEventListener('click', function (e) {
			var el = $(b.getAttribute('data-ecl-toggle'));
			if (!el) { return; }
			e.preventDefault();
			if (el.hasAttribute('hidden')) { el.removeAttribute('hidden'); } else if (el.tagName === 'FORM') { el.setAttribute('hidden', ''); } else { el.classList.toggle('is-open'); }
		});
	});
	document.addEventListener('click', function (e) {
		var side = $('#ecl-side');
		if (side && side.classList.contains('is-open') && !side.contains(e.target) && !e.target.closest('[data-ecl-toggle]')) { side.classList.remove('is-open'); }
	});

	// Flash auto-hide.
	$$('[data-ecl-flash]').forEach(function (f) { setTimeout(function () { f.classList.add('is-out'); }, 5000); });

	// Confirm destructive forms.
	$$('form[data-ecl-confirm]').forEach(function (f) {
		f.addEventListener('submit', function (e) { if (!window.confirm(cfg.i18n.confirm || 'Yakin?')) { e.preventDefault(); } });
	});
	$$('[data-ecl-confirm-btn]').forEach(function (b) {
		b.addEventListener('click', function (e) { if (!window.confirm(cfg.i18n.confirm || 'Yakin?')) { e.preventDefault(); } });
	});

	// Copy to clipboard.
	$$('[data-ecl-copy]').forEach(function (b) {
		b.addEventListener('click', function () {
			var v = b.getAttribute('data-ecl-copy'), t = b.textContent;
			var done = function () { b.textContent = '\u2713 Tersalin'; setTimeout(function () { b.textContent = t; }, 1800); };
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(v).then(done);
			} else {
				var i = b.parentNode.querySelector('input'); if (i) { i.select(); document.execCommand('copy'); done(); }
			}
		});
	});

	// Range output.
	$$('[data-ecl-range]').forEach(function (r) {
		var o = r.parentNode.querySelector('output');
		r.addEventListener('input', function () { if (o) { o.textContent = r.value + '%'; } });
	});

	// Money formatting (1.500.000).
	$$('[data-ecl-money]').forEach(function (i) {
		i.addEventListener('input', function () {
			var d = i.value.replace(/[^0-9]/g, '');
			i.value = d ? d.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
		});
	});

	// Auto-submit filters.
	$$('[data-ecl-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

	// Check all.
	$$('[data-ecl-checkall]').forEach(function (c) {
		c.addEventListener('change', function () {
			$$('input[name="ids[]"]', c.closest('form')).forEach(function (x) { x.checked = c.checked; });
		});
	});

	// Clickable rows.
	$$('tr[data-ecl-row]').forEach(function (tr) {
		tr.addEventListener('click', function (e) {
			if (e.target.closest('a,button,input,select,label,textarea')) { return; }
			window.location.href = tr.getAttribute('data-ecl-row');
		});
	});

	// Quick status (table).
	$$('[data-ecl-status]').forEach(function (s) {
		var prev = s.value;
		s.addEventListener('change', function () {
			s.disabled = true;
			api(s.getAttribute('data-ecl-status'), { status: s.value }).then(function (j) {
				s.style.setProperty('--c', j.color); prev = s.value; toast(cfg.i18n.saved + ': ' + j.label);
			}).catch(function (err) { s.value = prev; toast(err.message, true); }).then(function () { s.disabled = false; });
		});
	});

	// Kanban drag & drop.
	var dragging = null;
	$$('[data-ecl-drag]').forEach(function (c) {
		c.addEventListener('dragstart', function (e) { dragging = c; c.classList.add('is-drag'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', c.getAttribute('data-ecl-drag')); });
		c.addEventListener('dragend', function () { c.classList.remove('is-drag'); dragging = null; $$('.ecl-col.is-over').forEach(function (x) { x.classList.remove('is-over'); }); });
	});
	$$('[data-ecl-drop]').forEach(function (z) {
		var col = z.closest('.ecl-col');
		z.addEventListener('dragover', function (e) { if (dragging) { e.preventDefault(); col.classList.add('is-over'); } });
		z.addEventListener('dragleave', function () { col.classList.remove('is-over'); });
		z.addEventListener('drop', function (e) {
			e.preventDefault(); col.classList.remove('is-over');
			if (!dragging) { return; }
			var card = dragging, from = card.parentNode, status = z.getAttribute('data-ecl-drop');
			if (from === z) { return; }
			z.prepend(card);
			api(card.getAttribute('data-ecl-drag'), { status: status }).then(function (j) {
				toast(cfg.i18n.saved + ': ' + j.label); recount();
			}).catch(function (err) { from.prepend(card); toast(err.message, true); recount(); });
		});
	});
	function recount() {
		$$('.ecl-col').forEach(function (c) { var b = c.querySelector('h3 b'); if (b) { b.textContent = c.querySelectorAll('.ecl-kcard').length; } });
	}

	// Dropzones.
	$$('[data-ecl-dropzone]').forEach(function (z) {
		var input = z.querySelector('input[type=file]'), list = z.querySelector('[data-ecl-filelist]');
		function render() {
			if (!list) { return; }
			list.innerHTML = '';
			Array.prototype.forEach.call(input.files, function (f) {
				var li = document.createElement('li');
				li.textContent = f.name + ' · ' + (f.size / 1048576).toFixed(1) + ' MB';
				list.appendChild(li);
			});
			z.classList.toggle('has-files', input.files.length > 0);
		}
		['dragenter', 'dragover'].forEach(function (ev) { z.addEventListener(ev, function (e) { e.preventDefault(); z.classList.add('is-over'); }); });
		['dragleave', 'drop'].forEach(function (ev) { z.addEventListener(ev, function () { z.classList.remove('is-over'); }); });
		z.addEventListener('drop', function (e) { e.preventDefault(); if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; render(); } });
		input.addEventListener('change', render);
	});

	// Attachment source switch: upload file / paste link.
	$$('[data-ecl-srcsw]').forEach(function (sw) {
		var form = sw.closest('form'), panes = form.querySelectorAll('[data-ecl-src]'), btn = form.querySelector('[data-ecl-src-btn]');
		function apply() {
			var v = (sw.querySelector('input:checked') || {}).value || 'file';
			Array.prototype.forEach.call(panes, function (p) {
				var on = p.getAttribute('data-ecl-src') === v;
				p.hidden = !on;
				Array.prototype.forEach.call(p.querySelectorAll('input'), function (i) { i.disabled = !on; });
			});
			var u = form.querySelector('[name=link_url]'); if (u) { u.required = v === 'link'; }
			if (btn) { btn.textContent = btn.getAttribute('data-' + v); }
		}
		sw.addEventListener('change', apply); apply();
	});

	// Gantt: zoom (day/week/month) and jump to today.
	$$('[data-ecl-gantt]').forEach(function (g) {
		var sc = g.querySelector('.ecl-g__scroll');
		var today = parseInt(g.getAttribute('data-today'), 10) || 0;
		var dw = function () { return parseFloat(getComputedStyle(g).getPropertyValue('--dw')) || 16; };
		var lw = function () { return parseFloat(getComputedStyle(g).getPropertyValue('--lw')) || 0; };
		var n = parseInt(getComputedStyle(g).getPropertyValue('--n'), 10) || 1;
		// Stretch days so the chart always fills the available width.
		var fit = function () {
			g.style.removeProperty('--dw');
			var avail = sc.clientWidth - lw();
			if (dw() * n < avail) { g.style.setProperty('--dw', (avail / n) + 'px'); }
		};
		window.addEventListener('resize', fit);
		var toToday = function (smooth) {
			var x = today * dw() - (sc.clientWidth - lw()) * 0.3;
			sc.scrollTo({ left: Math.max(0, x), behavior: smooth ? 'smooth' : 'auto' });
		};
		var setZoom = function (z, keep) {
			var center = (sc.scrollLeft + (sc.clientWidth - lw()) / 2) / dw();
			g.setAttribute('data-zoom', z);
			fit();
			$$('[data-zoom]', g).forEach(function (b) { if (b.tagName === 'BUTTON') { b.classList.toggle('is-on', b.getAttribute('data-zoom') === z); b.setAttribute('aria-pressed', b.getAttribute('data-zoom') === z ? 'true' : 'false'); } });
			if (keep) { sc.scrollLeft = Math.max(0, center * dw() - (sc.clientWidth - lw()) / 2); }
		};
		var saved = null;
		try { saved = localStorage.getItem('ecl_gantt_zoom'); } catch (e) {}
		setZoom(saved && /^(day|week|month)$/.test(saved) ? saved : g.getAttribute('data-zoom'), false);
		toToday(false);
		$$('button[data-zoom]', g).forEach(function (b) {
			b.addEventListener('click', function () {
				var z = b.getAttribute('data-zoom');
				setZoom(z, true);
				try { localStorage.setItem('ecl_gantt_zoom', z); } catch (e) {}
			});
		});
		var t = g.querySelector('[data-ecl-today]');
		if (t) { t.addEventListener('click', function () { toToday(true); }); }
	});

	// Gantt: drag a bar to move it, drag its ends to change start/deadline.
	$$('[data-ecl-gantt]').forEach(function (g) {
		var DAY = 86400000;
		var t0 = Date.UTC.apply(null, (g.getAttribute('data-t0') || '1970-01-01').split('-').map(function (v, i) { return i === 1 ? v - 1 : +v; }));
		var todayOff = parseInt(g.getAttribute('data-today'), 10) || 0;
		var n = parseInt(getComputedStyle(g).getPropertyValue('--n'), 10) || 1;
		var lang = document.documentElement.lang || 'id';
		var fmt; try { fmt = new Intl.DateTimeFormat(lang, { day: 'numeric', month: 'short', timeZone: 'UTC' }); } catch (e) { fmt = { format: function (d) { return d.toISOString().slice(0, 10); } }; }
		var iso = function (off) { return new Date(t0 + off * DAY).toISOString().slice(0, 10); };
		var nice = function (off) {
			var d = new Date(t0 + off * DAY);
			if (!fmt.formatToParts) { return fmt.format(d); }
			var o = {}; fmt.formatToParts(d).forEach(function (p) { o[p.type] = p.value; });
			return o.day + ' ' + (o.month || '').replace('.', '');
		};
		var range = function (x, w) { return w <= 1 ? nice(x) : nice(x) + ' – ' + nice(x + w - 1); };
		var dw = function () { return parseFloat(getComputedStyle(g).getPropertyValue('--dw')) || 16; };

		var toBar = function (el) {
			el.classList.remove('ecl-g__ms'); el.classList.add('ecl-g__b');
			var ms = el.querySelector('.ecl-g__h--ms'); if (ms) { ms.remove(); }
			var fill = document.createElement('span'), pct = parseInt(el.getAttribute('data-pct'), 10);
			fill.style.width = Math.max(0, pct) + '%'; el.appendChild(fill);
			['l', 'r'].forEach(function (k) { var h = document.createElement('i'); h.className = 'ecl-g__h ecl-g__h--' + k; h.setAttribute('data-h', k); h.setAttribute('aria-hidden', 'true'); el.appendChild(h); });
		};
		var paint = function (el, x, w) {
			if (w > 1 && el.classList.contains('ecl-g__ms')) { toBar(el); }
			el.style.setProperty('--x', x);
			if (el.classList.contains('ecl-g__b')) { el.style.setProperty('--w', w); }
			var lane = el.parentNode, txt = lane.querySelector('.ecl-g__txt');
			if (txt) {
				txt.style.setProperty('--x', x + w);
				var pct = parseInt(el.getAttribute('data-pct'), 10);
				var late = el.getAttribute('data-done') !== '1' && (x + w - 1) < todayOff;
				txt.textContent = range(x, w) + (pct >= 0 ? ' · ' + pct + '%' : '');
				if (late) {
					var b = document.createElement('b');
					b.textContent = (txt.getAttribute('data-late-label') || '%d').replace('%d', todayOff - (x + w - 1));
					txt.appendChild(document.createTextNode(' ')); txt.appendChild(b);
				}
				lane.parentNode.classList.toggle('is-late', late);
			}
		};
		var save = function (el, x, w, ox, ow) {
			var id = el.getAttribute('data-ecl-drag-date');
			var body = { deadline: iso(x + w - 1) };
			var isBar = el.classList.contains('ecl-g__b');
			if (isBar || el.getAttribute('data-has-start') === '1') { body.start_date = iso(x); }
			el.classList.add('is-saving');
			return fetch(cfg.rest + 'items/' + id + '/dates', {
				method: 'POST', credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
				body: JSON.stringify(body)
			}).then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw new Error(j.message || cfg.i18n.error); } return j; }); })
				.then(function () {
					el.setAttribute('data-x', x); el.setAttribute('data-w', w);
					toast((cfg.i18n.rescheduled || 'Jadwal diperbarui') + ': ' + range(x, w), false, cfg.i18n.undo || 'Batalkan', function () { paint(el, ox, ow); save(el, ox, ow, x, w); });
				})
				.catch(function (err) {
					var px = +el.getAttribute('data-x'), pw = +el.getAttribute('data-w');
					paint(el, px, pw); toast(err.message, true);
				})
				.then(function () { el.classList.remove('is-saving'); });
		};

		var st = null, tip = null;
		g.addEventListener('pointerdown', function (e) {
			var el = e.target.closest('[data-ecl-drag-date]');
			if (!el || e.button !== 0 || el.classList.contains('is-saving')) { return; }
			var h = e.target.getAttribute('data-h') || 'm';
			st = { el: el, h: h, sx: e.clientX, x: +el.getAttribute('data-x'), w: +el.getAttribute('data-w'), moved: false, nx: 0, nw: 0, id: e.pointerId };
			st.nx = st.x; st.nw = st.w;
		});
		g.addEventListener('pointermove', function (e) {
			if (!st || e.pointerId !== st.id) { return; }
			var dx = e.clientX - st.sx;
			if (!st.moved) {
				if (Math.abs(dx) < 4) { return; }
				st.moved = true;
				try { st.el.setPointerCapture(e.pointerId); } catch (err) {}
				st.el.classList.add('is-drag'); g.classList.add('is-dragging');
				tip = document.createElement('span'); tip.className = 'ecl-g__tip'; st.el.parentNode.appendChild(tip);
			}
			var d = Math.round(dx / dw()), x = st.x, w = st.w;
			if (st.h === 'm') { x = Math.max(0, Math.min(n - w, st.x + d)); }
			else if (st.h === 'l') { x = Math.max(0, Math.min(st.x + st.w - 1, st.x + d)); w = st.w - (x - st.x); }
			else { w = Math.max(1, Math.min(n - st.x, st.w + d)); }
			st.nx = x; st.nw = w;
			paint(st.el, x, w);
			tip.textContent = range(x, w);
			tip.style.left = 'calc(var(--dw) * ' + (x + w / 2) + ')';
		});
		var end = function (e) {
			if (!st || (e && e.pointerId !== st.id)) { return; }
			var s = st; st = null;
			if (tip) { tip.remove(); tip = null; }
			s.el.classList.remove('is-drag'); g.classList.remove('is-dragging');
			if (!s.moved) { return; }
			// Swallow the click that follows a drag so the link does not open.
			var swallow = function (ev) { ev.preventDefault(); ev.stopPropagation(); };
			s.el.addEventListener('click', swallow, true);
			setTimeout(function () { s.el.removeEventListener('click', swallow, true); }, 50);
			if (s.nx !== s.x || s.nw !== s.w) { save(s.el, s.nx, s.nw, s.x, s.w); }
		};
		g.addEventListener('pointerup', end);
		g.addEventListener('pointercancel', function (e) { if (st && st.moved) { paint(st.el, st.x, st.w); } end(e); });
		g.addEventListener('dragstart', function (e) { if (e.target.closest && e.target.closest('[data-ecl-drag-date]')) { e.preventDefault(); } });

		// Keyboard: arrows move by one day, Shift+arrows change the deadline.
		var kt = null, korig = null;
		g.addEventListener('keydown', function (e) {
			var el = e.target.closest && e.target.closest('[data-ecl-drag-date]');
			if (!el || (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight')) { return; }
			e.preventDefault();
			var d = e.key === 'ArrowLeft' ? -1 : 1;
			var x = +(el.getAttribute('data-kx') || el.getAttribute('data-x')), w = +(el.getAttribute('data-kw') || el.getAttribute('data-w'));
			if (!korig || korig.el !== el) { korig = { el: el, x: +el.getAttribute('data-x'), w: +el.getAttribute('data-w') }; }
			if (e.shiftKey && el.classList.contains('ecl-g__b')) { w = Math.max(1, Math.min(n - x, w + d)); } else { x = Math.max(0, Math.min(n - w, x + d)); }
			el.setAttribute('data-kx', x); el.setAttribute('data-kw', w);
			paint(el, x, w);
			clearTimeout(kt);
			kt = setTimeout(function () {
				el.removeAttribute('data-kx'); el.removeAttribute('data-kw');
				var o = korig; korig = null;
				if (o.x !== x || o.w !== w) { save(el, x, w, o.x, o.w); }
			}, 700);
		});
	});

	// Print.
	$$('[data-ecl-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
})();

/* Privacy popups: fallback for browsers without the Popover API. */
(function () {
	'use strict';
	if (typeof HTMLElement === 'undefined' || HTMLElement.prototype.hasOwnProperty('popover')) { return; }
	document.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('[popovertarget]') : null;
		if (!b) { return; }
		var p = document.getElementById(b.getAttribute('popovertarget'));
		if (!p) { return; }
		e.preventDefault();
		var hide = b.getAttribute('popovertargetaction') === 'hide';
		p.classList.toggle('is-open', hide ? false : !p.classList.contains('is-open'));
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') { document.querySelectorAll('.ecl-pdpop.is-open').forEach(function (p) { p.classList.remove('is-open'); }); }
	});
}());
