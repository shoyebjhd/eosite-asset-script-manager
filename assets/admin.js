(function () {
	'use strict';
	if (typeof window.eositeAtrimData === 'undefined') {
		return;
	}

	var cfg = window.eositeAtrimData;
	var state = Object.assign({}, cfg.settings || {});
	if (!Array.isArray(state.rules)) {
		state.rules = [];
	}

	var toastEl = document.getElementById('eosite-atrim-toast');
	function showToast(msg) {
		if (!toastEl) {
			return;
		}
		toastEl.textContent = msg;
		toastEl.classList.add('is-visible');
		window.clearTimeout(toastEl._t);
		toastEl._t = window.setTimeout(function () {
			toastEl.classList.remove('is-visible');
		}, 2800);
	}

	function api(endpoint, payload) {
		return window.fetch(cfg.restUrl + endpoint, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.nonce
			},
			body: JSON.stringify(payload || {})
		}).then(function (r) {
			if (!r.ok) {
				throw new Error('HTTP ' + r.status);
			}
			return r.json();
		});
	}

	function renderRules() {
		var tbody = document.getElementById('eosite-atrim-rules-body');
		if (!tbody) {
			return;
		}
		while (tbody.firstChild) {
			tbody.removeChild(tbody.firstChild);
		}
		if (!state.rules.length) {
			var trEmpty = document.createElement('tr');
			var tdEmpty = document.createElement('td');
			tdEmpty.colSpan = 5;
			tdEmpty.textContent = 'No dequeue rules configured yet.';
			trEmpty.appendChild(tdEmpty);
			tbody.appendChild(trEmpty);
			return;
		}

		state.rules.forEach(function (rule, idx) {
			var tr = document.createElement('tr');

			var tdHandle = document.createElement('td');
			var code = document.createElement('code');
			code.textContent = rule.handle;
			tdHandle.appendChild(code);
			if (cfg.critical && cfg.critical[rule.handle]) {
				var warn = document.createElement('span');
				warn.className = 'eosite-atrim-pill is-crit';
				warn.textContent = cfg.i18n.criticalBadge;
				warn.title = cfg.critical[rule.handle];
				tdHandle.appendChild(warn);
			}

			var tdType = document.createElement('td');
			var pType = document.createElement('span');
			pType.className = 'eosite-atrim-pill';
			pType.textContent = String(rule.type || 'script').toUpperCase();
			tdType.appendChild(pType);

			var tdScope = document.createElement('td');
			tdScope.textContent = rule.scope + (rule.match ? ' (' + rule.match + ')' : '');

			var tdStatus = document.createElement('td');
			var pStat = document.createElement('span');
			pStat.className = 'eosite-atrim-pill ' + (rule.enabled ? 'is-good' : '');
			pStat.textContent = rule.enabled ? cfg.i18n.enabled : cfg.i18n.paused;
			tdStatus.appendChild(pStat);

			var tdAct = document.createElement('td');
			var btnDel = document.createElement('button');
			btnDel.type = 'button';
			btnDel.className = 'eosite-atrim-btn-sm eosite-atrim-btn-warn';
			btnDel.textContent = cfg.i18n.remove;
			btnDel.addEventListener('click', function () {
				state.rules.splice(idx, 1);
				renderRules();
			});
			tdAct.appendChild(btnDel);

			tr.appendChild(tdHandle);
			tr.appendChild(tdType);
			tr.appendChild(tdScope);
			tr.appendChild(tdStatus);
			tr.appendChild(tdAct);
			tbody.appendChild(tr);
		});
	}

	function collectPayload() {
		var payload = Object.assign({}, state);
		document.querySelectorAll('[data-setting]').forEach(function (el) {
			var key = el.getAttribute('data-setting');
			if (el.type === 'checkbox') {
				payload[key] = !!el.checked;
			} else if (el.tagName === 'TEXTAREA') {
				payload[key] = el.value.split(/\r?\n/).map(function (s) {
					return s.trim();
				}).filter(Boolean);
			} else {
				payload[key] = el.value;
			}
		});
		payload.rules = state.rules;
		return payload;
	}

	function updateKpis(summary) {
		if (!summary) {
			return;
		}
		var elScore = document.getElementById('eosite-atrim-kpi-score');
		if (elScore) {
			elScore.textContent = '';
			elScore.appendChild(document.createTextNode(String(summary.score)));
			var sp = document.createElement('span');
			sp.textContent = '/100';
			elScore.appendChild(sp);
		}
		var elBloat = document.getElementById('eosite-atrim-kpi-bloat');
		if (elBloat) {
			elBloat.textContent = '';
			elBloat.appendChild(document.createTextNode(String(summary.enabled_bloat)));
			var spB = document.createElement('span');
			spB.textContent = '/' + String(summary.total_bloat);
			elBloat.appendChild(spB);
		}
		var elRules = document.getElementById('eosite-atrim-kpi-rules');
		if (elRules) {
			elRules.textContent = String(summary.active_rules);
		}
		var elHints = document.getElementById('eosite-atrim-kpi-hints');
		if (elHints) {
			elHints.textContent = '';
			elHints.appendChild(document.createTextNode(String(summary.delay_count) + ' '));
			var spH = document.createElement('span');
			spH.textContent = '/ ' + String(summary.hints_count);
			elHints.appendChild(spH);
		}
	}

	document.querySelectorAll('.eosite-atrim-tab').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var tab = btn.getAttribute('data-tab');
			document.querySelectorAll('.eosite-atrim-tab').forEach(function (b) {
				b.classList.toggle('is-active', b === btn);
				b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
			});
			document.querySelectorAll('.eosite-atrim-tab-pane').forEach(function (p) {
				p.classList.toggle('is-active', p.getAttribute('data-pane') === tab);
			});
		});
	});

	var saveBtn = document.getElementById('eosite-atrim-save-top');
	if (saveBtn) {
		saveBtn.addEventListener('click', function () {
			api('settings', collectPayload()).then(function (res) {
				state = res.settings || state;
				renderRules();
				updateKpis(res.summary);
				showToast(cfg.i18n.saved);
			}).catch(function () {
				showToast(cfg.i18n.error);
			});
		});
	}

	document.querySelectorAll('.eosite-atrim-apply-preset').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var preset = btn.getAttribute('data-preset');
			api('preset', { preset: preset }).then(function () {
				showToast(cfg.i18n.presetApplied);
				window.setTimeout(function () {
					window.location.reload();
				}, 550);
			}).catch(function () {
				showToast(cfg.i18n.error);
			});
		});
	});

	var resetBtn = document.getElementById('eosite-atrim-reset-btn');
	if (resetBtn) {
		resetBtn.addEventListener('click', function () {
			api('reset', {}).then(function () {
				showToast(cfg.i18n.resetDone);
				window.setTimeout(function () {
					window.location.reload();
				}, 550);
			}).catch(function () {
				showToast(cfg.i18n.error);
			});
		});
	}

	function pushRule(handle, type, scope, match) {
		var clean = String(handle || '').trim().toLowerCase().replace(/[^a-z0-9_\-]/g, '');
		if (!clean) {
			showToast(cfg.i18n.needHandle);
			return;
		}
		if (cfg.critical && cfg.critical[clean]) {
			if (!window.confirm(cfg.i18n.criticalWarn + '\n\n' + clean + ': ' + cfg.critical[clean])) {
				return;
			}
		}
		state.rules.push({
			handle: clean,
			type: type === 'style' ? 'style' : 'script',
			scope: scope || 'everywhere',
			match: match || '',
			enabled: true
		});
		renderRules();
		showToast(cfg.i18n.addedRule);
	}

	var addRuleBtn = document.getElementById('eosite-atrim-add-rule');
	if (addRuleBtn) {
		addRuleBtn.addEventListener('click', function () {
			var h = document.getElementById('eosite-atrim-rule-handle');
			var t = document.getElementById('eosite-atrim-rule-type');
			var s = document.getElementById('eosite-atrim-rule-scope');
			var m = document.getElementById('eosite-atrim-rule-match');
			pushRule(h ? h.value : '', t ? t.value : 'script', s ? s.value : 'everywhere', m ? m.value : '');
			if (h) {
				h.value = '';
			}
			if (m) {
				m.value = '';
			}
		});
	}

	document.querySelectorAll('.eosite-atrim-quick-dequeue').forEach(function (btn) {
		btn.addEventListener('click', function () {
			pushRule(btn.getAttribute('data-handle'), btn.getAttribute('data-type'), 'everywhere', '');
		});
	});

	document.querySelectorAll('.eosite-atrim-quick-delay').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var handle = btn.getAttribute('data-handle');
			if (cfg.critical && cfg.critical[handle]) {
				if (!window.confirm(cfg.i18n.criticalWarn + '\n\n' + handle + ': ' + cfg.critical[handle])) {
					return;
				}
			}
			var ta = document.querySelector('textarea[data-setting="delay_handles"]');
			var cb = document.querySelector('input[data-setting="delay_enabled"]');
			if (ta) {
				var lines = ta.value.split(/\r?\n/).map(function (s) {
					return s.trim();
				}).filter(Boolean);
				if (lines.indexOf(handle) === -1) {
					lines.push(handle);
				}
				ta.value = lines.join('\n');
			}
			if (cb) {
				cb.checked = true;
			}
			showToast(cfg.i18n.addedDelay);
		});
	});

	renderRules();
})();
