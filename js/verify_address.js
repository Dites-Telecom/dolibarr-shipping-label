/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/** Address check in the forms of a third party and of a contact. Only fills the form: Dolibarr saves it as usual. */
jQuery(function ($) {
	'use strict';

	const $block = $('#shippinglabel-verify');
	const $address = $('textarea#address');
	const $zipcode = $('#zipcode');
	const $town = $('#town');
	const $country = $('#selectcountry_id');
	if (!$block.length || !$address.length || !$zipcode.length || !$town.length || !$country.length) return;

	const { url, token, france, max, messages } = $block.data('config');
	const $message = $('#shippinglabel-verify-message');
	const $list = $('#shippinglabel-verify-list');
	let busy = false;

	function show(text, isError) {
		$message.text(text).toggleClass('error', !!isError);
	}

	async function request(fields) {
		let reply;
		try {
			const response = await fetch(url, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ token, address: $address.val(), ...fields }) });
			reply = await response.json();
			if (response.ok) return reply;
		} catch (error) {
			throw new Error(messages.Server);
		}
		throw new Error(reply.error || messages.Server);
	}

	/** Runs one request at a time. */
	async function run(task) {
		if (busy) return;
		busy = true;
		show(messages.Searching);
		try {
			await task();
		} catch (error) {
			show(error.message, true);
		}
		busy = false;
	}

	async function search() {
		$list.empty().hide();
		const { addresses } = await request({ zipcode: $zipcode.val(), town: $town.val() });
		$list.append(addresses.map(({ label, code }) => $('<li>').append($('<a href="#">').text(label).data('code', code)))).toggle(!!addresses.length);
		show(!addresses.length ? messages.None : (addresses.length >= max ? messages.Many : messages.Choose));
	}

	async function choose(code) {
		const { fields } = await request({ code });
		$address.val(fields.address);
		$zipcode.val(fields.zipcode);
		$town.val(fields.town);
		$list.empty().hide();
		show(messages.Filled);
		$address.trigger('focus');
	}

	const showBlock = () => $block.toggle(Number($country.val()) === france);

	$block.insertAfter($address);
	$('#shippinglabel-verify-open').on('click', (event) => {
		event.preventDefault();
		run(search);
	});
	$list.on('click', 'a', function (event) {
		event.preventDefault();
		run(() => choose($(this).data('code')));
	});
	$country.on('change', showBlock);
	showBlock();
});
