/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Print choices and preview shared by the dialog and by the page of the Tools menu, see shippinglabel_print_rows()
 * and shippinglabel_print_preview() for the fields.
 *
 * @param {Object}   config    Result of shippinglabel_print_config()
 * @param {Function} onRefresh Called with { busy, ready } when the buttons have to be updated
 * @param {Function} getLabel  Receives the name of the template, returns a promise of the text of the label
 */
window.ShippingLabelPrintForm = function (config, onRefresh, getLabel) {
	'use strict';

	const $ = window.jQuery;
	const Bpac = window.ShippingLabelBpac;
	const Rolls = window.ShippingLabelRolls;
	const $printer = $('#shippinglabel_printer');
	const $template = $('#shippinglabel_template');
	const $copies = $('#shippinglabel_copies');
	const $message = $('#shippinglabel-message');
	const $roll = $('#shippinglabel-roll');
	const $readRoll = $('#shippinglabel-read-roll');
	const $label = $('#shippinglabel-label');
	const $labelContent = $('#shippinglabel-label-content');
	let session = 0; // Ignores what an earlier search of the printers was still waiting for
	let readings = 0; // The same for the rolls
	let previews = 0; // The same for the previews
	let busy = false;
	let status = { text: '', css: '' };
	let roll = null; // Number of the loaded roll, 0 if there is none, null until it is read

	const escape = (text) => $('<i>').text(text).html();
	const fill = (text, ...params) => text.replace(/\{(\d)\}/g, (match, index) => params[index]);
	const describe = (error) => (error instanceof Bpac.BpacError ? Bpac.describe(error, config.messages) : error.message);
	const copiesAreValid = () => /^([1-9]|10)$/.test($copies.val());
	const templateName = () => $template[0].value; // jQuery ignores a disabled option
	const rollName = (format) => (config.rolls[format] ? config.rolls[format].name : fill(config.messages.RollOther, format));
	const matchRoll = (name) => Rolls.match(config.rolls, roll, config.formats[name]);
	const job = (name) => ({ name, format: config.formats[name], url: new URL(config.templates[name], window.location.href).href });

	/** Tells why the loaded roll prevents from printing. */
	function rollProblem() {
		const name = templateName();
		if (roll === null) return '';
		if (!roll) return fill(config.messages.NoRoll, $printer.val());
		if (name) return matchRoll(name) === 'different' ? fill(config.messages.RollMismatch, name, rollName(config.formats[name]), rollName(roll)) : '';
		return config.enabled.every((other) => matchRoll(other) === 'different') ? fill(config.messages.NoTemplateForRoll, rollName(roll)) : '';
	}

	function refresh() {
		const valid = copiesAreValid();
		const problem = rollProblem();
		$printer.add($template).add($copies).prop('disabled', busy);
		let shown = status;
		if (!valid) shown = { text: config.messages.Copies, css: 'error' };
		else if (!status.text && problem) shown = { text: problem, css: 'error' };
		$message.text(shown.text).attr('class', shown.css).toggle(!!shown.text);
		$readRoll.toggle(!!$printer.val() && !busy);
		onRefresh({ busy, ready: !busy && valid && !!$printer.val() && !!templateName() && roll !== null && !problem });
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

	/** Shows the roll, and disables the templates made for another one. */
	function setRoll(format, text) {
		roll = format;
		$roll.text(text);
		$template.find('option').each(function () { this.disabled = !!this.value && matchRoll(this.value) === 'different'; });
	}

	/** Keeps the choice of the user when the roll is the same as before. */
	function applyRoll(format, before) {
		setRoll(format, fill(config.messages.Roll, format ? rollName(format) : config.messages.RollNone));
		if (config.byRoll && format !== before) $template.val(Rolls.choose(config, format));
		$template.trigger('change');
	}

	/** @param {?number} before Number of the roll known so far, null to choose the template again in any case */
	async function readRoll(before) {
		const current = ++readings;
		const name = $printer.val();
		setRoll(null, name ? config.messages.RollReading : '');
		if (config.byRoll && before === null) $template.val('').trigger('change');
		refresh();
		if (!name) return;
		try {
			const format = await Bpac.getRoll(name);
			if (current === readings) applyRoll(format, before);
		} catch (error) {
			if (current !== readings) return;
			setRoll(null, '');
			show(describe(error), 'error');
		}
	}

	/** Restores the settings of the module and searches the printers. */
	async function open() {
		const current = ++session;
		$label.prop('open', false);
		setPrinters([]);
		$template.val(config.byRoll ? '' : config.template).trigger('change');
		$copies.val(config.copies);
		show(config.messages.Searching, 'opacitymedium');
		try {
			const names = await Bpac.getPrinters();
			if (current !== session) return;
			show('');
			setPrinters(names);
			if (!names.length) show(config.messages.NoPrinter, 'error');
			else if (!names.includes(config.printer)) show(fill(config.messages.DefaultPrinterMissing, config.printer), 'warning');
		} catch (error) {
			if (current === session) show(describe(error), 'error');
		}
	}

	/** Forgets the label: the next one may be for somebody else. */
	function close() {
		session++;
		readings++;
		previews++;
		$label.prop('open', false);
		$labelContent.empty();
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

	/** Draws the label again if its section is open. */
	async function preview() {
		const current = ++previews;
		const name = templateName();
		$labelContent.empty();
		if (!$label.prop('open')) return;
		$labelContent.text(name ? config.messages.PreviewLoading : config.messages.ChooseTemplate);
		if (!name) return;
		try {
			const data = await getLabel(name);
			if (current !== previews) return;
			const canvas = await Bpac.draw({ template: job(name), data });
			if (current === previews) $labelContent.empty().append(canvas);
		} catch (error) {
			if (current === previews) $labelContent.empty().append($('<div class="error">').text(describe(error)));
		}
	}

	/** @returns {Promise<boolean>} True if the label was sent. The failures are shown. */
	async function print() {
		const printer = $printer.val();
		const name = templateName();
		if (busy || !copiesAreValid() || !printer || !name || roll === null || rollProblem()) return false;
		busy = true;
		const copies = Number($copies.val());
		show(config.messages.Printing, 'opacitymedium');
		try {
			const data = await getLabel(name);
			await Bpac.print({ template: job(name), printer, data, rolls: config.rolls, copies, autoCut: config.autoCut });
			busy = false;
			show('');
			$.jnotify(escape(fill(config.messages.Sent, printer, name)), 'mesgs');
			return true;
		} catch (error) {
			busy = false;
			if (error.roll !== undefined) applyRoll(error.roll, roll); // It has changed since it was read
			show(describe(error), 'error');
			return false;
		}
	}

	if (config.byRoll) $template.prepend(new Option('', ''));
	$printer.on('change', () => {
		if ($printer.val()) status = { text: '', css: '' };
		readRoll(null);
	});
	$template.on('change', () => {
		if (roll !== null) status = { text: '', css: '' };
		refresh();
		preview();
	});
	$copies.on('input change', refresh);
	$readRoll.on('click', (event) => {
		event.preventDefault();
		status = { text: '', css: '' };
		readRoll(roll);
	});
	$label.on('toggle', preview);

	return { open, print, preview, request, isBusy: () => busy, close };
};
