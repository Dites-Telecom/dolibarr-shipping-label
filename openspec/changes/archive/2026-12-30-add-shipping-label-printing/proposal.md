# Proposal

## Why

Dolibarr n'imprime pas d'étiquette d'expédition au format des rouleaux Brother DK : l'adresse doit être ressaisie dans un autre logiciel, avec un risque d'erreur. Une page de test hors Dolibarr a validé l'impression sur une QL-700 depuis le navigateur avec Brother b-PAC ; il reste à intégrer cette impression à la fiche expédition.

## What Changes

- Ajout d'un module Dolibarr externe, édité par Dites Telecom, installable sans modifier le cœur de Dolibarr.
- Ajout d'un bouton « Imprimer l'étiquette » sur la fiche d'une expédition validée. Il ouvre une fenêtre semblable à celle de la validation, avec le choix de l'étiqueteuse et du modèle, et les boutons « Imprimer » et « Annuler ».
- Étiquette limitée au destinataire et au numéro d'expédition, sans expéditeur, code-barres, téléphone ni e-mail.
- Adresse écrite selon les règles de La Poste : en France, majuscules sans accents ni ponctuation ; à l'étranger, ville et pays en majuscules.
- Impression depuis le poste de l'utilisateur par l'extension Brother b-PAC, avec un message clair pour chaque cause d'échec.
- Ajout de modèles d'étiquette `.lbx`, gérés comme les modèles de documents de Dolibarr : activation, modèle par défaut, dépôt et aperçu. Deux modèles sont livrés : DK-22205 (continu 62 mm, étiquette de 100 × 62 mm en paysage, par défaut) et DK-11208 (38 × 90 mm). Un modèle livré peut être téléchargé, modifié dans P-touch Editor, redéposé, puis rétabli.
- Ajout d'un panneau d'administration pour choisir l'imprimante par défaut, gérer les modèles et régler les options, avec vérification du poste et impression de test.

Hors périmètre : étiquettes transporteur (Colissimo, Chronopost…), impression en lot, une étiquette par colis, impression depuis macOS, Linux ou mobile, repli PDF, et avertissement lorsque l'adresse dépasse les 6 lignes ou les 38 caractères par ligne admis par La Poste.

## Capabilities

### New Capabilities

- `shipping-label-content` : données imprimées sur l'étiquette, règles de choix et d'écriture de l'adresse.
- `label-printing` : impression depuis le poste de l'utilisateur, fenêtre de choix, conditions d'accès et gestion des échecs.
- `label-templates` : modèles d'étiquette livrés ou déposés, activation, modèle par défaut et aperçu.
- `module-settings` : panneau d'administration, choix de l'imprimante par défaut, options et test.

### Modified Capabilities

Aucune.

## Impact

- **Dolibarr** : module externe pour la version 24.0 et les suivantes, dépendant du module Expéditions. Aucune table n'est ajoutée : l'état des modèles utilise la table standard des modèles de documents.
- **Postes d'impression** : Windows, pilote Brother, composant client b-PAC 32 bits et extension de navigateur à installer.
- **Dépendances externes** : l'extension Brother b-PAC, dont le protocole n'est pas maîtrisé par le module,.
- **Licences** : le module n'inclut aucun fichier de Brother, dont le contrat interdit la redistribution par les utilisateurs.
- **Données personnelles** : l'adresse du destinataire passe du navigateur à b-PAC sur le poste ; aucun service tiers ne la reçoit.
