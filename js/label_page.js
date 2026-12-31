/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/** Page of the Tools menu, see labels.php. */
jQuery(function ($) {
	'use strict';

	const MAX_LENGTH = 38; // La Poste
	const $page = $('#shippinglabel-page');
	if (!$page.length) return;

	const config = $page.data('config');
	const $warning = $('#shippinglabel-warning');
	const $socid = $('#socid');
	const $contact = $('#contactid');
	const $country = $('#selectcountry_id');
	const $state = $('#state_id');
	let loadedCountry = null;
	let french = false;
	let prefills = 0; // Ignores the reply of a selection that has changed since
	let prefillFailed = false;

	const form = window.ShippingLabelPrintForm(config, ({ ready }) => $('#shippinglabel-submit').prop('disabled', !ready), (template) => {
		const body = new FormData($page[0]);
		body.set('template', template);
		return form.request(config.labelUrl, { method: 'POST', body });
	});
	const value = (name) => String($page[0].elements[name].value || '').trim().replace(/\s+/g, ' ');
	const setValue = (name, text) => $($page[0].elements[name]).val(text);
	const address = (params) => form.request(`${config.addressUrl}?${new URLSearchParams(params)}`);
	const kind = () => $page.find('[name="kind"]:checked').val();

	/** Same punctuation as ShippingLabelContent, which decides the length in France. */
	function postal(text) {
		if (!french) return text;
		return text.replace(/œ/gi, 'oe').replace(/æ/gi, 'ae').replace(/[’‘]/g, "'").replace(/[–—]/g, '-')
			.replace(/(?<!\p{L})\p{L}(?:\.\p{L})+(?!\p{L})\.?/gu, (match) => `${match.replace(/\./g, '')} `)
			.replace(/(?!['/&-])\p{P}/gu, ' ').replace(/\s+/g, ' ').trim();
	}

	function showWarnings() {
		const civility = $('#civility_code').val();
		const title = civility && civility !== '-1' ? $('#civility_code option:selected').text().trim() : '';
		const name = kind() === 'company' ? { company: value('company'), recipient: value('recipient') }
			: { lastname: [title, value('firstname'), value('lastname')].filter(Boolean).join(' '), apartment: postal(value('apartment')) };
		const lines = {
			...name,
			building: postal(value('building')),
			street: postal(value('street')),
			place: postal(value('place')),
			town: postal(`${value('zipcode')} ${value('town')}`.trim()),
		};
		const texts = Object.keys(lines).filter((field) => [...lines[field]].length > MAX_LENGTH)
			.map((field) => config.messages.LineTooLong.replace('{0}', () => $(`label[for="${field}"]`).text()));
		if (prefillFailed) texts.unshift(config.messages.Prefill);
		$warning.empty().append(texts.map((text) => $('<div>').text(text))).toggle(!!texts.length);
	}

	function showKind() {
		$page.find('[data-kind]').each(function () { $(this).toggle(this.dataset.kind === kind()); });
		showWarnings();
	}

	/** Loads the states of the country. A state of another country is not in the new list, so it is cleared. */
	async function loadStates(selected) {
		const country = $country.val();
		if (country !== loadedCountry) {
			loadedCountry = country;
			$('#shippinglabel-state').hide();
			let reply;
			try {
				reply = await address({ country_id: country });
			} catch (error) {
				reply = { states: '', french: false }; // The state is optional
				if (country === loadedCountry) loadedCountry = null;
			}
			if (country !== $country.val()) return;
			selected = selected || $state.val();
			french = reply.french;
			$state.html(reply.states);
			$('#shippinglabel-state').toggle(!!reply.states);
		}
		if (selected !== undefined) {
			$state.val(selected);
			if ($state.val() === null) $state.val('0');
			$state.trigger('change.select2');
		}
		showWarnings();
	}

	async function prefill(contactId) {
		const current = ++prefills;
		const socid = Number($socid.val());
		if (!(socid > 0)) {
			$contact.empty().trigger('change.select2');
			return; // The fields are kept
		}
		let reply;
		try {
			reply = await address(contactId ? { socid, contactid: contactId } : { socid });
		} catch (error) {
			if (current === prefills) {
				prefillFailed = true;
				showWarnings();
			}
			return;
		}
		if (current !== prefills) return;
		prefillFailed = false;
		if (!contactId) $contact.html(reply.contacts || '').val('').trigger('change.select2');

		const { kind: newKind, state_id: state, country_id: country, civility_code: civility, ...texts } = reply.fields;
		$(`#kind_${newKind}`).prop('checked', true);
		Object.keys(texts).forEach((name) => setValue(name, texts[name]));
		$('#civility_code').val(civility).trigger('change.select2');
		if (Number(country) > 0) $country.val(country).trigger('change.select2');
		showKind();
		await loadStates(state);
		form.preview();
	}

	$socid.on('change', () => prefill());
	$contact.on('change', () => { if (Number($contact.val()) > 0) prefill($contact.val()); });
	$country.on('change', () => loadStates().then(form.preview));
	$page.on('input change', showWarnings);
	$page.on('change', '[name]:not([name^="shippinglabel_"])', form.preview);
	$page.find('[name="kind"]').on('change', showKind);
	$page.on('submit', (event) => {
		event.preventDefault();
		form.print();
	});

	showKind();
	loadStates();
	form.open();
});
