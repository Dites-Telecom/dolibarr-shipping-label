/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Stands in for the Brother b-PAC extension, in Node.js tests as well as in a browser console.
 *
 * Options: printers, online, mediaNames, media, fields, connect, openFails, printFails,
 * rolls (number of the format in each printer, 259 if not given), silent (method that never replies). "calls" records the methods received.
 */
function installFakeExtension(doc, options = {}) {
	const state = {
		printers: ['Brother QL-700'], online: true, mediaNames: ['62mm', '38mm x 90mm'], media: '62mm',
		fields: ['destinataire', 'reference'], connect: true, openFails: false, printFails: false, silent: null, rolls: {}, printer: '',
		calls: [], requests: [], texts: {}, ...options,
	};
	const replies = {
		'IDocument::GetPrinter': () => ({ ret: true, p: 1 }),
		'IPrinter::GetInstalledPrinters': () => ({ ret: true, printers: state.printers }),
		'IPrinter::IsPrinterOnline': () => ({ ret: state.online }),
		'IDocument::Open': () => ({ ret: !state.openFails }),
		'IDocument::SetPrinter': ({ name }) => { state.printer = name; return { ret: state.printers.includes(name) }; },
		'IPrinter::GetMediaId': () => ({ ret: true, id: state.rolls[state.printer] ?? 259 }),
		'IDocument::GetMediaName': () => ({ ret: true, name: state.media }),
		'IPrinter::GetSupportedMediaNames': () => ({ ret: true, mediaNames: state.mediaNames }),
		'IDocument::GetObject': ({ name }) => ({ ret: state.fields.includes(name), p: state.fields.indexOf(name) + 10 }),
		'IObject::SetText': ({ p, text }) => { state.texts[state.fields[p - 10]] = text.replace(/\n/g, '\r\n'); return null; },
		'IObject::GetText': ({ p }) => ({ ret: true, text: state.texts[state.fields[p - 10]] }),
		'IDocument::GetImageData': () => ({ ret: true, image: 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAA\r\nLAAAAAABAAEAAAIBRAA7\r\n' }),
		'IDocument::StartPrint': () => ({ ret: true }),
		'IDocument::PrintOut': () => ({ ret: !state.printFails }),
		'IDocument::EndPrint': () => ({ ret: true }),
		'IDocument::Close': () => ({ ret: true }),
	};
	doc.addEventListener('bpac_send', (event) => {
		const { method } = event.detail;
		state.calls.push(method);
		state.requests.push(event.detail);
		if (method === state.silent) return;
		const reply = replies[method](event.detail);
		if (reply === null) return;
		setTimeout(() => doc.dispatchEvent(new CustomEvent(method, { detail: { connect: state.connect, ...reply } })), 1);
	});
	doc.body.classList.add('bpac-extension-installed');
	return state;
}

if (typeof module !== 'undefined' && module.exports) module.exports = installFakeExtension;
