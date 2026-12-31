<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

if (!defined('DOL_DOCUMENT_ROOT')) {
	exit;	// Opened by its URL
}

require_once __DIR__.'/lbxfile.class.php';
require_once __DIR__.'/shippinglabeladdress.class.php';

/**
 * Checks a French address with the ControlAdresse API of La Poste.
 */
class ShippingLabelLaPoste
{
	const URL = 'https://api.laposte.fr/controladresse/v2/adresses';
	const TIMEOUT = 10;	// Seconds
	/** Number of addresses that La Poste returns at most, usually when it does not recognize the address */
	const MAX_RESULTS = 30;

	/** Words that La Poste does not understand, or that it writes in full */
	const ABBREVIATIONS = array(
		'BD' => 'BOULEVARD', 'BLD' => 'BOULEVARD', 'BVD' => 'BOULEVARD', 'BLVD' => 'BOULEVARD', 'BOUL' => 'BOULEVARD',
		'FG' => 'FAUBOURG', 'FBG' => 'FAUBOURG', 'ST' => 'SAINT', 'STE' => 'SAINTE',
		'BAT' => 'BATIMENT', 'BT' => 'BATIMENT', 'RES' => 'RESIDENCE', 'IMM' => 'IMMEUBLE', 'ENT' => 'ENTREE', 'ESC' => 'ESCALIER',
	);

	/** First words of a line that describes a building. Only these lines are sent with the street. */
	const BUILDINGS = array(
		'BATIMENT', 'RESIDENCE', 'IMMEUBLE', 'ENTREE', 'ESCALIER', 'TOUR', 'LOTISSEMENT', 'ZONE', 'ZA', 'ZI', 'ZAC',
	);

	/**
	 * @return bool True if an administrator has enabled the address check and saved a key
	 */
	public static function isAvailable()
	{
		return getDolGlobalInt('SHIPPINGLABEL_ADDRESS_CHECK') === 1 && getDolGlobalString('SHIPPINGLABEL_LAPOSTE_KEY') !== '';
	}

	/**
	 * Searches the addresses close to the one typed.
	 *
	 * @param string $address Address, on one or several lines
	 * @param string $zip     Zip code
	 * @param string $town    Town
	 * @return array<int,array{label:string,code:string}> Addresses, in the order of La Poste
	 * @throws ShippingLabelException If the address is not complete, or if La Poste does not answer
	 */
	public function search($address, $zip, $town)
	{
		$lines = self::getLines($address);
		$end = trim($zip.' '.$town);
		if (!$lines || $end === '') {
			throw new ShippingLabelException('ShippingLabelErrorVerifyIncomplete');
		}
		$street = ShippingLabelAddress::findStreet($lines);
		$sent = array();
		foreach ($lines as $i => $line) {
			$words = self::getWords($line);
			// The other lines do not help, and may name somebody.
			if ($i === $street || in_array($words[0] ?? '', self::BUILDINGS, true)) {
				$sent[$i === $street ? 1 : 0][] = implode(' ', $words);
			}
		}
		ksort($sent);	// The building comes before the street
		$query = implode(' ', array_merge(...$sent)).' '.implode(' ', self::getWords($end));

		$addresses = array();
		foreach ($this->call('?q='.rawurlencode(trim($query))) as $found) {
			if (!is_array($found) || !is_string($found['adresse'] ?? null) || !self::isCode($found['code'] ?? null)) {
				throw new ShippingLabelException('ShippingLabelErrorVerifyUnavailable');
			}
			$addresses[] = array('label' => $found['adresse'], 'code' => $found['code']);
		}
		return $addresses;
	}

	/**
	 * Builds the fields of the form from an address chosen among the ones of search().
	 *
	 * @param string $code    Code of the chosen address
	 * @param string $address Address typed in the form
	 * @return array{address:string,zipcode:string,town:string} Fields
	 * @throws ShippingLabelException If La Poste does not know this code any more, or does not answer
	 */
	public function choose($code, $address)
	{
		if (!self::isCode($code)) {
			throw new ShippingLabelException('ShippingLabelErrorRequest');
		}
		$found = $this->call('/'.rawurlencode($code));
		if (!$found) {
			throw new ShippingLabelException('ShippingLabelErrorVerifyExpired');
		}
		foreach (array('destinataire', 'codePostal', 'codeCedex', 'commune') as $name) {
			$found[$name] = is_string($found[$name] ?? null) ? trim($found[$name]) : '';
		}
		$block = $found['blocAdresse'] ?? null;
		if (!is_array($block) || array_filter($block, 'is_string') !== $block || $found['commune'] === '' || $found['codePostal'].$found['codeCedex'] === '') {
			throw new ShippingLabelException('ShippingLabelErrorVerifyUnavailable');
		}

		// Only this field keeps "BIS". It starts with the name of a company, if any, and ends with the zip code and the town.
		$block = self::getLines(implode("\n", array_slice($block, 0, -1)));
		if ($block && $found['destinataire'] !== '' && $block[0] === $found['destinataire']) {
			array_shift($block);
		}
		return array(
			'address' => implode("\n", self::merge(self::getLines($address), $block)),
			'zipcode' => $found['codeCedex'] !== '' ? $found['codeCedex'] : $found['codePostal'],
			'town' => $found['commune'],
		);
	}

	/**
	 * Puts the lines of La Poste in place of the street. A line typed by the user is only removed if La Poste says as much.
	 *
	 * @param string[] $typed Lines typed by the user
	 * @param string[] $block Lines of La Poste, without name nor town
	 * @return string[] Lines
	 */
	private static function merge($typed, $block)
	{
		if (!$block) {
			return $typed;
		}
		$street = ShippingLabelAddress::findStreet($typed);
		$others = $block;
		unset($others[ShippingLabelAddress::findStreet($block)]);
		$others = array_map(array(__CLASS__, 'getWords'), $others);

		$lines = array();
		foreach ($typed ? $typed : array('') as $i => $line) {
			if ($i === $street) {
				$lines = array_merge($lines, $block);
				continue;
			}
			$words = self::getWords($line);
			$known = false;
			foreach ($others as $other) {
				$known = $known || ($words && !array_diff($words, $other));
			}
			if (!$known) {
				$lines[] = $line;
			}
		}
		return $lines;
	}

	/**
	 * @param string $text Address
	 * @return string[] Its lines, without the blank ones
	 */
	private static function getLines($text)
	{
		return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: array()), 'strlen'));
	}

	/**
	 * @param string $line Line of an address
	 * @return string[] Its words in capitals, without accents, punctuation nor abbreviations
	 */
	private static function getWords($line)
	{
		$words = preg_split('/\s+/', trim(ShippingLabelContent::toPostalCapitals($line)), -1, PREG_SPLIT_NO_EMPTY);
		return array_map(static function ($word) {
			return self::ABBREVIATIONS[$word] ?? $word;
		}, $words ? $words : array());
	}

	/**
	 * @param mixed $code Value to check
	 * @return bool True if it can be the code of an address
	 */
	private static function isCode($code)
	{
		return is_string($code) && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $code) === 1;
	}

	/**
	 * @param string $path End of the URL
	 * @return array<mixed> Decoded reply
	 * @throws ShippingLabelException If La Poste refuses or does not answer
	 */
	private function call($path)
	{
		list($status, $body) = $this->request($path);
		$reply = $status === 200 ? json_decode($body, true) : null;
		if (is_array($reply)) {
			return $reply;
		}
		// Neither the address nor the key: only what went wrong.
		dol_syslog('shippinglabel: ControlAdresse failed, HTTP status '.$status, LOG_WARNING);
		if ($status === 401) {
			throw new ShippingLabelException('ShippingLabelErrorVerifyKey');
		}
		// La Poste does not document which of these it uses for the quota.
		throw new ShippingLabelException(in_array($status, array(403, 429), true) ? 'ShippingLabelErrorVerifyQuota' : 'ShippingLabelErrorVerifyUnavailable');
	}

	/**
	 * Calls La Poste. Not with getURLContent() of Dolibarr, which writes the URL and the key in the logs.
	 *
	 * @param string $path End of the URL
	 * @return array{0:int,1:string} HTTP status, 0 if there is no reply, and body
	 */
	protected function request($path)
	{
		$curl = curl_init(self::URL.$path);
		curl_setopt_array($curl, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT => self::TIMEOUT,
			CURLOPT_USERAGENT => 'Dolibarr',
			CURLOPT_HTTPHEADER => array('Accept: application/json', 'X-Okapi-Key: '.getDolGlobalString('SHIPPINGLABEL_LAPOSTE_KEY')),
		));
		if (getDolGlobalInt('MAIN_PROXY_USE')) {
			curl_setopt($curl, CURLOPT_PROXY, getDolGlobalString('MAIN_PROXY_HOST').':'.getDolGlobalInt('MAIN_PROXY_PORT'));
			if (getDolGlobalString('MAIN_PROXY_USER')) {
				curl_setopt($curl, CURLOPT_PROXYUSERPWD, getDolGlobalString('MAIN_PROXY_USER').':'.getDolGlobalString('MAIN_PROXY_PASS'));
			}
		}
		$body = curl_exec($curl);
		if ($body === false) {
			dol_syslog('shippinglabel: ControlAdresse cannot be reached, cURL error '.curl_errno($curl), LOG_WARNING);
			return array(0, '');
		}
		return array((int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), (string) $body);
	}
}
