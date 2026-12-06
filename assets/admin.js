(function () {
	'use strict';
	var root = document.querySelector('.rt-studio');
	if (!root) return;

	var toast = document.getElementById('rt-toast');
	if (toast && toast.classList.contains('is-visible')) {
		setTimeout(function () { toast.classList.remove('is-visible'); }, 3400);
	}

	root.querySelectorAll('.rt-tab').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var target = btn.getAttribute('data-tab');
			root.querySelectorAll('.rt-tab').forEach(function (t) { t.classList.toggle('is-active', t === btn); });
			root.querySelectorAll('.rt-tab-pane').forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-pane') === target); });
		});
	});

	var filter = document.getElementById('rt-asset-filter');
	if (filter) {
		filter.addEventListener('input', function () {
			var q = filter.value.trim().toLowerCase();
			root.querySelectorAll('#rt-asset-table tbody tr[data-search]').forEach(function (tr) {
				var hay = tr.getAttribute('data-search') || '';
				tr.style.display = (!q || hay.indexOf(q) !== -1) ? '' : 'none';
			});
		});
	}
})();
