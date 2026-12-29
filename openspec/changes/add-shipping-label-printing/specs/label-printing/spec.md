# Spec Delta

## Purpose

Permet d'imprimer une étiquette depuis la fiche expédition sur l'imprimante Brother branchée au poste de l'utilisateur.

## ADDED Requirements

### Requirement: Bouton d'impression sur la fiche expédition
Le système SHALL proposer le bouton « Imprimer l'étiquette » sur la fiche d'une expédition validée, en cours ou clôturée.

#### Scenario: Expédition validée
- **WHEN** un utilisateur autorisé ouvre la fiche d'une expédition validée
- **THEN** le bouton « Imprimer l'étiquette » est affiché

#### Scenario: Expédition clôturée
- **WHEN** un utilisateur autorisé ouvre la fiche d'une expédition clôturée
- **THEN** le bouton est affiché, pour permettre une réimpression

#### Scenario: Brouillon ou expédition annulée
- **WHEN** l'expédition est à l'état de brouillon ou annulée
- **THEN** le bouton n'est pas affiché

### Requirement: Droit d'imprimer
Le système MUST réserver l'impression aux utilisateurs internes qui ont le droit de consulter les expéditions, et MUST vérifier ce droit côté serveur.

#### Scenario: Utilisateur sans droit
- **WHEN** un utilisateur sans droit de consultation demande directement les données d'une étiquette
- **THEN** le serveur refuse la demande et ne renvoie aucune adresse

#### Scenario: Expédition d'une autre entité
- **WHEN** un utilisateur demande les données d'une expédition à laquelle son entité n'a pas accès
- **THEN** le serveur refuse la demande

### Requirement: Impression depuis le poste de l'utilisateur
Le système SHALL imprimer sur l'imprimante du poste qui affiche la page, sans que le serveur ait besoin d'y accéder.

#### Scenario: Impression réussie
- **GIVEN** un poste avec b-PAC, son extension et une QL-700 prête
- **WHEN** l'utilisateur clique sur « Imprimer l'étiquette »
- **THEN** le nombre d'exemplaires réglé est envoyé à l'imprimante avec le format par défaut
- **AND** un message confirme l'envoi

#### Scenario: Double clic
- **WHEN** l'utilisateur clique de nouveau pendant qu'une impression est en cours
- **THEN** aucune impression supplémentaire n'est lancée

### Requirement: Expédition inchangée
L'impression MUST laisser inchangés l'expédition, son statut et les stocks.

#### Scenario: État après impression
- **WHEN** une étiquette vient d'être imprimée
- **THEN** le statut, les lignes et les mouvements de stock de l'expédition sont identiques à ceux d'avant l'impression

### Requirement: Messages d'échec
Le système MUST afficher un message propre à chaque cause d'échec détectable, avec l'action à effectuer, et ne MUST PAS annoncer de réussite dans ce cas.

#### Scenario: Extension absente
- **WHEN** l'extension Brother b-PAC n'est pas détectée dans le navigateur
- **THEN** le message demande de l'installer et de recharger la page

#### Scenario: Composant b-PAC absent
- **WHEN** l'extension répond mais ne peut pas joindre b-PAC
- **THEN** le message demande d'installer le composant client b-PAC 32 bits

#### Scenario: Imprimante introuvable
- **WHEN** l'imprimante réglée n'est pas installée sur le poste
- **THEN** le message cite son nom et les imprimantes compatibles trouvées

#### Scenario: Imprimante hors ligne
- **WHEN** l'imprimante est installée mais hors ligne
- **THEN** le message demande de vérifier son alimentation et son câble

#### Scenario: Modèle inaccessible
- **WHEN** b-PAC ne peut pas ouvrir le modèle d'étiquette
- **THEN** le message cite le format concerné

#### Scenario: Absence de réponse
- **WHEN** l'extension ne répond pas à une demande dans les 15 secondes
- **THEN** l'impression est abandonnée, un message l'indique et le bouton redevient utilisable
