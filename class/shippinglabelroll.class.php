<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Rolls of the Brother QL label printers.
 *
 * A template and the driver name a roll by a "format" number. Several formats share a roll: "62mm x 2" is a
 * label of 121 mm, printed as two strips of the 62 mm tape. The number of the plain format identifies the roll.
 */
class ShippingLabelRoll
{
	/** Width in mm of the continuous tapes */
	const TAPES = array(257 => 12, 258 => 29, 264 => 38, 262 => 50, 261 => 54, 259 => 62);
	/** Width and height in mm of the die-cut labels */
	const LABELS = array(
		269 => array(17, 54), 270 => array(17, 87), 370 => array(23, 23), 358 => array(29, 42), 271 => array(29, 90), 272 => array(38, 90),
		367 => array(39, 48), 374 => array(52, 29), 383 => array(60, 86), 274 => array(62, 29), 275 => array(62, 100),
	);
	/** Diameter in mm of the round labels */
	const ROUNDS = array(362 => 12, 363 => 24, 273 => 58);
	/** Wide labels printed as 2, 3 or 4 strips, and their tape */
	const SPLITS = array(
		277 => 257, 283 => 257, 289 => 257, 278 => 258, 284 => 258, 290 => 258, 296 => 264, 300 => 264, 304 => 264,
		282 => 262, 288 => 262, 294 => 262, 281 => 261, 287 => 261, 293 => 261, 279 => 259, 285 => 259, 291 => 259,
	);

	/**
	 * @param int $format Number of a format
	 * @return int Number of its roll. An unknown format is its own roll.
	 */
	public static function getId($format)
	{
		return self::SPLITS[$format] ?? $format;
	}

	/**
	 * @param int       $format Number of a format
	 * @param Translate $langs  Translations
	 * @return string Name of its roll such as "62 mm continuous" as plain text, or '' if the format is unknown
	 */
	public static function getName($format, $langs)
	{
		$id = self::getId($format);
		if (isset(self::TAPES[$id])) {
			return $langs->transnoentities('ShippingLabelRollTape', (string) self::TAPES[$id]);
		}
		if (isset(self::ROUNDS[$id])) {
			return $langs->transnoentities('ShippingLabelRollRound', (string) self::ROUNDS[$id]);
		}
		return isset(self::LABELS[$id]) ? implode(' × ', self::LABELS[$id]).' mm' : '';
	}

	/**
	 * @param Translate $langs Translations
	 * @return array<int,array{id:int,name:string}> Roll of each known format
	 */
	public static function getAll($langs)
	{
		$rolls = array();
		foreach (array_keys(self::TAPES + self::LABELS + self::ROUNDS + self::SPLITS) as $format) {
			$rolls[$format] = array('id' => self::getId($format), 'name' => self::getName($format, $langs));
		}
		return $rolls;
	}
}
