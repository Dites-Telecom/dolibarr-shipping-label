/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/** b-PAC features of the setup page. Every setting can be saved without them. */
jQuery(function ($) {
	'use strict';

	const Bpac = window.ShippingLabelBpac;
	const config = $('#shippinglabel-setup').data('config');
	if (!config) return;

	const messages = config.messages;
	const describe = (error) => Bpac.describe(error, messages);
	const Rolls = window.ShippingLabelRolls;
	const template = (name) => ({ name, format: config.formats[name], url: new URL(config.templates[name], window.location.href).href });
	const escape = (text) => $('<i>').text(text).html();
	const $state = $('#shippinglabel-state');

	// Printers and state, as seen from this computer.
	(async () => {
		try {
			const names = await Bpac.getPrinters();
			$('#shippinglabel-printers').append(names.map((name) => new Option(name, name)));
			$('#shippinglabel-detected').text(names.length ? messages.Detected.replace('{0}', names.join(', ')) : messages.NoPrinter);
			const state = await Bpac.getPrinterState(config.printer);
			const css = { online: 'badge-status4', offline: 'badge-status1', missing: 'badge-status8' }[state];
			$state.empty().append($('<span class="badge badge-status">').addClass(css).text(messages[state]));
		} catch (error) {
			$state.text(messages.NotChecked);
			$('#shippinglabel-unavailable').text(`${messages.Unavailable} ${describe(error)}`).show();
		}
	})();

	/** Runs an action with its button disabled, and reports the result. */
	function onClick(selector, action) {
		$(document).on('click', selector, async function (event) {
			event.preventDefault();
			const $button = $(this);
			if ($button.data('busy')) return;
			$button.data('busy', true).addClass('opacitymedium');
			try {
				await action($button.data('template'));
			} catch (error) {
				$.jnotify(escape(describe(error)), 'error', true);
			}
			$button.data('busy', false).removeClass('opacitymedium');
		});
	}

	onClick('.shippinglabel-preview', async (name) => {
		const canvas = await Bpac.draw({ template: template(name), data: config.sample });
		$('<div>').append(canvas)
			.dialog({ title: name, modal: true, width: 'auto', close() { $(this).dialog('destroy').remove(); } });
	});

	onClick('.shippinglabel-test', async (name) => {
		await Bpac.print({
			template: template(name), printer: config.printer, data: config.sample, rolls: config.rolls,
			copies: 1, autoCut: config.autoCut,
		});
		$.jnotify(escape(messages.Sent.replace('{0}', config.printer).replace('{1}', name)), 'mesgs');
	});

	onClick('#shippinglabel-check', async () => {
		const steps = ['extension', 'component', 'printer', 'template', 'media', 'fields'];
		const $list = $('#shippinglabel-steps').empty();
		const add = (step, icon, detail) => $list.append(
			$('<li>').attr('data-step', step).text(`${icon} ${messages[`step_${step}`]}${detail ? ` : ${detail}` : ''}`));
		let done = 0;
		// Same template as in the print dialog. A failure is reported by the steps below.
		const name = (config.byRoll && Rolls.choose(config, await Bpac.getRoll(config.printer).catch(() => 0))) || config.template;
		try {
			await Bpac.check({
				template: template(name), printer: config.printer, data: config.sample, rolls: config.rolls,
				autoCut: config.autoCut,
				onStep(step) { add(step, '✔', step === 'template' ? `${messages.Ok} (${name})` : messages.Ok); done++; },
			});
		} catch (error) {
			add(steps[done], '✖', describe(error));
			steps.slice(done + 1).forEach((step) => add(step, '–', messages.NotChecked));
		}
	});

	// Uploading a file named like an existing template asks for a confirmation first.
	$('#shippinglabel-upload').on('submit', function (event) {
		const form = this;
		const file = form.elements.templatefile.files[0];
		const name = file ? file.name.replace(/\.lbx$/i, '') : '';
		const existing = Object.keys(config.templates).find((n) => n.toLowerCase() === name.toLowerCase());
		if (!existing || form.elements.replace.value === '1') return;
		event.preventDefault();
		$('<div>').text(messages.ConfirmReplace.replace('{0}', existing)).dialog({
			title: messages.Replace, modal: true, width: 500,
			buttons: [
				{ text: messages.Replace, click() { form.elements.replace.value = '1'; form.submit(); } },
				{ text: messages.Cancel, click() { $(this).dialog('close'); } },
			],
			close() { $(this).dialog('destroy').remove(); },
		});
	});
});
