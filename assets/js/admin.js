(function () {
	'use strict';

	var cfg = window.wcveAdmin || {};

	function $(selector, root) {
		return (root || document).querySelector(selector);
	}

	function $$(selector, root) {
		return Array.prototype.slice.call((root || document).querySelectorAll(selector));
	}

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function post(action, data) {
		var body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', cfg.nonce || '');
		Object.keys(data || {}).forEach(function (key) {
			if (data[key] !== undefined && data[key] !== null) {
				body.append(key, data[key]);
			}
		});
		return fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (response) {
			return response.json();
		});
	}

	function messageFrom(json, fallback) {
		if (json && json.data && json.data.message) {
			return json.data.message;
		}
		return fallback || cfg.errorText || 'Something went wrong.';
	}

	function toast(message) {
		var el = $('[data-toast]');
		if (!el) {
			return;
		}
		var text = $('[data-toast-text]', el);
		if (text) {
			text.textContent = message;
		}
		el.classList.add('is-show');
		window.clearTimeout(toast.timer);
		toast.timer = window.setTimeout(function () {
			el.classList.remove('is-show');
		}, 3400);
	}

	function checkedValue(suffix) {
		var input = $('input[name$="[' + suffix + ']"]:checked');
		return input ? input.value : '';
	}

	function initTabs() {
		var tabs = $$('.wcve-tab');
		var panels = $$('.wcve-panel');
		var savebar = $('[data-savebar]');
		var form = $('#wcve-settings-form');
		var defaultTab = cfg.defaultTab || 'setup';
		var aliases = cfg.tabAliases || {};
		var dirty = false;

		function isLog() {
			var active = $('.wcve-tab.is-active');
			return active ? active.getAttribute('data-tab') === 'log' : false;
		}

		function canonicalTab(name) {
			if (!name) {
				return defaultTab;
			}
			return aliases[name] || name;
		}

		function normalizeTabUrl(name) {
			var url = new URL(window.location.href);
			var current = url.searchParams.get('tab');
			if (name === defaultTab) {
				if (current !== null) {
					url.searchParams.delete('tab');
				}
			} else if (current !== name) {
				url.searchParams.set('tab', name);
			}
			if (url.toString() !== window.location.href) {
				try {
					window.history.replaceState({}, '', url.toString());
				} catch (error) {}
			}
		}

		function updateSavebar() {
			if (!savebar) {
				return;
			}
			var log = isLog();
			savebar.classList.toggle('is-hidden', log);
			savebar.classList.toggle('is-dirty', dirty && !log);
			var label = $('[data-savebar-label]', savebar);
			if (label) {
				label.textContent = dirty && !log ? (cfg.unsavedText || 'Unsaved changes') : (cfg.saveText || 'Save settings');
			}
		}

		function activateTab(name, updateUrl, refreshLog) {
			name = canonicalTab(name);
			var known = panels.some(function (panel) {
				return panel.getAttribute('data-panel') === name;
			});
			if (!name || !known) {
				name = defaultTab;
			}
			tabs.forEach(function (tab) {
				var active = tab.getAttribute('data-tab') === name;
				tab.classList.toggle('is-active', active);
				tab.setAttribute('aria-selected', active ? 'true' : 'false');
				tab.setAttribute('tabindex', active ? '0' : '-1');
			});
			panels.forEach(function (panel) {
				panel.classList.toggle('is-active', panel.getAttribute('data-panel') === name);
			});
			updateSavebar();
			if (updateUrl) {
				var url = new URL(window.location.href);
				if (name === defaultTab) {
					url.searchParams.delete('tab');
				} else {
					url.searchParams.set('tab', name);
				}
				url.searchParams.delete('paged');
				url.searchParams.delete('event');
				url.searchParams.delete('context');
				url.searchParams.delete('email');
				url.searchParams.delete('cleared');
				url.searchParams.delete('settings-updated');
				try {
					window.history.replaceState({}, '', url.toString());
				} catch (error) {}
			}
			if (refreshLog && name === 'log') {
				loadLog({ paged: 1 });
			}
			return name;
		}

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				activateTab(tab.getAttribute('data-tab'), true, true);
			});
		});

		$$('[data-goto-tab]').forEach(function (button) {
			button.addEventListener('click', function () {
				activateTab(button.getAttribute('data-goto-tab'), true, true);
				window.scrollTo({ top: 0, behavior: 'smooth' });
			});
		});

		if (form) {
			form.addEventListener('input', function () {
				dirty = true;
				updateSavebar();
			});
			form.addEventListener('change', function () {
				dirty = true;
				updateSavebar();
			});
		}

		var initial = new URLSearchParams(window.location.search).get('tab');
		normalizeTabUrl(activateTab(initial, false, false));
		window.addEventListener('popstate', function () {
			var next = new URLSearchParams(window.location.search).get('tab');
			normalizeTabUrl(activateTab(next, false, false));
		});
	}

	function initSummaries() {
		var modeLabels = cfg.modeLabels || {};
		var providerLabels = cfg.providerLabels || {};

		$$('input[name$="[registration_mode]"]').forEach(function (input) {
			input.addEventListener('change', function () {
				var el = $('[data-summary-mode]');
				if (el && input.checked) {
					el.textContent = modeLabels[input.value] || input.value;
				}
			});
		});

		function syncProvider() {
			var value = checkedValue('validator') || 'builtin';
			$$('[data-provider-panel]').forEach(function (panel) {
				panel.hidden = panel.getAttribute('data-provider-panel') !== value;
			});
			var summary = $('[data-summary-provider]');
			if (summary) {
				summary.textContent = providerLabels[value] || value;
			}
		}

		$$('input[name$="[validator]"]').forEach(function (input) {
			input.addEventListener('change', syncProvider);
		});
		syncProvider();

		function syncFormCount() {
			var inputs = $$('[data-form-toggle]');
			var master = $('[data-master-enable]');
			var enabled = !master || master.checked;
			var on = inputs.filter(function (input) {
				return input.checked;
			}).length;
			var el = $('[data-summary-forms]');
			if (el) {
				el.textContent = on + ' of ' + inputs.length;
			}
			var status = $('[data-health-status]');
			if (status) {
				if (!enabled) {
					status.textContent = cfg.protectionDisabledText || 'Protection disabled';
				} else {
					status.textContent = on === inputs.length ? (cfg.allFormsText || 'All forms protected') : on + ' of ' + inputs.length + ' ' + (cfg.formsProtectedText || 'forms protected');
				}
			}
			var pill = $('[data-protection-status]');
			if (pill) {
				pill.textContent = enabled && on > 0 ? (cfg.protectionOnText || 'Protection on') : (cfg.protectionOffText || 'Protection off');
			}
		}

		$$('[data-form-toggle]').forEach(function (input) {
			input.addEventListener('change', syncFormCount);
		});
		var masterToggle = $('[data-master-enable]');
		if (masterToggle) {
			masterToggle.addEventListener('change', syncFormCount);
		}
		syncFormCount();

		var expiry = $('input[name$="[otp_expiry]"]');
		var cooldown = $('input[name$="[otp_cooldown]"]');
		if (expiry) {
			expiry.addEventListener('input', function () {
				var el = $('[data-summary-expiry]');
				if (el) {
					el.textContent = expiry.value + ' ' + (cfg.minutesText || 'minutes');
				}
			});
		}
		if (cooldown) {
			cooldown.addEventListener('input', function () {
				var el = $('[data-summary-cooldown]');
				if (el) {
					el.textContent = cooldown.value + ' ' + (cfg.secondsText || 'seconds');
				}
			});
		}
	}

	function initCopyResets() {
		$$('[data-reset-copy]').forEach(function (button) {
			button.addEventListener('click', function () {
				var field = document.getElementById(button.getAttribute('data-reset-copy'));
				if (!field) {
					return;
				}
				field.value = button.getAttribute('data-copy-default') || '';
				field.dispatchEvent(new Event('input', { bubbles: true }));
				field.focus();
			});
		});
	}

	function initAppearance() {
		var accent = $('[data-accent-input]');
		var text = $('[data-accent-text]');
		var radius = $('[data-radius-input]');
		var suffix = $('[data-radius-value]');

		function apply() {
			var color = text && text.value ? text.value : accent ? accent.value : '';
			var value = radius ? radius.value : '';
			$$('[data-preview-widget]').forEach(function (widget) {
				if (/^#[0-9a-f]{6}$/i.test(color)) {
					widget.style.setProperty('--wcve-link', color);
					widget.style.setProperty('--wcve-accent', color);
					var button = $('.wcve .button', widget);
					if (button) {
						button.style.background = color;
						button.style.borderColor = color;
					}
				}
				if (value !== '') {
					widget.style.setProperty('--wcve-radius', value + 'px');
				}
			});
			if (suffix) {
				suffix.textContent = value + ' px';
			}
		}

		if (accent) {
			accent.addEventListener('input', function () {
				if (text) {
					text.value = accent.value;
				}
				apply();
			});
		}
		if (text) {
			text.addEventListener('input', function () {
				if (accent && /^#[0-9a-f]{6}$/i.test(text.value)) {
					accent.value = text.value;
				}
				apply();
			});
		}
		if (radius) {
			radius.addEventListener('input', apply);
		}
		apply();
	}

	function initReveal() {
		$$('[data-reveal]').forEach(function (button) {
			button.addEventListener('click', function () {
				var field = document.getElementById(button.getAttribute('data-reveal'));
				if (!field) {
					return;
				}
				var revealing = field.type === 'password';
				if (revealing && field.value === '********') {
					field.value = '';
					field.setAttribute('data-saved', '1');
					field.placeholder = cfg.savedKeyText || 'Saved key — type to replace';
				}
				if (!revealing && !field.value && field.getAttribute('data-saved') === '1') {
					field.value = '********';
					field.placeholder = '';
				}
				field.type = revealing ? 'text' : 'password';
				button.textContent = revealing ? (cfg.hideText || 'Hide') : (cfg.revealText || 'Reveal');
			});
		});
	}

	function setStatus(el, text, ok) {
		if (!el) {
			return;
		}
		el.textContent = text;
		el.classList.toggle('is-ok', !!ok);
		el.classList.toggle('is-error', ok === false);
	}

	function initTests() {
		var connection = document.getElementById('wcve-test-connection');
		if (connection) {
			connection.addEventListener('click', function () {
				var status = document.getElementById('wcve-test-connection-status');
				var email = document.getElementById('wcve-test-connection-email');
				var provider = checkedValue('validator') || 'builtin';
				var key = document.getElementById('wcve-' + provider + '-api-key');
				var reoon = document.getElementById('wcve-reoon-mode');
				connection.disabled = true;
				setStatus(status, cfg.testWorking || 'Testing connection…', null);
				post('wcve_test_connection', {
					validator: provider,
					api_key: key ? key.value : '',
					reoon_mode: reoon ? reoon.value : '',
					email: email ? email.value : ''
				})
					.then(function (json) {
						var ok = !!(json && json.success);
						setStatus(status, messageFrom(json, ok ? cfg.testOkText : cfg.testFailText), ok);
						if (!ok) {
							toast(messageFrom(json, cfg.testFailText));
						}
					})
					.catch(function () {
						setStatus(status, cfg.errorText || 'Something went wrong.', false);
						toast(cfg.errorText || 'Something went wrong.');
					})
					.then(function () {
						connection.disabled = false;
					});
			});
		}

		var emailButton = document.getElementById('wcve-test-email');
		if (emailButton) {
			emailButton.addEventListener('click', function () {
				var status = document.getElementById('wcve-test-email-status');
				var email = document.getElementById('wcve-test-email-address');
				emailButton.disabled = true;
				setStatus(status, cfg.emailWorking || 'Sending test message…', null);
				post('wcve_test_email', {
					email: email ? email.value : ''
				})
					.then(function (json) {
						var ok = !!(json && json.success);
						setStatus(status, messageFrom(json, ok ? cfg.emailOkText : cfg.emailFailText), ok);
						toast(messageFrom(json, ok ? cfg.emailOkText : cfg.emailFailText));
					})
					.catch(function () {
						setStatus(status, cfg.errorText || 'Something went wrong.', false);
						toast(cfg.errorText || 'Something went wrong.');
					})
					.then(function () {
						emailButton.disabled = false;
					});
			});
		}
	}

	function logBody() {
		return $('[data-log-results]');
	}

	function loadLog(params) {
		var body = logBody();
		if (!body) {
			return;
		}
		var data = params || {};
		var form = document.getElementById('wcve-log-filter');
		if (form) {
			if (data.event === undefined && form.event) {
				data.event = form.event.value;
			}
			if (data.context === undefined && form.context) {
				data.context = form.context.value;
			}
			if (data.email === undefined && form.email) {
				data.email = form.email.value;
			}
		}
		body.setAttribute('aria-busy', 'true');
		post('wcve_log_query', data)
			.then(function (json) {
				if (json && json.success && json.data && json.data.html) {
					body.innerHTML = json.data.html;
				} else {
					toast(messageFrom(json, cfg.errorText));
				}
			})
			.catch(function () {
				toast(cfg.errorText || 'Something went wrong.');
			})
			.then(function () {
				body.removeAttribute('aria-busy');
			});
	}

	function clearLog(link) {
		if (!window.confirm(cfg.clearConfirm || 'Clear the entire activity log?')) {
			return;
		}
		var original = link.textContent;
		link.textContent = cfg.clearingText || 'Clearing…';
		link.setAttribute('aria-disabled', 'true');
		post('wcve_clear_logs_ajax', {})
			.then(function (json) {
				if (json && json.success && json.data && json.data.html) {
					var body = logBody();
					if (body) {
						body.innerHTML = json.data.html;
					}
					toast(messageFrom(json, ''));
				} else {
					toast(messageFrom(json, cfg.errorText));
				}
			})
			.catch(function () {
				toast(cfg.errorText || 'Something went wrong.');
			})
			.then(function () {
				link.textContent = original;
				link.removeAttribute('aria-disabled');
			});
	}

	function initLogRetention() {
		var custom = $('[data-log-retention-custom]');
		var radios = $$('input[name$="[log_retention]"]');
		if (!custom || !radios.length) {
			return;
		}

		function sync() {
			custom.hidden = checkedValue('log_retention') !== 'custom';
		}

		radios.forEach(function (radio) {
			radio.addEventListener('change', sync);
		});
		sync();
	}

	function initReset() {
		var form = $('.wcve-reset-form');
		if (!form) {
			return;
		}
		form.addEventListener('submit', function (event) {
			if (!window.confirm(cfg.resetConfirm || 'Reset all settings to the plugin defaults?')) {
				event.preventDefault();
			}
		});
	}

	function initLog() {
		document.addEventListener('submit', function (event) {
			if (!event.target || event.target.id !== 'wcve-log-filter') {
				return;
			}
			event.preventDefault();
			loadLog({ paged: 1 });
		});

		document.addEventListener('change', function (event) {
			var target = event.target;
			if (!target || !target.closest) {
				return;
			}
			if (target.closest('#wcve-log-filter') && target.tagName === 'SELECT') {
				loadLog({ paged: 1 });
			}
		});

		document.addEventListener('click', function (event) {
			var target = event.target;
			if (!target || !target.closest) {
				return;
			}
			var clear = target.closest('[data-clear-log]');
			if (clear) {
				event.preventDefault();
				clearLog(clear);
				return;
			}
			var page = target.closest('.wcve-log-page');
			if (page) {
				event.preventDefault();
				loadLog({ paged: page.getAttribute('data-paged') || '1' });
			}
		});
	}

	ready(function () {
		initTabs();
		initSummaries();
		initCopyResets();
		initAppearance();
		initReveal();
		initTests();
		initLogRetention();
		initLog();
		initReset();
		var params = new URLSearchParams(window.location.search);
		if (params.get('settings-updated') === 'true') {
			toast(cfg.savedText || 'Settings saved.');
		}
		if (params.get('reset') === '1') {
			toast(cfg.resetText || 'Settings restored to defaults.');
		}
	});
})();
