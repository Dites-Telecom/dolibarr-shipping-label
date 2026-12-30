# Proposal

## Why

Le module n'imprime une étiquette que depuis une expédition. Pour envoyer un courrier, un contrat ou un colis sans expédition Dolibarr, l'adresse d'un tiers ou d'un contact doit encore être ressaisie dans un autre logiciel. Il en va de même pour un destinataire qui n'est pas dans Dolibarr.

## What Changes

- Ajout d'une icône d'impression à côté de l'adresse, sur la fiche d'un tiers, sur la fiche d'un contact et dans la liste des contacts d'un tiers.
- L'icône ouvre la fenêtre d'impression existante : choix de l'étiqueteuse et du modèle, puis « Imprimer » ou « Annuler ».
- Ajout du nombre d'exemplaires dans cette fenêtre, de 1 à 10, prérempli avec la valeur du panneau d'administration. Il est donc aussi proposé pour une expédition.
- Étiquette limitée au destinataire : nom et adresse, sans référence. L'adresse suit les règles d'écriture de La Poste déjà appliquées aux expéditions.
- Depuis l'icône, l'adresse est imprimée telle qu'elle est enregistrée : la fenêtre ne permet pas de la corriger.
- Ajout d'une page Outils > « Imprimer des étiquettes », présentée comme « Imprimer des codes-barres », pour imprimer une adresse libre :
  - formulaire Particulier ou Professionnel, selon les lignes conseillées par La Poste et avec les listes de Dolibarr ;
  - préremplissage facultatif et modifiable depuis un tiers ou l'un de ses contacts ;
  - étiqueteuse, modèle et nombre d'exemplaires sous l'adresse, et un seul bouton « Imprimer ».

Hors périmètre : correction de l'adresse dans la fenêtre, enregistrement des adresses libres ou création d'un tiers depuis la page, vérification de l'existence d'une adresse, icône sur les autres onglets et sur les autres types de fiches (adhérents, utilisateurs, commandes…), impression en lot, modèle ou réglage propre à ces étiquettes.

## Capabilities

### New Capabilities

- `address-label-printing` : impression d'une étiquette d'adresse depuis un tiers ou un contact, conditions d'accès et contenu.
- `free-label-printing` : page d'impression d'une adresse libre, saisie ou reprise d'un tiers ou d'un contact.

### Modified Capabilities

- `label-printing` : la fenêtre d'impression permet de choisir le nombre d'exemplaires.

Cette capacité vient du changement `add-shipping-label-printing`, qui doit être archivé avant celui-ci.

## Impact

- **Code** : nouvelle page et son entrée de menu, hooks et descripteur du module, point d'accès JSON, composition de l'adresse, script de la fenêtre, traductions, README et tests. Le client b-PAC et les modèles livrés ne changent pas.
- **Installation** : le module doit être désactivé puis réactivé après la mise à jour, pour que Dolibarr enregistre les nouveaux emplacements et l'entrée de menu. Les réglages et les modèles sont conservés.
- **Droits** : l'impression s'appuie sur les droits de lecture des tiers et des contacts de Dolibarr. La page d'adresse libre est ouverte à tous les utilisateurs internes. Aucun droit n'est ajouté.
- **Dépendances** : aucune nouvelle. Ce changement s'appuie sur le code de `add-shipping-label-printing`.
- **Données personnelles** : comme pour une expédition, l'adresse passe du navigateur à b-PAC sur le poste ; aucun service tiers ne la reçoit. Une adresse libre n'est ni enregistrée ni journalisée par le module.
