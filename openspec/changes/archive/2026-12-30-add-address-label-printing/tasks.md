# Tasks

## 1. Lever le risque b-PAC

- [x] 1.1 Sur le poste de la QL-700, remplir le champ `reference` de DK-22205 avec un texte vide par le client b-PAC et vérifier que l'aperçu ne montre ni référence ni texte d'exemple, sans erreur « n'accepte pas le texte » ; en cas d'échec, appliquer le repli prévu dans `design.md` et l'y consigner ; résultat : texte vide accepté et relu vide avec b-PAC 3.4, l'aperçu ne montre ni référence ni texte d'exemple, repli inutile

## 2. Contenu et accès aux données

- [x] 2.1 Extraire la composition commune de `ShippingLabelContent::build()` et vérifier que les tests existants de `ContentTest` passent sans modification
- [x] 2.2 Ajouter la composition pour un tiers ou un contact et la règle d'adresse imprimable, et vérifier par des tests chaque scénario des exigences « Contenu de l'étiquette d'adresse », « Écriture de l'adresse imprimée » et « Adresse imprimable »
- [x] 2.3 Ajouter un utilisateur de test limité à ses tiers, un tiers à lui et un tiers d'un autre commercial, et vérifier par un test HTTP que l'étiquette d'expédition existante respecte déjà cette limite
- [x] 2.4 Ajouter le paramètre `element` à `ajax/label.php`, avec les messages propres aux adresses en français et en anglais et leur explication dans le README ; vérifier par des tests HTTP chaque scénario de « Droit d'imprimer une adresse », un `element` inconnu, une adresse vidée, un modèle inactif, les fiches inchangées et une demande d'expédition sans `element`

## 3. Bloc d'impression et fenêtre

- [x] 3.1 Extraire de la fenêtre le bloc d'impression partagé (décision 8) et vérifier avec l'extension simulée que l'impression d'une expédition fonctionne comme avant
- [x] 3.2 Ajouter le nombre d'exemplaires à ce bloc, avec ses textes en français et en anglais, et mettre à jour le README (réglage devenu valeur par défaut, message d'erreur) ; vérifier avec l'extension simulée chaque scénario de « Choix du nombre d'exemplaires » et le champ désactivé pendant l'impression
- [x] 3.3 Adapter la fenêtre à plusieurs déclencheurs, bouton de l'expédition compris, et vérifier avec l'extension simulée que chaque déclencheur imprime ses propres données

## 4. Icône à côté de l'adresse

- [x] 4.1 Déclarer les contextes `thirdpartycard`, `contactcard` et `thirdpartycontact`, puis ajouter les hooks `printAddress` et `printCommonFooter` ; vérifier par des tests HTTP l'icône sur les trois pages, une seule fenêtre par page, l'absence d'icône pour un pays seul, un utilisateur externe ou sans droit, et un nom contenant du HTML affiché comme du texte
- [x] 4.2 Vérifier dans un navigateur, avec l'extension simulée, l'ouverture depuis les trois pages, deux contacts à la suite, l'absence de champ d'adresse, l'icône de copie toujours utilisable, l'infobulle de la liste des contacts et l'absence de doublon avec `PDF_USE_ALSO_LANGUAGE_CODE`
- [x] 4.3 Décrire l'icône et ses droits dans le README, et vérifier que chaque emplacement et chaque droit y figure

## 5. Page « Imprimer des étiquettes »

- [x] 5.1 Développer la composition d'une adresse libre et le contrôle des champs obligatoires, et vérifier par des tests chaque scénario de « Contenu de l'étiquette libre » et « Champs obligatoires », ainsi qu'un département pour les États-Unis, l'Italie et la France
- [x] 5.2 Ajouter `element=free` à `ajax/label.php` et vérifier par des tests HTTP l'accès d'un utilisateur interne sans droit, le refus d'un utilisateur externe, d'une demande GET et d'une demande sans jeton, deux impressions à la suite et l'absence d'enregistrement
- [x] 5.3 Développer la répartition de l'adresse et le point d'accès de reprise, et vérifier par des tests chaque scénario de « Répartition de l'adresse reprise » et « Droits sur les tiers et les contacts », avec l'utilisateur limité de la tâche 2.3
- [x] 5.4 Créer la page et son entrée de menu, avec ses textes en français et en anglais, et vérifier par des tests HTTP la place dans le menu, l'accès, les champs, le pays présélectionné et les listes masquées sans droit
- [x] 5.5 Développer le script de la page et vérifier dans un navigateur, avec l'extension simulée, le choix Particulier ou Professionnel, les suggestions de code postal et de ville, le département selon le pays, la reprise d'un tiers puis d'un contact, l'avertissement au-delà de 38 caractères et chaque scénario de « Impression depuis la page » ; comparer sa présentation à celle de « Imprimer des codes-barres »
- [x] 5.6 Décrire la page dans le README (champs, reprise, droits, messages) et vérifier que chaque message de l'interface y figure

## 6. Validation d'ensemble

- [x] 6.1 Augmenter la version du module, adapter sa description, documenter la réactivation dans le README et vérifier la mise à jour depuis la version précédente, réglages et modèles conservés
- [x] 6.2 Lancer toutes les commandes de test documentées dans le README et vérifier qu'elles réussissent
- [x] 6.3 Sur le poste de la QL-700, imprimer l'étiquette d'un tiers, d'un contact rattaché, d'un contact sans tiers, d'une adresse libre en France et d'une autre à l'étranger, puis d'une expédition en deux exemplaires, et vérifier le contenu, l'emplacement vide de la référence et le nombre d'étiquettes sorties ; résultat : conforme, imprimé sur une QL-720NW avec DK-22205 depuis ce poste

## Workflow follow-up

- Archiver `add-shipping-label-printing` avant ce changement, qui modifie sa capacité `label-printing`.
