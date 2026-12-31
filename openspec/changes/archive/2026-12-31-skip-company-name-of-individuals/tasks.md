# Tasks

## 1. Étiquette d'un contact

- [x] 1.1 Ajouter à `ShippingLabelContent` la reconnaissance d'un particulier et la composition commune des noms, puis les utiliser dans `buildForRecord()` et dans `ShippingLabelAddress::fromRecord()` ; vérifier par des tests PHPUnit dans `AddressTest.php` chaque scénario de « Contenu de l'étiquette d'adresse », avec un type lu dans la base, un tiers sans type, et un contact sans nom
- [x] 1.2 Compléter dans `README.md` et `README-fr.md` la phrase sur le nom du tiers d'un contact : exception du particulier et type à renseigner sur la fiche ; vérifier que les deux textes disent la même chose

## 2. Étiquette d'expédition

- [x] 2.1 Utiliser la composition commune dans `build()` ; vérifier par des tests PHPUnit dans `ContentTest.php` chaque scénario de « Destinataire particulier » et que les tests existants de « Choix de l'adresse de livraison » réussissent sans modification
- [x] 2.2 Signaler dans `README.md` et `README-fr.md` que l'étiquette d'un particulier diffère du bordereau par l'absence du nom du tiers ; vérifier que les deux textes disent la même chose

## 3. Validation d'ensemble

- [x] 3.1 Lancer toutes les commandes de test documentées dans le README et vérifier qu'elles réussissent
- [x] 3.2 Dans le Dolibarr de test, créer un particulier et son contact, puis relever le texte fourni à l'étiquette depuis la fiche du contact, depuis une expédition et depuis la page « Imprimer des étiquettes » ; vérifier que les trois portent les mêmes noms
