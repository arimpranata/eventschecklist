/* Event Checklist Pro — progressive enhancement (works without JS). */
(function () {
	'use strict';
	var cfg = window.ECL || { rest: '', nonce: '', i18n: {} };
	var $ = function (s, c) { return (c || document).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

	function toast(msg, bad) {
		var t = document.createElement('div');
		t.className = 'ecl-toast' + (bad ? ' is-bad' : '');
		t.setAttribute('role', 'status');
		t.textContent = msg;
		document.body.appendChild(t);
		setTimeout(function () { t.classList.add('is-in'); }, 10);
		setTimeout(function () { t.classList.remove('is-in'); setTimeout(function () { t.remove(); }, 300); }, 2600);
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

	// Register: social buttons require age confirmation.
	var age = $('[data-ecl-age]');
	if (age) {
		var sync = function () {
			$$('[data-ecl-social]').forEach(function (a) {
				a.classList.toggle('is-disabled', !age.checked);
				a.setAttribute('aria-disabled', age.checked ? 'false' : 'true');
				a.href = age.checked ? a.getAttribute('data-ecl-social') : '#';
			});
		};
		age.addEventListener('change', sync); sync();
		$$('[data-ecl-social]').forEach(function (a) {
			a.addEventListener('click', function (e) { if (!age.checked) { e.preventDefault(); age.focus(); age.closest('label').classList.add('is-shake'); setTimeout(function () { age.closest('label').classList.remove('is-shake'); }, 600); } });
		});
	}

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

	// Print.
	$$('[data-ecl-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
})();
