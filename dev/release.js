/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Prepares a release. Used by .github/workflows/release.yml, from the root of the repository.
 *
 *   node dev/release.js check 1.1.0         Checks the version
 *   node dev/release.js build 1.1.0 dist    Commits the version, creates the files to publish, then the tag. Pushes nothing.
 */

const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const zlib = require('node:zlib');

const MODULE = 'shippinglabel';
const DESCRIPTOR = 'core/modules/modShippingLabel.class.php';
// What the module is made of. Anything else must be left out of the archive with export-ignore, in .gitattributes.
const CONTENT = ['LICENSE', 'README.md', 'README-fr.md', 'admin', 'ajax', 'class', 'core', 'img', 'js', 'labels.php', 'langs', 'lib', 'public', 'templates'];

const git = (...args) => execFileSync('git', args, { encoding: 'utf8' }).trim();

/** Stable versions of semver.org only: Dolibarr refuses the file name of any other one. */
function parse(version) {
	const match = /^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/.exec(version);
	return match && match.slice(1).map(BigInt);
}

function compare(a, b) {
	const [left, right] = [parse(a), parse(b)];
	const i = left.findIndex((number, index) => number !== right[index]);
	return i < 0 ? 0 : (left[i] > right[i] ? 1 : -1);
}

/** Version declared by the descriptor, with the text around it. */
function readDescriptor(source) {
	const parts = source.split(/(\$this->version\s*=\s*')([^']*)(';)/);
	if (parts.length !== 5 || !parse(parts[2])) {
		throw new Error(`${DESCRIPTOR} must declare one version, such as $this->version = '1.0.0';`);
	}
	return { version: parts[2], replace: (version) => [parts[0], parts[1], version, parts[3], parts[4]].join('') };
}

/** Highest version among the descriptor and the tags. */
function currentVersion() {
	const tags = git('tag', '--list', 'v*').split(/\r?\n/).map((tag) => tag.slice(1)).filter(parse);
	return [readDescriptor(fs.readFileSync(DESCRIPTOR, 'utf8')).version, ...tags].sort(compare).pop();
}

function check(version) {
	if (!parse(version)) {
		throw new Error(`"${version}" is not a valid version. Expected X.Y.Z, such as 1.1.0: no "v", no pre-release, no leading zero.`);
	}
	const current = currentVersion();
	if (compare(version, current) <= 0) {
		throw new Error(`Version ${version} must be higher than the latest one, ${current}.`);
	}
}

/** Files of a ZIP archive, as a map of functions returning their content. */
function readZip(zip) {
	const end = zip.lastIndexOf(Buffer.from('PK\x05\x06', 'latin1'));
	if (end < 0) {
		throw new Error('The archive is not a ZIP file.');
	}
	const files = new Map();
	let at = zip.readUInt32LE(end + 16);
	for (let count = zip.readUInt16LE(end + 10); count > 0; count--) {
		const [method, size] = [zip.readUInt16LE(at + 10), zip.readUInt32LE(at + 20)];
		const [nameLength, extraLength, commentLength] = [28, 30, 32].map((offset) => zip.readUInt16LE(at + offset));
		const local = zip.readUInt32LE(at + 42);
		const name = zip.toString('utf8', at + 46, at + 46 + nameLength);
		files.set(name, () => {
			const start = local + 30 + zip.readUInt16LE(local + 26) + zip.readUInt16LE(local + 28);
			const data = zip.subarray(start, start + size);
			return (method === 0 ? data : zlib.inflateRawSync(data)).toString('utf8');
		});
		at += 46 + nameLength + extraLength + commentLength;
	}
	return files;
}

/** Checks that Dolibarr can install the archive, and that it only contains the module. */
function verifyZip(zip, version) {
	const files = readZip(zip);
	for (const name of files.keys()) {
		const [root, entry] = name.split('/');
		if (root !== MODULE) {
			throw new Error(`The archive must only contain the directory ${MODULE}, found: ${name}`);
		}
		if (entry && !CONTENT.includes(entry)) {
			throw new Error(`Unexpected in the archive: ${entry}. Exclude it in .gitattributes, or add it to CONTENT in dev/release.js.`);
		}
	}
	const descriptor = files.get(`${MODULE}/${DESCRIPTOR}`);
	if (!descriptor) {
		throw new Error(`The archive does not contain ${DESCRIPTOR}.`);
	}
	const found = readDescriptor(descriptor()).version;
	if (found !== version) {
		throw new Error(`The archive contains version ${found} instead of ${version}.`);
	}
}

function build(version, directory) {
	check(version);
	if (git('status', '--porcelain', '--untracked-files=no')) {
		throw new Error('Commit or undo the changes of the working tree first.');
	}
	fs.writeFileSync(DESCRIPTOR, readDescriptor(fs.readFileSync(DESCRIPTOR, 'utf8')).replace(version));
	git('commit', '--quiet', '-m', `Release ${version}`, '--', DESCRIPTOR);

	fs.mkdirSync(directory, { recursive: true });
	const file = path.join(directory, `module_${MODULE}-${version}.zip`);
	// Same line endings whatever the system
	git('-c', 'core.autocrlf=false', '-c', 'core.eol=lf', 'archive', '--format=zip', `--prefix=${MODULE}/`, `--output=${file}`, 'HEAD');
	verifyZip(fs.readFileSync(file), version);
	fs.writeFileSync(path.join(directory, 'version.txt'), `${version}\n`);
	git('tag', '-a', `v${version}`, '-m', `Version ${version}`);
	return file;
}

module.exports = { check, build, readZip, verifyZip };

if (require.main === module) {
	const [command, version, directory] = process.argv.slice(2);
	try {
		if (command === 'check' && version !== undefined) {
			check(version);
			console.log(`Version ${version} can be released.`);
		} else if (command === 'build' && version !== undefined && directory) {
			console.log(`Created ${build(version, directory)}`);
		} else {
			throw new Error('Usage: node dev/release.js check <version> | build <version> <directory>');
		}
	} catch (error) {
		console.error(`${process.env.GITHUB_ACTIONS ? '::error::' : ''}${error.message}`);
		process.exitCode = 1;
	}
}
