/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/** Print dialog. The element of class "shippinglabel-open" that opens it carries the address of its data and its question. */
jQuery(function ($) {
	'use strict';

	const $dialog = $('#shippinglabel-dialog');
	if (!$dialog.length) return;

	const config = $dialog.data('config');
	let url = '';

	const form = window.ShippingLabelPrintForm(config, ({ busy, ready }) => {
		const $buttons = $dialog.closest('.ui-dialog').find('.ui-dialog-buttonset button');
		if (!$buttons.length) return;
		$buttons.eq(0).button('option', 'disabled', !ready);
		$buttons.eq(1).button('option', 'disabled', busy);
	});

	async function print() {
		const sent = await form.print((template) => form.request(`${url}&template=${encodeURIComponent(template)}`));
		if (sent) $dialog.dialog('close');
	}

	$dialog.dialog({
		autoOpen: false,
		modal: true,
		resizable: false,
		closeOnEscape: false,
		width: $(window).width() < 640 ? '95%' : 600,
		buttons: [
			{ text: config.messages.Print, click: print },
			{ text: config.messages.Cancel, click: () => $dialog.dialog('close') },
		],
		beforeClose: () => !form.isBusy(),
		close: form.close,
	});

	// Delegated: a page can have many icons
	$(document).on('click', '.shippinglabel-open', function (event) {
		event.preventDefault();
		if (form.isBusy()) return;
		url = this.dataset.url;
		const name = $('<i>').text(this.dataset.name).html();
		$('#shippinglabel-confirm').html(this.dataset.confirm.replace('{0}', () => name));
		$dialog.dialog('open');
		form.open();
	});
});
