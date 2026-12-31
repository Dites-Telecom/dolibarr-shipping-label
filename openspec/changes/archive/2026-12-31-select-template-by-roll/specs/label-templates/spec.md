# Spec Delta

## ADDED Requirements

### Requirement: Rouleau attendu par un modèle
Le système MUST déterminer le rouleau attendu par un modèle à partir de son fichier, sans b-PAC ni saisie de l'administrateur.

#### Scenario: Modèles livrés
- **WHEN** le système lit DK-22205 et DK-11208
- **THEN** il indique un rouleau continu de 62 mm pour le premier et des étiquettes de 38 × 90 mm pour le second

#### Scenario: Modèle remplacé
- **WHEN** un administrateur remplace un modèle par une version prévue pour un autre rouleau
- **THEN** le rouleau attendu affiché est celui du nouveau fichier

#### Scenario: Format inconnu
- **WHEN** le fichier désigne un format que le module ne connaît pas
- **THEN** le modèle reste utilisable et ses dimensions sont affichées à la place du nom du rouleau

### Requirement: Modèle par défaut par rouleau
Lorsque l'option de choix selon le rouleau est active, le système SHALL permettre à un administrateur de choisir, pour chaque rouleau attendu par au moins un modèle actif, un modèle par défaut parmi les modèles actifs prévus pour ce rouleau, ou aucun.

#### Scenario: Choix par rouleau
- **GIVEN** deux modèles actifs pour le rouleau de 62 mm et un pour celui de 38 × 90 mm
- **WHEN** l'administrateur ouvre le panneau
- **THEN** chacun des deux rouleaux a sa propre liste, limitée aux modèles actifs prévus pour lui

#### Scenario: Enregistrement
- **WHEN** l'administrateur choisit un modèle pour un rouleau et enregistre
- **THEN** ce choix est conservé et le modèle par défaut général reste inchangé

#### Scenario: Aucun modèle choisi
- **WHEN** l'administrateur ne choisit aucun modèle pour un rouleau
- **THEN** l'enregistrement est accepté

#### Scenario: Choix incohérent
- **WHEN** une demande associe à un rouleau un modèle inactif, inconnu ou prévu pour un autre rouleau
- **THEN** elle est refusée avec un message et aucun des choix enregistrés n'est modifié

#### Scenario: Modèle devenu inadapté
- **GIVEN** un modèle par défaut du rouleau de 62 mm
- **WHEN** son fichier est remplacé par une version prévue pour un autre rouleau
- **THEN** il n'est plus le modèle par défaut du rouleau de 62 mm

### Requirement: Protection du modèle par défaut d'un rouleau
Lorsque l'option de choix selon le rouleau est active, le système MUST refuser de désactiver ou de supprimer le modèle par défaut d'un rouleau.

#### Scenario: Option active
- **WHEN** un administrateur tente de désactiver ou de supprimer le modèle par défaut d'un rouleau
- **THEN** l'action est refusée et le message cite le rouleau concerné

#### Scenario: Option inactive
- **GIVEN** l'option inactive et un modèle auparavant choisi pour un rouleau
- **WHEN** un administrateur désactive ce modèle, qui n'est pas le modèle par défaut général
- **THEN** le modèle est désactivé et n'est plus le modèle par défaut de ce rouleau si l'option est réactivée

## MODIFIED Requirements

### Requirement: Liste des modèles
Le panneau d'administration SHALL présenter les modèles d'étiquette comme les modèles de documents de Dolibarr : nom, description, état, modèle par défaut, informations et aperçu.

#### Scenario: Consultation de la liste
- **WHEN** un administrateur ouvre le panneau d'administration
- **THEN** chaque modèle est affiché avec son nom, le rouleau attendu, les dimensions de l'étiquette, son état et sa provenance (livré, livré et modifié, ou déposé)
- **AND** le modèle par défaut général est signalé

### Requirement: Modèle par défaut
Le système MUST avoir un seul modèle par défaut général, et ce modèle MUST être actif, que l'option de choix selon le rouleau soit active ou non.

#### Scenario: Changement de modèle par défaut
- **WHEN** un administrateur choisit comme modèle par défaut un modèle inactif
- **THEN** ce modèle devient actif et remplace le précédent modèle par défaut

#### Scenario: Retrait du modèle par défaut
- **WHEN** un administrateur tente de désactiver ou de supprimer le modèle par défaut
- **THEN** l'action est refusée et le message demande d'en choisir un autre d'abord

### Requirement: Contrôle du support
Le système MUST refuser l'impression si le support prévu par le modèle n'est pas reconnu par l'imprimante choisie, s'il diffère du rouleau que celle-ci indique contenir, ou si elle n'en détecte aucun.

#### Scenario: Support non reconnu
- **WHEN** le support du modèle n'existe pas dans le pilote de l'imprimante choisie
- **THEN** rien n'est imprimé et le message cite le modèle et le support attendu

#### Scenario: Support reconnu mais non chargé
- **WHEN** l'imprimante reconnaît le support du modèle mais indique contenir un autre rouleau
- **THEN** rien n'est imprimé et le message cite le modèle, le rouleau attendu et le rouleau chargé
