# Tasks

## 1. Préparation

- [x] 1.1 Partir d'une branche à jour avec `origin/main`. Vérifier que les tests existants passent avant toute modification.

## 2. Contacts privés

- [x] 2.1 Ajouter les tests du contact privé d'un autre utilisateur, par l'étiquette et par la reprise d'adresse, et de son propre contact privé. Vérifier sur Dolibarr 24.0.0 que les refus attendus échouent sans la correction.
- [x] 2.2 Contrôler `priv` et `user_creation_id` dans `shippinglabel_fetch_record()`. Vérifier que ces tests passent sur 24.0.0 et 24.0.4.

## 3. Modèles déposés

- [x] 3.1 Échapper deux fois les noms de champs dans l'infobulle des réglages. Vérifier par un test qu'un nom contenant une balise reste du texte, puis dans un navigateur que rien ne s'exécute au survol.
- [x] 3.2 Appeler `dolCheckVirus()` avant l'enregistrement et ajouter le message en français et en anglais. Vérifier avec un faux antivirus qui accepte, refuse, puis échoue, qu'aucun fichier n'est enregistré dans les deux derniers cas.
- [x] 3.3 Ajouter l'avertissement à l'aide au dépôt, en français et en anglais, et au README. Vérifier qu'il est visible dans les réglages.

## 4. Autres corrections

- [x] 4.1 Arrêter les quatre fichiers qui utilisent `DOL_DOCUMENT_ROOT` lorsqu'ils sont appelés par leur URL. Vérifier par HTTP, avec `display_errors` actif, que chaque fichier de `class/`, `lib/` et `core/modules/` donne une réponse vide.
- [x] 4.2 Corriger la phrase du README sur l'adresse libre : le module ne l'enregistre pas, mais les suggestions envoient la ville ou le code postal dans une URL, que le serveur web peut journaliser.

## 5. Vérification finale

- [x] 5.1 Lancer tous les tests PHP et JavaScript sur Dolibarr 24.0.4.
- [x] 5.2 Relancer `/dolibarr-security-audit`. Vérifier que les constats 1, 2, 6 et 9 ont disparu, que l'accès public aux modèles et la saisie assistée sont signalés comme documentés, et que les trois risques acceptés sont reconnus.
