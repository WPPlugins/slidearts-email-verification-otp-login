(function () {
	'use strict';

	function qs(sel, root) {
		return (root || document).querySelector(sel);
	}

	function createInstance(cfg) {
		var token = '';
		var lastEmail = '';
		var locked = false;
		var confirmed = false;
		var nonceTried = false;
		var widget = null;
		var emailInput = null;
		var topNoticeEl;
		var inlineNoticeEl;
		var confirmBtn;
		var resendBtn;
		var resendWaitEl;
		var resendRow;
		var resendTimerId = null;
		var changeBtn;
		var changeRow;
		var bypassNote;
		var codeRow;
		var codeInput;
		var verifyBtn;
		var tokenInput;

		function findEmail() {
			for (var i = 0; i < cfg.selectors.length; i++) {
				var el = document.querySelector(cfg.selectors[i]);
				if (el) {
					return el;
				}
			}
			return null;
		}

		function wrapper(el) {
			var p = el.closest('.form-row, .wcf-field, p, .elementor-field-group');
			return p || el;
		}

		function isAccountField() {
			return cfg.context === 'login' || cfg.context === 'lostpassword';
		}

		function confirmLabel() {
			return (isAccountField() && cfg.needsOtp && cfg.messages.loginConfirm)
				? cfg.messages.loginConfirm
				: cfg.messages.confirm;
		}

		function hidePasswordField() {
			if (!cfg.hidePassword) {
				return;
			}
			var form = emailInput ? emailInput.closest('form') : null;
			if (!form) {
				return;
			}
			var pass = form.querySelector('#user_pass, #password, input[type="password"]');
			if (!pass) {
				return;
			}
			pass.removeAttribute('required');
			pass.value = '';
			pass.setAttribute('aria-hidden', 'true');
			pass.tabIndex = -1;
			var row = pass.closest('.form-row, p, .woocommerce-form-row');
			if (row) {
				row.hidden = true;
			} else {
				pass.hidden = true;
			}
		}

		function attach() {
			var found = findEmail();
			if (!found) {
				return;
			}
			emailInput = found;
			hidePasswordField();

			var form = emailInput.closest('form');
			var existing = form ? form.querySelector('.wcve') : document.querySelector('.wcve');
			var wrap = wrapper(emailInput);

			if (!existing) {
				var tpl = document.getElementById('wcve-tpl');
				if (!tpl) {
					return;
				}
				var frag = tpl.content.cloneNode(true);
				var topNoticeNode = frag.querySelector('.wcve-notice-top');
				var widgetNode = frag.querySelector('.wcve');
				var bypassNode = frag.querySelector('.wcve-bypass-note');
				if (widgetNode) {
					wrap.after(widgetNode);
					if (bypassNode) {
						widgetNode.after(bypassNode);
					}
				}
				existing = form ? form.querySelector('.wcve') : wrap.parentNode.querySelector('.wcve');
				ensureTopNotice(topNoticeNode, form);
			} else if (existing.previousElementSibling !== wrap) {
				var currentNote = existing.nextElementSibling;
				wrap.after(existing);
				if (currentNote && currentNote.classList.contains('wcve-bypass-note')) {
					existing.after(currentNote);
				}
				ensureTopNotice(null, form);
			}

			widget = existing;
			if (!widget) {
				return;
			}

			bindEls();
			if (isBypassed() && currentEmail()) {
				widget.hidden = true;
				showBypass(true);
			}
			if (token && tokenInput) {
				tokenInput.value = token;
			}
			if (changeBtn && cfg.messages.change) {
				changeBtn.textContent = cfg.messages.change;
			}
			if (!widget.getAttribute('data-wcve-bound')) {
				if (cfg.trigger === 'button') {
					confirmBtn.textContent = confirmLabel();
					setConfirmVisible(true);
					widget.hidden = false;
				} else {
					setConfirmVisible(false);
				}
				bindEvents();
				widget.setAttribute('data-wcve-bound', '1');
			}
			if (confirmed) {
				showVerified();
			}
			if (!emailInput.getAttribute('data-wcve-email')) {
				bindEmailEvents();
				emailInput.setAttribute('data-wcve-email', '1');
			}
		}

		function ensureTopNotice(node, form) {
			if (cfg.context !== 'register' && !isAccountField()) {
				return;
			}
			var shell = form || (emailInput && emailInput.closest('form'));
			if (!shell) {
				return;
			}
			var existingNotice = shell.querySelector('.wcve-notice-top');
			if (existingNotice) {
				topNoticeEl = existingNotice;
				return;
			}
			if (node) {
				shell.insertBefore(node, shell.firstChild);
				topNoticeEl = node;
				return;
			}
			var tpl = document.getElementById('wcve-tpl');
			if (tpl) {
				var fresh = tpl.content.querySelector('.wcve-notice-top');
				if (fresh) {
					var clone = fresh.cloneNode(true);
					shell.insertBefore(clone, shell.firstChild);
					topNoticeEl = clone;
				}
			}
		}

		function bindEls() {
			var form = emailInput ? emailInput.closest('form') : null;
			topNoticeEl = (form && qs('.wcve-notice-top', form)) || null;
			inlineNoticeEl = widget ? qs('.wcve-notice-inline', widget) : null;
			confirmBtn = qs('.wcve-confirm', widget);
			resendBtn = qs('.wcve-resend', widget);
			resendWaitEl = qs('.wcve-resend-wait', widget);
			resendRow = qs('.wcve-resend-row', widget);
			changeBtn = qs('.wcve-change', widget);
			changeRow = qs('.wcve-change-row', widget);
			bypassNote = widget.nextElementSibling && widget.nextElementSibling.classList.contains('wcve-bypass-note')
				? widget.nextElementSibling
				: (widget.parentNode ? qs('.wcve-bypass-note', widget.parentNode) : null);
			codeRow = qs('.wcve-code-row', widget);
			codeInput = qs('.wcve-code', widget);
			verifyBtn = qs('.wcve-verify', widget);
			tokenInput = qs('.wcve-token', widget);
		}

		function showBypass(show) {
			if (bypassNote) {
				bypassNote.hidden = !show;
			}
		}

		function syncWidgetVisibility() {
			var resendHidden = !resendBtn || resendBtn.hidden;
			var changeHidden = !changeBtn || changeBtn.hidden;
			var actionsHidden = true;
			if (confirmBtn) {
				var actions = confirmBtn.parentNode;
				if (actions && actions.classList.contains('wcve-actions')) {
					actionsHidden = actions.hidden;
				} else {
					actionsHidden = confirmBtn.hidden;
				}
			}
			var inlineNoticeHidden = !inlineNoticeEl || inlineNoticeEl.hidden;
			widget.hidden = inlineNoticeHidden && resendHidden && changeHidden && actionsHidden && codeRow.hidden;
		}

		function useTopNotice(kind) {
			if (cfg.context !== 'register' && !isAccountField()) {
				return false;
			}
			if (kind === 'ok' || kind === 'checking') {
				return false;
			}
			return kind === 'info' || kind === 'error';
		}

		function paintNotice(el, text, kind) {
			if (!el) {
				return;
			}
			el.classList.remove('is-error', 'is-ok', 'is-info');
			if (kind === 'error') {
				el.classList.add('is-error');
			} else if (kind === 'ok') {
				el.classList.add('is-ok');
			} else if (text) {
				el.classList.add('is-info');
			}
			var textEl = qs('.wcve-notice-text', el);
			if (textEl) {
				textEl.textContent = text || '';
			}
			el.hidden = !text;
			var iconEl = qs('.wcve-notice-icon', el);
			if (iconEl) {
				iconEl.hidden = !text;
				if (kind === 'checking') {
					iconEl.innerHTML = '<span class="wcve-spinner" aria-hidden="true"></span>';
				} else if (kind === 'ok') {
					iconEl.textContent = '\u2713';
				} else if (kind === 'error') {
					iconEl.textContent = '\u2715';
				} else if (text) {
					iconEl.textContent = 'i';
				} else {
					iconEl.textContent = '';
				}
			}
		}

		function clearNoticeHosts() {
			paintNotice(topNoticeEl, '', '');
			paintNotice(inlineNoticeEl, '', '');
		}

		function setNotice(text, kind) {
			var top = useTopNotice(kind);
			var active = top ? topNoticeEl : inlineNoticeEl;
			var idle = top ? inlineNoticeEl : topNoticeEl;
			paintNotice(idle, '', '');
			paintNotice(active, text, kind);
			syncWidgetVisibility();
		}

		function clearResendCooldown() {
			if (resendTimerId) {
				clearInterval(resendTimerId);
				resendTimerId = null;
			}
			if (resendBtn) {
				resendBtn.disabled = false;
			}
			if (resendWaitEl) {
				resendWaitEl.hidden = true;
				resendWaitEl.textContent = '';
			}
		}

		function resendWaitText(seconds) {
			var template = (cfg.messages && cfg.messages.resendIn) || '(in %ds)';
			return template.replace('%d', seconds);
		}

		function syncResendCooldown() {
			if (!token) {
				clearResendCooldown();
				return;
			}
			resumeSession(function (resumed) {
				if (!resumed) {
					clearResendCooldown();
				}
			});
		}

		function startResendCooldown(seconds) {
			clearResendCooldown();
			seconds = Math.max(0, parseInt(seconds, 10) || 0);
			if (!seconds || !resendBtn) {
				return;
			}
			resendBtn.disabled = true;
			var ends = Date.now() + seconds * 1000;
			function tick() {
				var left = Math.ceil((ends - Date.now()) / 1000);
				if (left <= 0) {
					if (resendTimerId) {
						clearInterval(resendTimerId);
						resendTimerId = null;
					}
					syncResendCooldown();
					return;
				}
				if (resendWaitEl) {
					resendWaitEl.hidden = false;
					resendWaitEl.textContent = resendWaitText(left);
				}
			}
			tick();
			resendTimerId = setInterval(tick, 1000);
		}

		function showOtpPending(message, kind, retryAfter) {
			setEmailLocked(true);
			codeRow.hidden = false;
			setChangeVisible(true);
			setConfirmVisible(false);
			if (resendBtn) {
				resendBtn.textContent = cfg.messages.resend;
			}
			setResendVisible(true);
			widget.hidden = false;
			setNotice(message || cfg.messages.sent, kind || 'info');
			startResendCooldown(retryAfter);
		}

		function applyResume(data) {
			if (!data || data.state === 'idle') {
				return false;
			}
			showBypass(false);
			setToken(data.token);
			lastEmail = data.email || currentEmail();
			if (data.email && emailInput) {
				var cur = currentEmail();
				if (!cur || cur === data.email) {
					emailInput.value = data.email;
				}
			}
			widget.hidden = false;
			if (data.state === 'verified') {
				showVerified();
				setNotice(data.message, data.kind || 'ok');
				return true;
			}
			if (data.state === 'sent') {
				if (!data.token) {
					setEmailLocked(false);
					codeRow.hidden = true;
					setConfirmVisible(false);
					setChangeVisible(false);
					setResendVisible(false);
					setNotice(data.message, data.kind || 'info');
					return true;
				}
				showOtpPending(data.message, data.kind || 'info', data.retry_after);
				return true;
			}
			if (data.state === 'valid') {
				setEmailLocked(false);
				setNotice(data.message, data.kind || 'ok');
				if (cfg.needsOtp) {
					setConfirmVisible(true);
					confirmBtn.textContent = confirmLabel();
					confirmBtn.disabled = false;
				} else {
					setConfirmVisible(false);
					setChangeVisible(true);
				}
				return true;
			}
			if (data.state === 'invalid') {
				setNotice(data.message, 'error');
				setConfirmVisible(false);
				return true;
			}
			return false;
		}

		function resumeSession(cb) {
			post('wcve_resume', { email: currentEmail() }, function (json) {
				if (json && json.success && json.data) {
					cb(applyResume(json.data));
				} else {
					cb(false);
				}
			});
		}

		function setConfirmVisible(show) {
			if (confirmBtn) {
				confirmBtn.hidden = !show;
			}
			if (confirmBtn && confirmBtn.parentNode && confirmBtn.parentNode.classList.contains('wcve-actions')) {
				confirmBtn.parentNode.hidden = !show;
			}
		}

		function setChangeVisible(show) {
			if (changeBtn) {
				changeBtn.hidden = !show;
			}
			if (changeRow) {
				changeRow.hidden = !show;
			}
		}

		function setResendVisible(show) {
			if (resendBtn) {
				resendBtn.hidden = !show;
			}
			if (resendRow) {
				resendRow.hidden = !show;
			}
		}

		function setToken(value) {
			token = value || '';
			if (tokenInput) {
				tokenInput.value = token;
			}
		}

		function setEmailLocked(on) {
			locked = !!on;
			if (emailInput) {
				emailInput.readOnly = locked;
				emailInput.classList.toggle('wcve-email-locked', locked);
			}
		}

		function showVerified() {
			confirmed = true;
			showBypass(false);
			setEmailLocked(true);
			if (codeRow) {
				codeRow.hidden = true;
			}
			if (confirmBtn) {
				confirmBtn.disabled = true;
			}
			setConfirmVisible(false);
			setResendVisible(false);
			clearResendCooldown();
			setChangeVisible(true);
			if (widget) {
				widget.hidden = false;
			}
		}

		function reset(full) {
			confirmed = false;
			showBypass(false);
			setEmailLocked(false);
			codeRow.hidden = true;
			setChangeVisible(false);
			setResendVisible(false);
			clearResendCooldown();
			codeInput.value = '';
			confirmBtn.disabled = false;
			if (full) {
				setToken('');
				lastEmail = '';
				clearNoticeHosts();
			}
			if (cfg.trigger === 'button') {
				setConfirmVisible(true);
				confirmBtn.textContent = confirmLabel();
			} else {
				setConfirmVisible(false);
			}
			syncWidgetVisibility();
		}

		function currentEmail() {
			return (emailInput.value || '').trim().toLowerCase();
		}

		function isBypassed() {
			return !!(cfg.accountEmail && currentEmail() === cfg.accountEmail);
		}

		function post(action, data, cb) {
			data.action = action;
			data.nonce = cfg.nonce;
			data.context = cfg.context;
			var body = new URLSearchParams();
			Object.keys(data).forEach(function (k) {
				if (data[k] !== undefined && data[k] !== null) {
					body.append(k, data[k]);
				}
			});
			fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (r) {
					return r.json().then(function (json) {
						return { ok: r.ok, json: json, status: r.status };
					});
				})
				.then(function (res) {
					if (res.status === 403 && res.json && res.json.data && res.json.data.state === 'nonce' && !nonceTried) {
						nonceTried = true;
						refreshNonce(function () {
							post(action, data, cb);
						});
						return;
					}
					cb(res.json);
				})
				.catch(function () {
					cb({ success: false, data: { message: cfg.messages.network } });
				});
		}

		function refreshNonce(done) {
			var body = new URLSearchParams();
			body.append('action', 'wcve_nonce');
			fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (r) {
					return r.json();
				})
				.then(function (json) {
					if (json && json.success && json.data && json.data.nonce) {
						cfg.nonce = json.data.nonce;
					}
					done();
				})
				.catch(done);
		}

		function checkEmail() {
			if (isBypassed()) {
				reset(true);
				widget.hidden = true;
				showBypass(true);
				return;
			}
			showBypass(false);
			var email = currentEmail();
			if (!email || (!isAccountField() && email.indexOf('@') < 1)) {
				setNotice(cfg.messages.needEmail, 'error');
				return;
			}
			widget.hidden = false;
			setNotice(cfg.messages.checking, 'checking');
			post('wcve_check', { email: email }, function (json) {
				if (!json || !json.success) {
					setToken('');
					setNotice((json && json.data && json.data.message) || cfg.messages.network, 'error');
					setConfirmVisible(false);
					setResendVisible(false);
					return;
				}
				if (applyResume(json.data)) {
					return;
				}
				lastEmail = email;
				setToken(json.data.token);
				setNotice(json.data.message, json.data.kind || 'ok');
				if (cfg.needsOtp) {
					setConfirmVisible(true);
					confirmBtn.textContent = confirmLabel();
					confirmBtn.disabled = false;
				} else {
					setConfirmVisible(false);
					setChangeVisible(true);
				}
			});
		}

		function sendCode() {
			if (confirmed) {
				return;
			}
			var email = currentEmail();
			if (!token) {
				checkEmail();
				return;
			}
			confirmBtn.disabled = true;
			confirmBtn.textContent = cfg.messages.sending;
			if (resendBtn) {
				resendBtn.disabled = true;
			}
			post('wcve_send', { token: token, email: email }, function (json) {
				confirmBtn.disabled = false;
				confirmBtn.textContent = confirmLabel();
				if (resendBtn) {
					resendBtn.disabled = false;
				}
				if (!json || !json.success) {
					var st = json && json.data && json.data.state;
					if (st === 'cooldown' && token) {
						showOtpPending((json.data && json.data.message) || cfg.messages.cooldown, 'info', json.data && json.data.retry_after);
						return;
					}
					setNotice((json && json.data && json.data.message) || cfg.messages.network, 'error');
					return;
				}
				showOtpPending(json.data.message, 'info', json.data.retry_after);
				if (codeInput) {
					codeInput.focus();
				}
			});
		}

		function verifyCode() {
			verifyBtn.disabled = true;
			verifyBtn.textContent = cfg.messages.verifying;
			post('wcve_verify', { token: token, code: codeInput.value, email: currentEmail() }, function (json) {
				verifyBtn.disabled = false;
				verifyBtn.textContent = cfg.messages.verify;
				if (!json || !json.success) {
					setNotice((json && json.data && json.data.message) || cfg.messages.network, 'error');
					return;
				}
				showVerified();
				setNotice(json.data.message, 'ok');
				if (isAccountField()) {
					var form = emailInput ? emailInput.closest('form') : null;
					if (form) {
						if (typeof form.requestSubmit === 'function') {
							form.requestSubmit();
						} else {
							form.submit();
						}
					}
				}
			});
		}

		function bindEmailEvents() {
			emailInput.addEventListener('input', function () {
				if (locked) {
					return;
				}
				if (isBypassed()) {
					reset(true);
					widget.hidden = true;
					showBypass(true);
					return;
				}
				showBypass(false);
				if (lastEmail && currentEmail() !== lastEmail) {
					reset(true);
					clearNoticeHosts();
				}
			});
			emailInput.addEventListener('blur', function () {
				if (cfg.trigger === 'auto' && !locked && !confirmed) {
					if (codeRow && !codeRow.hidden) {
						return;
					}
					checkEmail();
				}
			});
		}

		function bindEvents() {
			confirmBtn.addEventListener('click', function (e) {
				e.preventDefault();
				if (confirmed) {
					return;
				}
				if (!token || currentEmail() !== lastEmail) {
					if (cfg.trigger === 'button' && !token) {
						checkEmail();
						return;
					}
				}
				if (cfg.needsOtp) {
					sendCode();
				} else {
					checkEmail();
				}
			});
			verifyBtn.addEventListener('click', function (e) {
				e.preventDefault();
				verifyCode();
			});
			if (resendBtn) {
				resendBtn.addEventListener('click', function (e) {
					e.preventDefault();
					if (!confirmed) {
						sendCode();
					}
				});
			}
			changeBtn.addEventListener('click', function (e) {
				e.preventDefault();
				reset(true);
				emailInput.focus();
				clearNoticeHosts();
			});
			codeInput.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					verifyCode();
				}
			});
		}

		function boot() {
			attach();
			if (!emailInput) {
				return;
			}
			resumeSession(function (resumed) {
				if (resumed) {
					return;
				}
				if (cfg.trigger === 'auto' && currentEmail()) {
					checkEmail();
				}
			});
		}

		boot();

		return { attach: attach, findEmail: findEmail };
	}

	function bootAll() {
		var configs = window.wcveSettings;
		if (!configs) {
			return [];
		}
		if (!Array.isArray(configs)) {
			configs = [configs];
		}
		var instances = [];
		configs.forEach(function (cfg) {
			if (cfg && cfg.selectors && cfg.selectors.length) {
				instances.push(createInstance(cfg));
			}
		});
		return instances;
	}

	var instances = [];

	function onReady() {
		instances = bootAll();
		if (window.jQuery) {
			window.jQuery(document.body).on('updated_checkout updated_checkout_funnel', attachAll);
		}
		document.body.addEventListener('updated_checkout', attachAll);

		var attachTimer;
		new MutationObserver(function () {
			clearTimeout(attachTimer);
			attachTimer = setTimeout(function () {
				instances.forEach(function (instance) {
					if (instance.findEmail()) {
						instance.attach();
					}
				});
			}, 50);
		}).observe(document.body, { childList: true, subtree: true });
	}

	function attachAll() {
		instances.forEach(function (instance) {
			instance.attach();
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', onReady);
	} else {
		onReady();
	}
})();
