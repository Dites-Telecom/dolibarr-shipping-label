/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Print choices shared by the dialog and by the page of the Tools menu, see shippinglabel_print_rows() for the fields.
 *
 * @param {Object}   config    Result of shippinglabel_print_config()
 * @param {Function} onRefresh Called with { busy, ready } when the buttons have to be updated
 */
window.ShippingLabelPrintForm = function (config, onRefresh) {
	'use strict';

	const $ = window.jQuery;
	const Bpac = window.ShippingLabelBpac;
	const $printer = $('#shippinglabel_printer');
	const $template = $('#shippinglabel_template');
	const $copies = $('#shippinglabel_copies');
	const $message = $('#shippinglabel-message');
	let session = 0; // Ignores what an earlier search of the printers was still waiting for
	let busy = false;
	let status = { text: '', css: '' };

	const escape = (text) => $('<i>').text(text).html();
	const copiesAreValid = () => /^([1-9]|10)$/.test($copies.val());

	function refresh() {
		const valid = copiesAreValid();
		$printer.add($template).add($copies).prop('disabled', busy);
		const shown = valid ? status : { text: config.messages.Copies, css: 'error' };
		$message.text(shown.text).attr('class', shown.css).toggle(!!shown.text);
		onRefresh({ busy, ready: !busy && valid && !!$printer.val() && !!$template.val() });
	}

	function show(text, css) {
		status = { text, css: css || '' };
		refresh();
	}

	function setPrinters(names) {
		const selected = names.includes(config.printer) ? config.printer : '';
		$printer.empty();
		if (!selected) $printer.append(new Option('', ''));
		names.forEach((name) => $printer.append(new Option(name, name, false, name === selected)));
		$printer.val(selected).trigger('change');
	}

	/** Restores the settings of the module and searches the printers. */
	async function open() {
		const current = ++session;
		setPrinters([]);
		$template.val(config.template).trigger('change');
		$copies.val(config.copies);
		show(config.messages.Searching, 'opacitymedium');
		try {
			const names = await Bpac.getPrinters();
			if (current !== session) return;
			setPrinters(names);
			if (!names.length) show(config.messages.NoPrinter, 'error');
			else if (!names.includes(config.printer)) show(config.messages.DefaultPrinterMissing.replace('{0}', () => config.printer), 'warning');
			else show('');
		} catch (error) {
			if (current === session) show(Bpac.describe(error, config.messages), 'error');
		}
	}

	/** Reads a JSON reply of the module. Throws an error whose message can be shown. */
	async function request(url, options) {
		let reply;
		try {
			const response = await fetch(url, { credentials: 'same-origin', ...options });
			reply = await response.json();
			if (response.ok) return reply;
		} catch (error) {
			throw new Error(config.messages.Server);
		}
		throw new Error(reply.error || config.messages.Server);
	}

	/**
	 * @param {Function} getLabel Receives the name of the template, returns a promise of the text of the label
	 * @returns {Promise<boolean>} True if the label was sent. The failures are shown.
	 */
	async function print(getLabel) {
		if (busy || !copiesAreValid() || !$printer.val() || !$template.val()) return false;
		busy = true;
		const printer = $printer.val();
		const name = $template.val();
		const copies = Number($copies.val());
		show(config.messages.Printing, 'opacitymedium');
		try {
			const data = await getLabel(name);
			await Bpac.print({
				template: { name, url: new URL(config.templates[name], window.location.href).href },
				printer, data, copies, autoCut: config.autoCut,
			});
			busy = false;
			show('');
			$.jnotify(escape(config.messages.Sent.replace('{0}', () => printer).replace('{1}', () => name)), 'mesgs');
			return true;
		} catch (error) {
			busy = false;
			show(error instanceof Bpac.BpacError ? Bpac.describe(error, config.messages) : error.message, 'error');
			return false;
		}
	}

	$printer.add($template).on('change', refresh);
	$copies.on('input change', refresh);

	return { open, print, request, isBusy: () => busy, close: () => { session++; } };
};
