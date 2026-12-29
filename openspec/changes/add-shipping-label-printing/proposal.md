# Proposal

## Why

Dolibarr n'imprime pas d'étiquette d'expédition au format des rouleaux Brother DK : l'adresse doit être ressaisie dans un autre logiciel, avec un risque d'erreur. Une page de test hors Dolibarr a validé l'impression sur une QL-700 depuis le navigateur avec Brother b-PAC ; il reste à intégrer cette impression à la fiche expédition.

## What Changes

- Ajout d'un module Dolibarr externe, édité par Dites Telecom, installable sans modifier le cœur de Dolibarr.
- Ajout d'un bouton « Imprimer l'étiquette » sur la fiche d'une expédition validée.
- Étiquette limitée au destinataire et au numéro d'expédition, sans expéditeur, code-barres, téléphone ni e-mail.
- Impression depuis le poste de l'utilisateur par l'extension Brother b-PAC, avec un message clair pour chaque cause d'échec.
- Ajout d'une liste de formats de rouleau configurable. Deux formats sont livrés : DK-11208 (38 × 90 mm, par défaut) et DK-22205 (continu 62 mm, coupé à 29 mm).
- Ajout d'une page de réglages avec impression de test.

Hors périmètre : étiquettes transporteur (Colissimo, Chronopost…), impression en lot, une étiquette par colis, impression depuis macOS, Linux ou mobile, et repli PDF.

## Capabilities

### New Capabilities

- `shipping-label-content` : données imprimées sur l'étiquette et règles de choix de l'adresse.
- `label-printing` : impression depuis le poste de l'utilisateur, conditions d'accès et gestion des échecs.
- `label-formats` : formats de rouleau, modèles d'étiquette associés et format par défaut.
- `module-settings` : réglages généraux, réglage propre à un poste et impression de test.

### Modified Capabilities

Aucune.

## Impact

- **Dolibarr** : module externe pour la version 24.0 et les suivantes, dépendant du module Expéditions. Une table est ajoutée pour les formats.
- **Postes d'impression** : Windows, pilote Brother, composant client b-PAC 32 bits et extension de navigateur à installer.
- **Dépendance externe** : le protocole de l'extension Brother b-PAC, qui n'est pas maîtrisé par le module.
- **Données personnelles** : l'adresse du destinataire passe du navigateur à b-PAC sur le poste ; aucun service tiers ne la reçoit.
