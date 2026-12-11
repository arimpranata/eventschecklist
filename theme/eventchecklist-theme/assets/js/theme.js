(function () {
	'use strict';
	var t = document.querySelector('[data-ect-nav-toggle]');
	var n = document.getElementById('ect-nav');
	if (t && n) {
		t.addEventListener('click', function () {
			var open = n.classList.toggle('is-open');
			t.setAttribute('aria-expanded', open ? 'true' : 'false');
			document.body.classList.toggle('ect-nav-open', open);
		});
	}
	var h = document.querySelector('[data-ect-header]');
	if (h) {
		var on = function () { h.classList.toggle('is-scrolled', window.scrollY > 8); };
		window.addEventListener('scroll', on, { passive: true }); on();
	}
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (es) {
			es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
		}, { threshold: 0.12 });
		document.querySelectorAll('[data-ect-reveal]').forEach(function (el) { io.observe(el); });
	} else {
		document.querySelectorAll('[data-ect-reveal]').forEach(function (el) { el.classList.add('is-in'); });
	}
})();
