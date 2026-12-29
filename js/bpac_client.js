/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Client for the Brother b-PAC browser extension. This is the only file that talks to it.
 *
 * Requests go out as "bpac_send" events on document. Each reply is an event named after the method,
 * without any request id, so everything here runs one operation at a time.
 *
 * Errors carry a code and names (printer, template, field), never the text of the label.
 */
(function (root) {
	'use strict';

	const TIMEOUT_MS = 15000;
	const EXTENSION_WAIT_MS = 3000;
	const AUTO_CUT = 0x1;
	const NO_CUT = 0x10000000;
	const IMAGE_BMP = 4;

	class BpacError extends Error {
		constructor(code, params = []) {
			super(code);
			this.name = 'BpacError';
			this.code = code;
			this.params = params;
		}
	}

	const isInstalled = () => document.body.classList.contains('bpac-extension-installed');

	// The extension may flag the page after it has loaded.
	async function checkExtension() {
		const end = Date.now() + EXTENSION_WAIT_MS;
		while (!isInstalled()) {
			if (Date.now() >= end) throw new BpacError('NoExtension');
			await new Promise((resolve) => setTimeout(resolve, 100));
		}
	}

	function send(method, params = {}) {
		document.dispatchEvent(new CustomEvent('bpac_send', { detail: { method, ...params } }));
	}

	function call(method, params) {
		return new Promise((resolve, reject) => {
			const finish = () => {
				clearTimeout(timer);
				document.removeEventListener(method, onReply);
			};
			const onReply = (event) => {
				finish();
				const reply = event.detail || {};
				if (reply.connect === false) reject(new BpacError('NoComponent'));
				else resolve(reply);
			};
			const timer = setTimeout(() => {
				finish();
				reject(new BpacError('Timeout'));
			}, TIMEOUT_MS);
			document.addEventListener(method, onReply);
			send(method, params);
		});
	}

	async function must(method, params, code, codeParams) {
		const reply = await call(method, params);
		if (!reply.ret) throw new BpacError(code, codeParams);
		return reply;
	}

	let tail = Promise.resolve();
	function exclusive(operation) {
		const result = tail.then(operation);
		tail = result.catch(() => {});
		return result;
	}

	async function installedPrinters() {
		const { p } = await must('IDocument::GetPrinter', {}, 'NoComponent');
		const { printers } = await call('IPrinter::GetInstalledPrinters', { p });
		return { p, names: Array.from(printers || []) };
	}

	async function setText(template, name, text) {
		const { p } = await must('IDocument::GetObject', { name }, 'FieldMissing', [template, name]);
		send('IObject::SetText', { p, text }); // The extension never replies to setters
		const reply = await call('IObject::GetText', { p });
		const normalize = (s) => String(s ?? '').replace(/\r\n?/g, '\n').trimEnd();
		if (normalize(reply.text) !== normalize(text)) throw new BpacError('FieldNotFilled', [template, name]);
	}

	/** Lists the compatible printers installed on this computer. */
	function getPrinters() {
		return exclusive(async () => {
			await checkExtension();
			return (await installedPrinters()).names;
		});
	}

	/** Tells whether a printer is "online", "offline" or "missing" on this computer. */
	function getPrinterState(name) {
		return exclusive(async () => {
			await checkExtension();
			const { p, names } = await installedPrinters();
			if (!names.includes(name)) return 'missing';
			return (await call('IPrinter::IsPrinterOnline', { p, name })).ret ? 'online' : 'offline';
		});
	}

	/** Runs a function on an open template, then closes the template whatever happens. */
	async function withTemplate(template, operation) {
		await must('IDocument::Open', { filePath: template.url }, 'TemplateOpen', [template.name]);
		try {
			const result = await operation();
			await call('IDocument::Close').catch(() => {}); // The work is done: not worth an error
			return result;
		} catch (error) {
			if (error.code === 'Timeout') send('IDocument::Close'); // Do not wait another 15 seconds
			else await call('IDocument::Close').catch(() => {});
			throw error;
		}
	}

	async function fill(template, data) {
		for (const [name, text] of Object.entries(data)) await setText(template.name, name, text);
	}

	/**
	 * Checks everything, then prints unless "copies" is 0.
	 *
	 * @param {{template: {name: string, url: string}, printer: string, data: Object<string, string>,
	 *          copies: number, autoCut: boolean, onStep?: function(string): void}} job
	 */
	function run({ template, printer, data, copies, autoCut, onStep = () => {} }) {
		return exclusive(async () => {
			await checkExtension();
			onStep('extension');

			const { p: probe, names } = await installedPrinters();
			onStep('component');

			if (!names.includes(printer)) throw new BpacError('PrinterMissing', [printer]);
			if (!(await call('IPrinter::IsPrinterOnline', { p: probe, name: printer })).ret) {
				throw new BpacError('PrinterOffline', [printer]);
			}
			onStep('printer');

			await withTemplate(template, async () => {
				onStep('template');

				await must('IDocument::SetPrinter', { name: printer, fit: 0 }, 'PrinterMissing', [printer]);
				const { name: media } = await call('IDocument::GetMediaName');
				const { p } = await must('IDocument::GetPrinter', {}, 'NoComponent');
				const { mediaNames } = await call('IPrinter::GetSupportedMediaNames', { p });
				if (!media || !Array.from(mediaNames || []).includes(media)) {
					throw new BpacError('MediaUnsupported', [template.name, media || '?']);
				}
				onStep('media');

				await fill(template, data);
				onStep('fields');

				if (copies > 0) {
					await must('IDocument::StartPrint', { docName: template.name, option: autoCut ? AUTO_CUT : NO_CUT }, 'PrintFailed');
					try {
						await must('IDocument::PrintOut', { copyCount: copies, option: 0 }, 'PrintFailed');
					} catch (error) {
						if (error.code !== 'Timeout') await call('IDocument::EndPrint').catch(() => {});
						throw error;
					}
					await must('IDocument::EndPrint', {}, 'PrintFailed');
				}
			});
		});
	}

	const print = (job) => run(job);
	const check = (job) => run({ ...job, copies: 0 });

	/** Returns the image of a filled template as a Blob. Needs no printer. */
	function preview({ template, data, height = 200 }) {
		return exclusive(async () => {
			await checkExtension();
			return withTemplate(template, async () => {
				await fill(template, data);
				const { ret, image } = await call('IDocument::GetImageData', { type: IMAGE_BMP, width: 0, height });
				if (!ret || !image) throw new BpacError('PreviewFailed', [template.name]);
				// The extension sends base64 text split into lines, with or without a "data:" prefix.
				const bytes = atob(image.slice(image.indexOf(',') + 1));
				return new Blob([Uint8Array.from(bytes, (char) => char.charCodeAt(0))]);
			});
		});
	}

	/** Translates an error. "messages" maps codes to texts with {0} and {1} placeholders. */
	function describe(error, messages) {
		const text = messages[error && error.code] || messages.Unknown;
		return text.replace(/\{(\d)\}/g, (match, index) => (error.params || [])[index] ?? '');
	}

	const api = { getPrinters, getPrinterState, print, check, preview, describe, BpacError };
	if (typeof module !== 'undefined' && module.exports) module.exports = api;
	else root.ShippingLabelBpac = api;
})(typeof window !== 'undefined' ? window : globalThis);
