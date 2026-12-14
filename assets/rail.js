/* Hesank Contact Rail - behaviour only, no dependencies.
   The chat button talks to the live chat plugin through two public surfaces
   only: window.Chatdesk.open() and the #chatdesk hash. Nothing else is shared.

   Everything is wrapped in boot() and waited for, so the script works whether
   it is printed before or after the rail markup. */

(function () {
	'use strict';

	function boot() {
		var rail = document.getElementById('hecora-rail');
		if (!rail) {
			return;
		}

		var box = document.getElementById('hecora-qrbox');
		var img = box ? box.querySelector('img') : null;
		var mobileMode = rail.getAttribute('data-mobile') || 'bubble';
		var mq = window.matchMedia('(max-width: 768px)');

		function applyMobile() {
			if (mobileMode === 'hide' && mq.matches) {
				rail.style.display = 'none';
				return;
			}

			rail.style.display = '';

			if (mq.matches) {
				if (mobileMode === 'bubble') {
					rail.classList.add('hecora-collapsed');
				}
			} else {
				rail.classList.remove('hecora-collapsed');
			}
		}

		function openQr(src) {
			if (!box || !img || !src) {
				return;
			}
			img.src = src;
			box.hidden = false;
			box.classList.add('is-open');
			box.setAttribute('aria-hidden', 'false');
		}

		function closeQr() {
			if (!box) {
				return;
			}
			box.classList.remove('is-open');
			box.setAttribute('aria-hidden', 'true');
			box.hidden = true;
			if (img) {
				img.src = '';
			}
		}

		function closestAct(node) {
			while (node && node !== document) {
				if (node.getAttribute && node.getAttribute('data-act')) {
					return node;
				}
				node = node.parentNode;
			}
			return null;
		}

		rail.addEventListener('click', function (e) {
			var el = closestAct(e.target);
			if (!el) {
				return;
			}

			var act = el.getAttribute('data-act');

			if (act === 'toggle') {
				e.preventDefault();
				rail.classList.toggle('hecora-collapsed');
				return;
			}

			if (act === 'chat') {
				e.preventDefault();
				if (window.Chatdesk && typeof window.Chatdesk.open === 'function') {
					window.Chatdesk.open();
				} else {
					window.location.hash = '#chatdesk';
				}
				return;
			}

			if (act === 'qr') {
				e.preventDefault();
				openQr(el.getAttribute('data-qr'));
			}
		});

		if (box) {
			box.addEventListener('click', function (e) {
				var el = closestAct(e.target);
				if ((el && 'qrclose' === el.getAttribute('data-act')) || e.target === box) {
					closeQr();
				}
			});

			document.addEventListener('keydown', function (e) {
				if ('Escape' === e.key && box.classList.contains('is-open')) {
					closeQr();
				}
			});
		}

		applyMobile();

		if (mq.addEventListener) {
			mq.addEventListener('change', applyMobile);
		} else if (mq.addListener) {
			mq.addListener(applyMobile);
		}
	}

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
