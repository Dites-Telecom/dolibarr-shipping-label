# Tasks

## 1. Lever le risque de l'API

- [x] 1.1 Avec la clé gratuite de l'utilisateur, qu'il utilise lui-même sans la communiquer, relever les réponses de ControlAdresse à des adresses publiques ou fictives : adresse exacte, faute de frappe, mauvais code postal, adresse avec CEDEX, lieu-dit, adresse introuvable, code expiré et clé fausse ; consigner dans `design.md` les codes HTTP et la forme des réponses, sans la clé, et vérifier que chaque cas y figure
- [x] 1.2 Chercher dans les conditions de l'API le code renvoyé au dépassement du quota, le décompte des appels et les limites à la conservation des adresses ; consigner le résultat dans `design.md`, ou ce qui reste inconnu, et vérifier que les specs restent exactes, sinon les corriger avec l'accord de l'utilisateur

## 2. Onglets du panneau

- [x] 2.1 Répartir le panneau en deux onglets et placer les réglages actuels dans « Étiquettes », sans changer leur adresse ni leurs actions, avec les textes en français et en anglais ; vérifier que les tests existants du panneau passent sans modification, et par des tests HTTP chaque scénario de « Panneau d'administration »
- [x] 2.2 Créer l'onglet « Contrôle d'adresse » avec l'interrupteur, l'enregistrement et le retrait de la clé et ses textes en français et en anglais, et décrire dans les deux README les onglets, l'obtention de la clé, le quota et les données transmises ; vérifier par des tests HTTP chaque scénario de « Activation du contrôle d'adresse » et de « Clé de l'API La Poste », le refus d'un non-administrateur et celui d'une demande sans jeton, et par une lecture de la base que la valeur est chiffrée

## 3. Échange avec La Poste

- [x] 3.1 Mettre en commun la recherche de la ligne de la rue de `ShippingLabelAddress::split()` ; vérifier que les tests existants de l'adresse libre passent sans modification
- [x] 3.2 Créer `ShippingLabelLaPoste` avec la recherche, le détail et les erreurs, selon les décisions 5 à 7 ; vérifier par des tests PHPUnit, avec les réponses relevées en 1.1, chaque scénario de « Recherche à la demande » côté serveur et de « Échec sans blocage », ainsi que le texte envoyé : bâtiment transmis, étage et `chez M. Dupont` absents, chaque abréviation de la décision 6 développée
- [x] 3.3 Composer l'adresse à remplir ; vérifier par des tests PHPUnit chaque scénario de « Remplissage du formulaire », « Adresse CEDEX », « Bâtiment repris de La Poste », « Autres lignes conservées » et « Nom inchangé »
- [x] 3.4 Créer `ajax/verify.php` ; vérifier par des tests HTTP chaque scénario de « Droit de vérifier une adresse », le refus d'une demande en `GET` et, avec les journaux de Dolibarr au niveau le plus détaillé, l'absence de la clé et de l'adresse

## 4. Lien dans les formulaires

- [x] 4.1 Imprimer le bloc et le script depuis `printCommonFooter`, avec les textes en français et en anglais ; vérifier par des tests HTTP sa présence dans les quatre formulaires et dans un formulaire réaffiché après une erreur, et son absence sur les fiches en lecture, sans clé, contrôle désactivé et pour un utilisateur sans droit
- [x] 4.2 Créer `js/verify_address.js` : affichage selon le pays, recherche, liste des propositions, remplissage et messages, et décrire l'usage dans les deux README ; vérifier dans un navigateur, avec des réponses simulées, chaque scénario de « Lien de vérification dans le formulaire », « Vérification réservée à la France », « Recherche à la demande » et « Choix d'une proposition », pour un tiers et pour un contact
- [x] 4.3 Vérifier dans un navigateur qu'une proposition contenant du HTML est affichée comme du texte, et que l'enregistrement et l'annulation du formulaire fonctionnent après un remplissage, un échec et une vérification jamais lancée

## 5. Validation d'ensemble

- [x] 5.1 Lancer toutes les commandes de test documentées dans le README et vérifier qu'elles réussissent
- [x] 5.2 Vérifier que le ZIP de release contient les nouveaux fichiers et aucune réponse enregistrée pour les tests
- [x] 5.3 Avec la clé Sandbox dans un Dolibarr de test, à la demande de l'utilisateur, vérifier un tiers, un contact, une adresse avec bâtiment et une adresse avec CEDEX, puis contrôler que l'aperçu de l'étiquette porte l'adresse choisie
