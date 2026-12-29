/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

const { test, beforeEach, mock } = require('node:test');
const assert = require('node:assert/strict');
const installFakeExtension = require('./fake_extension.js');

const ADDRESS = 'Société Exemple\nMme Hélène D\'Arçay\n59000 LILLE';
const TEMPLATE = { name: 'DK-22205', url: 'http://dolibarr.test/template.php/1/DK-22205.lbx' };
let Bpac;

beforeEach(() => {
	const classes = new Set();
	global.document = Object.assign(new EventTarget(), {
		body: { classList: { contains: (c) => classes.has(c), add: (c) => classes.add(c) } },
	});
	delete require.cache[require.resolve('../../js/bpac_client.js')];
	Bpac = require('../../js/bpac_client.js');
});

const job = (extra) => ({
	template: TEMPLATE, printer: 'Brother QL-700', data: { destinataire: ADDRESS, reference: 'SH2612-0042' },
	copies: 1, autoCut: true, ...extra,
});
const fails = (code, params) => (error) => {
	assert.equal(error.code, code);
	if (params) assert.deepEqual(error.params, params);
	assert.ok(!JSON.stringify([error.message, error.params]).includes('Exemple'), 'the address must not leak');
	return true;
};

test('prints the text with the chosen printer, copies and cut', async () => {
	const ext = installFakeExtension(document);
	await Bpac.print(job({ copies: 3 }));
	const request = (method) => ext.requests.find((r) => r.method === method);
	assert.equal(request('IDocument::Open').filePath, TEMPLATE.url);
	assert.equal(request('IDocument::SetPrinter').name, 'Brother QL-700');
	assert.equal(request('IDocument::StartPrint').option, 0x1);
	assert.equal(request('IDocument::PrintOut').copyCount, 3);
	assert.equal(ext.texts.destinataire, ADDRESS.replace(/\n/g, '\r\n'));
	assert.deepEqual(ext.calls.slice(-4), ['IDocument::StartPrint', 'IDocument::PrintOut', 'IDocument::EndPrint', 'IDocument::Close']);

	ext.requests.length = 0;
	await Bpac.print(job({ autoCut: false }));
	assert.equal(request('IDocument::StartPrint').option, 0x10000000);
});

for (const [name, options, code, params, extra] of [
	['b-PAC component missing', { connect: false }, 'NoComponent'],
	['printer missing', { printers: ['Brother QL-820NWB'] }, 'PrinterMissing', ['Brother QL-700']],
	['printer offline', { online: false }, 'PrinterOffline', ['Brother QL-700']],
	['template unreachable', { openFails: true }, 'TemplateOpen', ['DK-22205']],
	['roll unknown to the printer', { media: '102mm' }, 'MediaUnsupported', ['DK-22205', '102mm']],
	['field missing', { fields: ['destinataire'] }, 'FieldMissing', ['DK-22205', 'reference']],
]) {
	test(`refuses to print: ${name}`, async () => {
		const ext = installFakeExtension(document, options);
		await assert.rejects(Bpac.print(job(extra)), fails(code, params));
		assert.ok(!ext.calls.includes('IDocument::StartPrint'));
		if (ext.calls.includes('IDocument::Open') && !options.openFails) assert.equal(ext.calls.at(-1), 'IDocument::Close');
	});
}

test('reports a refused print and releases the printer', async () => {
	const ext = installFakeExtension(document, { printFails: true });
	await assert.rejects(Bpac.print(job()), fails('PrintFailed'));
	assert.deepEqual(ext.calls.slice(-2), ['IDocument::EndPrint', 'IDocument::Close']);
});

test('reports a missing extension', async () => {
	await assert.rejects(Bpac.getPrinters(), fails('NoExtension'));
});

test('gives up after 15 seconds without a reply, then works again', async () => {
	const ext = installFakeExtension(document, { silent: 'IDocument::PrintOut' });
	const started = new Promise((resolve) => document.addEventListener('bpac_send', (e) => e.detail.method === 'IDocument::PrintOut' && resolve()));
	const realSetTimeout = setTimeout;
	const timers = [];
	mock.method(global, 'setTimeout', (fn, ms) => (ms >= 15000 ? (timers.push({ fn, ms }), timers.length) : realSetTimeout(fn, ms)));
	try {
		const result = assert.rejects(Bpac.print(job()), fails('Timeout'));
		await started;
		assert.equal(timers.at(-1).ms, 15000);
		timers.at(-1).fn();
		await result;
	} finally {
		mock.restoreAll();
	}
	assert.equal(ext.calls.at(-1), 'IDocument::Close');
	ext.silent = null;
	await Bpac.print(job());
});

test('check goes through every step and never prints', async () => {
	const ext = installFakeExtension(document);
	const steps = [];
	await Bpac.check(job({ onStep: (step) => steps.push(step) }));
	assert.deepEqual(steps, ['extension', 'component', 'printer', 'template', 'media', 'fields']);
	assert.ok(!ext.calls.includes('IDocument::StartPrint'));
});

test('preview returns an image, needs no printer and never prints', async () => {
	const ext = installFakeExtension(document, { printers: [] });
	const image = await Bpac.preview({ template: TEMPLATE, data: { destinataire: ADDRESS, reference: 'X' } });
	assert.equal(Buffer.from(await image.arrayBuffer()).subarray(0, 6).toString(), 'GIF89a');
	assert.equal(image.size, 42);
	assert.ok(!ext.calls.includes('IDocument::StartPrint'));
});

test('reports the state of the printer', async () => {
	const ext = installFakeExtension(document);
	assert.equal(await Bpac.getPrinterState('Brother QL-700'), 'online');
	ext.online = false;
	assert.equal(await Bpac.getPrinterState('Brother QL-700'), 'offline');
	assert.equal(await Bpac.getPrinterState('Autre'), 'missing');
});

test('runs one operation at a time', async () => {
	const ext = installFakeExtension(document);
	await Promise.all([Bpac.print(job()), Bpac.print(job()), Bpac.getPrinters()]);
	const lifecycle = ext.calls.filter((c) => /::(Open|Close)$/.test(c));
	assert.deepEqual(lifecycle, ['IDocument::Open', 'IDocument::Close', 'IDocument::Open', 'IDocument::Close']);
});

test('writes nothing to the console', async () => {
	const spies = ['log', 'info', 'warn', 'error', 'debug'].map((name) => mock.method(console, name, () => {}));
	installFakeExtension(document, { printFails: true });
	await assert.rejects(Bpac.print(job()));
	const written = spies.reduce((n, spy) => n + spy.mock.callCount(), 0);
	mock.restoreAll();
	assert.equal(written, 0);
});

test('describes errors with the given texts', () => {
	const messages = { MediaUnsupported: '{0} / {1}', Unknown: 'inconnue' };
	assert.equal(Bpac.describe(new Bpac.BpacError('MediaUnsupported', ['A', 'B']), messages), 'A / B');
	assert.equal(Bpac.describe(new TypeError('x'), messages), 'inconnue');
});
