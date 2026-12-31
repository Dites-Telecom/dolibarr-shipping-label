/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Rules between templates and rolls. "config" is the result of shippinglabel_roll_config().
 * A roll is known by the number of its format, 0 when the label printer is off or empty.
 */
(function (root) {
	'use strict';

	const idOf = (rolls, format) => ((rolls || {})[format] || { id: format }).id;

	/**
	 * Compares the loaded roll with the one of a template.
	 *
	 * @returns {string} "none" (no roll), "same", "different", or "unknown" if the module does not know one of them
	 */
	function match(rolls, loaded, expected) {
		if (!loaded) return 'none';
		if (!expected) return 'unknown';
		if (idOf(rolls, loaded) === idOf(rolls, expected)) return 'same';
		return (rolls || {})[loaded] && (rolls || {})[expected] ? 'different' : 'unknown';
	}

	/** Returns the name of the template to select at first, or '' to let the user choose. */
	function choose(config, loaded) {
		if (!config.byRoll) return config.template;
		const fitting = config.enabled.filter((name) => match(config.rolls, loaded, config.formats[name]) === 'same');
		const preferred = config.rollDefaults[idOf(config.rolls, loaded)];
		if (fitting.includes(preferred)) return preferred;
		return fitting.length === 1 ? fitting[0] : '';
	}

	const api = { match, choose };
	if (typeof module !== 'undefined' && module.exports) module.exports = api;
	else root.ShippingLabelRolls = api;
})(typeof window !== 'undefined' ? window : globalThis);
