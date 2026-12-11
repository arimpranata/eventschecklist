/* Event Checklist admin screens */
(function () {
	'use strict';
	document.querySelectorAll('[data-ecla-copy]').forEach(function (b) {
		b.addEventListener('click', function () {
			var v = b.getAttribute('data-ecla-copy'), t = b.textContent;
			var done = function () { b.textContent = 'Tersalin'; setTimeout(function () { b.textContent = t; }, 1600); };
			if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(v).then(done); return; }
			var i = document.createElement('textarea'); i.value = v; document.body.appendChild(i); i.select();
			document.execCommand('copy'); document.body.removeChild(i); done();
		});
	});
	// Role select: highlight the save button once changed.
	document.querySelectorAll('[data-ecla-autosubmit]').forEach(function (s) {
		var initial = s.value, btn = s.form.querySelector('button');
		if (btn) { btn.hidden = true; }
		s.addEventListener('change', function () { if (btn) { btn.hidden = s.value === initial; btn.classList.add('button-primary'); } });
	});
	// Confirm destructive buttons/forms.
	document.querySelectorAll('[data-ecla-confirm]').forEach(function (el) {
		var ev = el.tagName === 'FORM' ? 'submit' : 'click';
		el.addEventListener(ev, function (e) { if (!window.confirm(el.getAttribute('data-ecla-confirm'))) { e.preventDefault(); } });
	});
	// "Tambah ke event": fill the division list for the chosen event.
	var divData = {};
	try { divData = JSON.parse((document.getElementById('ecla-divs') || {}).textContent || '{}'); } catch (e) { divData = {}; }
	document.querySelectorAll('[data-ecla-event]').forEach(function (sel) {
		var div = sel.form.querySelector('[data-ecla-div]');
		if (!div) { return; }
		var first = div.options[0].cloneNode(true);
		sel.addEventListener('change', function () {
			var list = divData[sel.value] || [];
			div.innerHTML = ''; div.appendChild(first.cloneNode(true));
			list.forEach(function (d) { var o = document.createElement('option'); o.value = d[0]; o.textContent = d[1]; div.appendChild(o); });
			div.hidden = !list.length;
		});
	});
	// Settings side nav: mark the section in view.
	var links = document.querySelectorAll('.ecla-side a');
	if (links.length && 'IntersectionObserver' in window) {
		var map = {};
		links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
		var io = new IntersectionObserver(function (es) {
			es.forEach(function (e) {
				if (e.isIntersecting) { links.forEach(function (a) { a.classList.remove('is-active'); }); map[e.target.id].classList.add('is-active'); }
			});
		}, { rootMargin: '-30% 0px -60% 0px' });
		Object.keys(map).forEach(function (id) { var el = document.getElementById(id); if (el) { io.observe(el); } });
	}
}());
