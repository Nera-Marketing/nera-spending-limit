/**
 * Nera Spending Limit — add to cart.
 * Exposes window.NeraSpendLimit.confirm({ title, message, ok, cancel }) → Promise<boolean>,
 * which the theme's purchase card calls when the server says the basket would go over the
 * customer's limit. Uses the same dialog look as the checkout confirmation.
 */
(function () {
	'use strict';

	var dlg = null;

	function build() {
		if (dlg) {
			return dlg;
		}
		dlg = document.createElement('dialog');
		dlg.id = 'nera-sl-cart-confirm';
		dlg.className = 'nera-sl-dialog';
		dlg.innerHTML =
			'<div class="nera-sl-dialog-inner">' +
			'<div class="nera-sl-dialog-head">' +
			'<span class="nera-sl-dialog-badge is-warning"><span class="material-symbols-outlined">account_balance_wallet</span></span>' +
			'<h4 class="nera-sl-dialog-title nera-sl-ca-title"></h4>' +
			'</div>' +
			'<div class="nera-sl-dialog-body"><p class="nera-sl-ca-body"></p></div>' +
			'<div class="nera-sl-dialog-actions">' +
			'<button type="button" class="nera-sl-btn nera-sl-btn-ghost nera-sl-ca-cancel"></button>' +
			'<button type="button" class="nera-sl-btn nera-sl-btn-primary nera-sl-ca-ok"></button>' +
			'</div>' +
			'</div>';
		document.body.appendChild(dlg);
		return dlg;
	}

	function confirmOverLimit(opts) {
		opts = opts || {};
		return new Promise(function (resolve) {
			var d = build();
			var cancel = d.querySelector('.nera-sl-ca-cancel');
			var ok = d.querySelector('.nera-sl-ca-ok');
			d.querySelector('.nera-sl-ca-title').textContent = opts.title || 'You are over your spending limit';
			d.querySelector('.nera-sl-ca-body').textContent = opts.message || '';
			cancel.textContent = opts.cancel || 'Cancel';
			ok.textContent = opts.ok || 'Continue anyway';

			function done(answer) {
				cancel.removeEventListener('click', onCancel);
				ok.removeEventListener('click', onOk);
				d.removeEventListener('cancel', onCancel);
				if (d.open) {
					d.close();
				}
				resolve(answer);
			}
			function onCancel() {
				done(false);
			}
			function onOk() {
				done(true);
			}
			cancel.addEventListener('click', onCancel);
			ok.addEventListener('click', onOk);
			d.addEventListener('cancel', onCancel);

			if (typeof d.showModal === 'function') {
				d.showModal();
			} else {
				done(window.confirm((opts.title || '') + '\n\n' + (opts.message || '')));
			}
		});
	}

	window.NeraSpendLimit = window.NeraSpendLimit || {};
	window.NeraSpendLimit.confirm = confirmOverLimit;
})();
