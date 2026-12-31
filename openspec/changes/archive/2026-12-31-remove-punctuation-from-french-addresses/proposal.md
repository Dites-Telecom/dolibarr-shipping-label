# Proposal

## Why

Le module garde les apostrophes, les tirets, les barres obliques et « & » dans les adresses en France, par exemple `59650 VILLENEUVE-D'ASCQ`. Le guide pratique du courrier de La Poste (janvier 2025) impose une ligne de code postal et de ville sans ponctuation, tiret compris, et recommande la même écriture dès la ligne 3.

## What Changes

- Dans toute l'adresse d'une destination en France, outre-mer compris, ces signes sont remplacés par des espaces : `12 RUE DE L EGLISE`, `59650 VILLENEUVE D ASCQ`.
- La règle s'applique à toutes les étiquettes : expédition, tiers, contact et page « Imprimer des étiquettes ».
- L'adresse d'exemple de l'aperçu et de l'impression de test, et les README, suivent la nouvelle écriture.

Ne changent pas : les noms de société et de contact, les adresses à l'étranger, les fiches de Dolibarr et les modèles d'étiquette.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `shipping-label-content` : l'écriture d'une adresse en France ne conserve plus aucun signe de ponctuation.
- `address-label-printing` : exemple d'adresse mis à jour.
- `free-label-printing` : exemple d'adresse mis à jour.

## Impact

- `class/shippinglabelcontent.class.php`, `langs/fr_FR` et `langs/en_US`, `README.md` et `README-fr.md`.
- Tests `ContentTest.php`, `AddressTest.php` et `HttpTest.php`.
- Aucun changement de base de données, de réglage ou de modèle.
