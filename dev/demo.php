<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Creates a few validated shipments in the disposable Dolibarr, to try the module by hand.
 */

require dirname(__DIR__).'/test/phpunit/bootstrap.php';

dolibarr_set_const($db, 'MAIN_LANG_DEFAULT', 'fr_FR', 'chaine', 0, '', $conf->entity);
$company = Fixtures::company(array('name' => 'Société Exemple', 'address' => '12 rue de l\'Église', 'zip' => '59000', 'town' => 'LILLE'));
$other = Fixtures::company(array('name' => 'Entrepôt Partenaire', 'address' => '1 quai Sud', 'zip' => '13000', 'town' => 'MARSEILLE'));
foreach (array(
	'delivery contact' => Fixtures::shipment($company, Fixtures::contact($company)),
	'company only' => Fixtures::shipment($company),
	'contact of another company' => Fixtures::shipment($company, Fixtures::contact($other)),
) as $case => $shipment) {
	$shipment->generateDocument('espadon', $langs);
	print $case.': '.DOL_MAIN_URL_ROOT.'/expedition/card.php?id='.$shipment->id."\n";
	print json_encode(ShippingLabelContent::build($shipment, $mysoc, $langs), JSON_UNESCAPED_UNICODE)."\n";
}
