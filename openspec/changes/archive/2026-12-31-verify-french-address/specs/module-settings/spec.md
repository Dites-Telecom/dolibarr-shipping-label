# Spec Delta

## MODIFIED Requirements

### Requirement: Panneau d'administration
Le module SHALL fournir un panneau d'administration, ouvert depuis la liste des modules, avec deux onglets : « Étiquettes » et « Contrôle d'adresse ». L'onglet « Étiquettes », ouvert en premier, SHALL contenir trois sections : imprimante, modèles d'étiquette et options d'impression.

#### Scenario: Ouverture du panneau
- **WHEN** un administrateur ouvre la configuration du module depuis la liste des modules
- **THEN** l'onglet « Étiquettes » est affiché, avec ses trois sections et les réglages en vigueur

#### Scenario: Changement d'onglet
- **WHEN** un administrateur clique sur l'onglet « Contrôle d'adresse »
- **THEN** les réglages du contrôle d'adresse sont affichés et l'onglet « Étiquettes » reste accessible

#### Scenario: Retour après un enregistrement
- **WHEN** un administrateur enregistre un réglage dans un onglet
- **THEN** le même onglet est réaffiché, et les réglages de l'autre sont inchangés

#### Scenario: Poste sans b-PAC
- **WHEN** un administrateur ouvre le panneau depuis un poste sans b-PAC
- **THEN** tous les réglages restent consultables et modifiables
- **AND** un message signale, dans l'onglet « Étiquettes », que la détection, l'aperçu et le test sont indisponibles sur ce poste

## ADDED Requirements

### Requirement: Activation du contrôle d'adresse
L'onglet « Contrôle d'adresse » SHALL permettre d'activer ou de désactiver le contrôle d'adresse. Le contrôle MUST être disponible dans les formulaires seulement s'il est activé et si une clé est enregistrée.

#### Scenario: Valeur initiale
- **WHEN** le module vient d'être activé pour la première fois, ou mis à jour depuis une version sans cette fonction
- **THEN** le contrôle d'adresse est désactivé et absent des formulaires

#### Scenario: Activation avec une clé
- **GIVEN** une clé enregistrée
- **WHEN** un administrateur active le contrôle d'adresse
- **THEN** le lien de vérification apparaît dans les formulaires concernés

#### Scenario: Activation sans clé
- **WHEN** le contrôle d'adresse est activé alors qu'aucune clé n'est enregistrée
- **THEN** l'onglet signale que la clé manque et le lien n'apparaît pas dans les formulaires

#### Scenario: Désactivation puis réactivation
- **GIVEN** un contrôle d'adresse actif et une clé enregistrée
- **WHEN** un administrateur le désactive, puis le réactive
- **THEN** le lien disparaît, puis réapparaît sans que la clé soit à saisir de nouveau

### Requirement: Clé de l'API La Poste
L'onglet « Contrôle d'adresse » SHALL permettre d'enregistrer, de remplacer et de retirer la clé de l'API La Poste. La clé MUST être chiffrée dans la base et ne MUST jamais être affichée ni renvoyée au navigateur après son enregistrement.

#### Scenario: Enregistrement
- **WHEN** un administrateur enregistre une clé
- **THEN** l'onglet indique qu'une clé est enregistrée, sans la montrer, et la base n'en contient qu'une forme chiffrée

#### Scenario: Champ laissé vide
- **GIVEN** une clé enregistrée
- **WHEN** un administrateur enregistre l'onglet sans saisir de clé
- **THEN** la clé en place est conservée

#### Scenario: Retrait
- **WHEN** un administrateur retire la clé
- **THEN** le lien de vérification disparaît des formulaires

#### Scenario: Information sur le service
- **WHEN** un administrateur ouvre l'onglet
- **THEN** il indique où obtenir une clé, et que les adresses vérifiées sont transmises à La Poste
