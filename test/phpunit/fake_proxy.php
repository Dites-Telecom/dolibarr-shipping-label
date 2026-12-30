<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * HTTP proxy that answers in place of the Internet, because Dolibarr refuses to look for updates on a local address.
 * /version/X answers X, anything else answers as GitHub does for a missing file. Prints its port.
 */

if (PHP_SAPI !== 'cli') {
	exit;	// Opened by its URL, on a server that received a copy of the repository
}

$server = stream_socket_server('tcp://127.0.0.1:0');
echo substr(strrchr(stream_socket_get_name($server, false), ':'), 1)."\n";

while ($client = stream_socket_accept($server, 60)) {
	do {
		$request = '';
		while (($line = fgets($client)) !== false && rtrim($line) !== '') {
			$request .= $line;
		}
		$tunnel = strpos($request, 'CONNECT ') === 0;
		if ($tunnel) {
			fwrite($client, "HTTP/1.1 200 Connection established\r\n\r\n");
		}
	} while ($tunnel);
	$found = preg_match('~^GET \S*/version/(\S+)~', $request, $match);
	$body = $found ? $match[1]."\n" : 'Not Found';
	fwrite($client, 'HTTP/1.1 '.($found ? '200 OK' : '404 Not Found')."\r\nContent-Length: ".strlen($body)."\r\nConnection: close\r\n\r\n".$body);
	fclose($client);
}
