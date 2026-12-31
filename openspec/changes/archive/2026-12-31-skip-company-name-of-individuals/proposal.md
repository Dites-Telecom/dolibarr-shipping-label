# Proposal

## Why

Lorsqu'un tiers est un particulier, l'étiquette de son contact porte deux fois le même nom : `MARTIN`, puis `Monsieur Paul Martin`. La Poste réserve la ligne placée au-dessus du destinataire à la raison sociale d'un professionnel ; le doublon occupe une des six lignes admises et fait passer le particulier pour une société.

## What Changes

- Pour un tiers de type Particulier, l'étiquette imprimée depuis un contact porte seulement le nom du contact.
- Il en va de même pour une expédition qui a un contact de livraison. L'étiquette diffère alors, sur cette seule ligne, du bordereau de Dolibarr, qui imprime les deux noms.
- La page « Imprimer des étiquettes » applique déjà cette règle et ne change pas.

Ne changent pas : les tiers professionnels ou sans type, un particulier sans contact, le choix de l'adresse et l'ordre de ses lignes.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `address-label-printing` : le contenu de l'étiquette d'un contact tient compte du type de son tiers.
- `shipping-label-content` : même règle pour le contact de livraison d'une expédition.

## Impact

- `class/shippinglabelcontent.class.php` et `class/shippinglabeladdress.class.php`.
- Tests `ContentTest.php` et `AddressTest.php`, `README.md` et `README-fr.md`.
- Aucun changement de base de données, de réglage, de modèle d'étiquette ou de traduction.
