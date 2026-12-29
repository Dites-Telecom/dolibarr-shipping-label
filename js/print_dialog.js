/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/** Print dialog of the shipment card. Settings come from the data-config attribute of the dialog. */
jQuery(function ($) {
	'use strict';

	const Bpac = window.ShippingLabelBpac;
	const $dialog = $('#shippinglabel-dialog');
	if (!$dialog.length) return;

	const config = $dialog.data('config');
	const $printer = $('#shippinglabel_printer');
	const $template = $('#shippinglabel_template');
	const $message = $('#shippinglabel-message');
	let session = 0; // Ignores what an earlier opening of the dialog was still waiting for
	let busy = false;

	const escape = (text) => $('<i>').text(text).html();
	const show = (text, css) => $message.text(text).attr('class', css || '').toggle(!!text);
	const buttons = () => $dialog.closest('.ui-dialog').find('.ui-dialog-buttonset button');

	function refresh() {
		$printer.add($template).prop('disabled', busy);
		buttons().eq(0).button('option', 'disabled', busy || !$printer.val() || !$template.val());
		buttons().eq(1).button('option', 'disabled', busy);
	}

	function setPrinters(names) {
		const selected = names.includes(config.printer) ? config.printer : '';
		$printer.empty();
		if (!selected) $printer.append(new Option('', ''));
		names.forEach((name) => $printer.append(new Option(name, name, false, name === selected)));
		$printer.val(selected).trigger('change');
	}

	async function open() {
		const current = ++session;
		setPrinters([]);
		$template.val(config.template).trigger('change');
		show(config.messages.Searching, 'opacitymedium');
		$dialog.dialog('open');
		refresh();
		try {
			const names = await Bpac.getPrinters();
			if (current !== session) return;
			setPrinters(names);
			if (!names.length) show(config.messages.NoPrinter, 'error');
			else if (!names.includes(config.printer)) show(config.messages.DefaultPrinterMissing.replace('{0}', config.printer), 'warning');
			else show('');
		} catch (error) {
			if (current === session) show(Bpac.describe(error, config.messages), 'error');
		}
		refresh();
	}

	async function fetchLabel(template) {
		let reply;
		try {
			const response = await fetch(`${config.dataUrl}&template=${encodeURIComponent(template)}`, { credentials: 'same-origin' });
			reply = await response.json();
			if (response.ok) return reply;
		} catch (error) {
			throw new Error(config.messages.Server);
		}
		throw new Error(reply.error || config.messages.Server);
	}

	async function print() {
		if (busy) return;
		busy = true;
		const printer = $printer.val();
		const name = $template.val();
		show(config.messages.Printing, 'opacitymedium');
		refresh();
		try {
			const data = await fetchLabel(name);
			await Bpac.print({
				template: { name, url: new URL(config.templates[name], window.location.href).href },
				printer, data, copies: config.copies, autoCut: config.autoCut,
			});
			busy = false;
			$dialog.dialog('close');
			$.jnotify(escape(config.messages.Sent.replace('{0}', printer).replace('{1}', name)), 'mesgs');
		} catch (error) {
			busy = false;
			show(error instanceof Bpac.BpacError ? Bpac.describe(error, config.messages) : error.message, 'error');
			refresh();
		}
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
		beforeClose: () => !busy,
		close: () => { session++; },
	});
	$printer.add($template).on('change', refresh);
	$('#shippinglabel-open').on('click', (event) => {
		event.preventDefault();
		open();
	});
});
