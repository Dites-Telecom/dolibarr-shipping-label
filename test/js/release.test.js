/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

const { test, beforeEach, afterEach } = require('node:test');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { check, build, readZip, verifyZip } = require('../../dev/release.js');

const ROOT = path.join(__dirname, '../..');
const DESCRIPTOR = 'core/modules/modShippingLabel.class.php';
const git = (...args) => execFileSync('git', args, { encoding: 'utf8', stdio: 'pipe' }).trim();
let directory;

function write(file, content) {
	fs.mkdirSync(path.dirname(file), { recursive: true });
	fs.writeFileSync(file, content);
}

function commit() {
	git('add', '--all');
	git('commit', '--quiet', '-m', 'Test');
}

/** Archive of the current commit, without the checks of build() */
function archive(prefix = 'shippinglabel/') {
	git('archive', '--format=zip', `--prefix=${prefix}`, '--output=test.zip', 'HEAD');
	return fs.readFileSync('test.zip');
}

// A disposable repository, with the real descriptor and the real exclusions
beforeEach(() => {
	directory = fs.mkdtempSync(path.join(os.tmpdir(), 'release-'));
	process.chdir(directory);
	git('init', '--quiet', '--initial-branch=main');
	for (const [key, value] of [['user.name', 'Test'], ['user.email', 'test@example.com'], ['commit.gpgsign', 'false'], ['tag.gpgsign', 'false'], ['core.autocrlf', 'false']]) {
		git('config', key, value);
	}
	const descriptor = fs.readFileSync(path.join(ROOT, DESCRIPTOR), 'utf8');
	write(DESCRIPTOR, descriptor.replace(/(\$this->version = ')[^']*/, '$11.0.1'));
	write('.gitattributes', fs.readFileSync(path.join(ROOT, '.gitattributes')));
	for (const file of ['README.md', 'README-fr.md', 'js/setup.js', 'dev/demo.php', 'test/js/a.test.js', 'openspec/config.yaml', '.github/workflows/release.yml', 'composer.json']) {
		write(file, 'test\n');
	}
	commit();
});

afterEach(() => {
	process.chdir(ROOT);
	fs.rmSync(directory, { recursive: true, force: true, maxRetries: 5 });
});

test('accepts a higher stable version', () => {
	for (const version of ['1.0.2', '1.10.0', '2.0.0', '10.0.0']) {
		check(version);
	}
});

test('refuses anything that is not X.Y.Z', () => {
	for (const version of ['v1.1.0', '1.1', '01.1.0', '1.1.0-rc.1', '1.1.0+5', '1.1.0\n', ' 1.1.0', '1.1.0.0', '', 'latest', '1.1.0; ls']) {
		assert.throws(() => check(version), /not a valid version/, JSON.stringify(version));
	}
});

test('without any tag, starts from the version of the module', () => {
	check('1.0.2');
	assert.throws(() => check('1.0.1'), /higher than the latest one, 1\.0\.1/);
	assert.throws(() => check('1.0.0'), /higher than the latest one, 1\.0\.1/);
});

test('compares numbers with the highest tag, and ignores other tags', () => {
	for (const tag of ['v1.2.0', 'v1.9.0', 'v1.3.0', 'v9.0.0-rc.1', 'version-2', '8.0.0']) {
		git('tag', tag);
	}
	check('1.10.0');
	assert.throws(() => check('1.9.0'), /latest one, 1\.9\.0/);
	assert.throws(() => check('1.8.9'), /latest one, 1\.9\.0/);
});

test('builds a release where the version is the same everywhere', () => {
	const before = fs.readFileSync(DESCRIPTOR, 'utf8');
	const start = git('rev-parse', 'HEAD');
	const file = build('1.1.0', 'dist');

	assert.equal(path.basename(file), 'module_shippinglabel-1.1.0.zip');
	assert.match(path.basename(file), /^(module[a-zA-Z0-9]*_|theme_|).*\-([0-9][0-9\.]*)(\s\(\d+\)\s)?\.zip$/i, 'Rule of Dolibarr, in admin/modules.php');
	assert.equal(fs.readFileSync('dist/version.txt', 'utf8').trim(), '1.1.0');
	assert.equal(git('rev-parse', 'v1.1.0^{commit}'), git('rev-parse', 'HEAD'));
	assert.equal(git('rev-parse', 'HEAD^'), start);
	assert.equal(git('diff', '--name-only', start, 'HEAD'), DESCRIPTOR);
	assert.equal(fs.readFileSync(DESCRIPTOR, 'utf8'), before.replace("version = '1.0.1'", "version = '1.1.0'"));

	const files = readZip(fs.readFileSync(file));
	assert.match(files.get(`shippinglabel/${DESCRIPTOR}`)(), /version = '1\.1\.0'/);
	assert.deepEqual([...files.keys()].filter((name) => !name.endsWith('/')).sort(), [
		'shippinglabel/README.md', 'shippinglabel/README-fr.md', `shippinglabel/${DESCRIPTOR}`, 'shippinglabel/js/setup.js',
	].sort());
});

test('creates no tag when the archive contains a development file', () => {
	write('tools/debug.php', 'test\n');
	commit();
	assert.throws(() => build('1.1.0', 'dist'), /Unexpected in the archive: tools/);
	assert.equal(git('tag'), '');
	assert.ok(!fs.existsSync('dist/version.txt'));
});

test('refuses to build with uncommitted changes', () => {
	write('README.md', 'changed\n');
	assert.throws(() => build('1.1.0', 'dist'), /working tree/);
});

test('refuses an archive that Dolibarr could not install', () => {
	verifyZip(archive(), '1.0.1');
	assert.throws(() => verifyZip(archive('dolibarr-shipping-label/'), '1.0.1'), /only contain the directory shippinglabel/);
	assert.throws(() => verifyZip(archive(), '1.1.0'), /contains version 1\.0\.1 instead of 1\.1\.0/);
	assert.throws(() => verifyZip(Buffer.from('Not Found'), '1.0.1'), /not a ZIP/);
	git('rm', '--quiet', DESCRIPTOR);
	git('commit', '--quiet', '-m', 'Test');
	assert.throws(() => verifyZip(archive(), '1.0.1'), /does not contain/);
});

test('the module can be released as it is', () => {
	process.chdir(ROOT);
	const zip = execFileSync('git', ['archive', '--format=zip', '--prefix=shippinglabel/', 'HEAD'], { maxBuffer: 1 << 28 });
	const version = /version = '([^']+)'/.exec(readZip(zip).get(`shippinglabel/${DESCRIPTOR}`)())[1];
	verifyZip(zip, version);
});

test('main and the tag are pushed together, or not at all', () => {
	const push = () => git('push', '--quiet', '--atomic', 'origin', 'HEAD:refs/heads/main', 'refs/tags/v1.1.0');
	const remote = path.join(directory, 'dist', 'remote.git');
	git('init', '--quiet', '--bare', '--initial-branch=main', remote);
	git('remote', 'add', 'origin', remote);
	git('push', '--quiet', 'origin', 'main');

	// Someone else pushes to main during the release
	git('clone', '--quiet', remote, 'dist/other');
	git('-C', 'dist/other', '-c', 'user.name=Other', '-c', 'user.email=other@example.com', 'commit', '--quiet', '--allow-empty', '-m', 'Other');
	git('-C', 'dist/other', 'push', '--quiet', 'origin', 'main');
	const other = git('-C', remote, 'rev-parse', 'main');

	build('1.1.0', 'dist');
	assert.throws(push);
	assert.equal(git('-C', remote, 'rev-parse', 'main'), other);
	assert.equal(git('-C', remote, 'tag'), '');

	git('-C', remote, 'update-ref', 'refs/heads/main', 'HEAD^', other);
	push();
	assert.equal(git('-C', remote, 'rev-parse', 'main'), git('rev-parse', 'HEAD'));
	assert.equal(git('-C', remote, 'tag'), 'v1.1.0');
});
