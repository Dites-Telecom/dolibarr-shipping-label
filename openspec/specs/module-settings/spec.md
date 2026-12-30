# module-settings Specification

## Purpose
Fournit le panneau d'administration où régler l'imprimante, les modèles et les options d'impression, et permet de vérifier qu'un poste peut imprimer.

## Requirements

### Requirement: Identité du module
Le module MUST apparaître dans la liste des modules Dolibarr avec Dites Telecom comme éditeur et MUST dépendre du module Expéditions.

#### Scenario: Consultation de la liste des modules
- **WHEN** un administrateur consulte la fiche du module
- **THEN** l'éditeur affiché est « Dites Telecom »

#### Scenario: Module Expéditions inactif
- **WHEN** un administrateur active le module alors qu'Expéditions est inactif
- **THEN** Dolibarr applique la dépendance envers le module Expéditions

### Requirement: Panneau d'administration
Le module SHALL fournir un panneau d'administration, ouvert depuis la liste des modules, avec trois sections : imprimante, modèles d'étiquette et options d'impression.

#### Scenario: Ouverture du panneau
- **WHEN** un administrateur ouvre la configuration du module depuis la liste des modules
- **THEN** les trois sections sont affichées avec les réglages en vigueur

#### Scenario: Poste sans b-PAC
- **WHEN** un administrateur ouvre le panneau depuis un poste sans b-PAC
- **THEN** tous les réglages restent consultables et modifiables
- **AND** un message signale que la détection, l'aperçu et le test sont indisponibles sur ce poste

### Requirement: Accès au panneau
Le système MUST réserver le panneau et toutes ses actions aux administrateurs.

#### Scenario: Utilisateur non administrateur
- **WHEN** un utilisateur non administrateur ouvre le panneau ou envoie directement une de ses actions
- **THEN** l'accès est refusé et aucun réglage n'est modifié

### Requirement: Choix de l'imprimante par défaut
Le panneau SHALL permettre de choisir l'imprimante présélectionnée dans la fenêtre d'impression de tous les postes, dans la liste des imprimantes compatibles détectées ou en saisissant son nom.

#### Scenario: Valeur initiale
- **WHEN** le module vient d'être activé pour la première fois
- **THEN** l'imprimante par défaut est `Brother QL-700`

#### Scenario: Imprimantes détectées
- **WHEN** l'administrateur ouvre le panneau depuis un poste où b-PAC fonctionne
- **THEN** les imprimantes compatibles installées sur ce poste lui sont proposées

#### Scenario: Saisie d'un nom
- **WHEN** l'administrateur saisit le nom d'une imprimante absente de son poste
- **THEN** ce nom est enregistré et un avertissement indique qu'elle n'a pas été trouvée sur ce poste

#### Scenario: Nom vide
- **WHEN** l'administrateur enregistre un nom d'imprimante vide
- **THEN** l'enregistrement est refusé avec un message

### Requirement: État de l'imprimante
Le panneau SHALL indiquer, pour le poste qui l'affiche, si l'imprimante par défaut est installée et en ligne.

#### Scenario: Imprimante en ligne
- **WHEN** l'imprimante par défaut est installée et en ligne sur ce poste
- **THEN** le panneau l'indique en précisant qu'il s'agit de l'état vu depuis ce poste

#### Scenario: Imprimante hors ligne ou absente
- **WHEN** l'imprimante par défaut est hors ligne ou n'est pas installée sur ce poste
- **THEN** le panneau indique lequel des deux cas s'applique

### Requirement: Options d'impression
Le panneau SHALL permettre de régler le nombre d'exemplaires, de 1 à 10, et la coupe automatique.

#### Scenario: Valeurs initiales
- **WHEN** le module vient d'être activé pour la première fois
- **THEN** les réglages sont un exemplaire et coupe automatique active

#### Scenario: Nombre d'exemplaires invalide
- **WHEN** un administrateur saisit une valeur hors de l'intervalle de 1 à 10
- **THEN** l'enregistrement est refusé avec un message

### Requirement: Impression de test
Le panneau SHALL permettre d'imprimer une étiquette fictive avec n'importe quel modèle de la liste, actif ou non.

#### Scenario: Test d'un modèle
- **WHEN** l'administrateur lance l'impression de test du modèle DK-22205
- **THEN** une étiquette avec une adresse fictive est envoyée à l'imprimante par défaut

### Requirement: Vérification du poste
Le panneau SHALL permettre de vérifier la configuration du poste sans imprimer.

#### Scenario: Vérification sans impression
- **WHEN** l'administrateur lance la vérification du poste
- **THEN** l'extension, b-PAC, l'imprimante, le support et les champs du modèle par défaut sont contrôlés, avec un résultat pour chacun
- **AND** aucune étiquette n'est imprimée

### Requirement: Langues
L'interface du module MUST être disponible en français et en anglais.

#### Scenario: Utilisateur anglophone
- **WHEN** un utilisateur dont la langue est l'anglais ouvre la fiche expédition
- **THEN** le bouton, la fenêtre d'impression et les messages du module sont en anglais

### Requirement: Appel direct des fichiers du module
Un fichier du module qui n'est pas une page MUST s'arrêter sans action ni message lorsqu'il est appelé par son URL.

#### Scenario: Fichier de classe
- **WHEN** un visiteur ouvre l'URL d'un fichier de `class/`, de `lib/` ou de `core/modules/`
- **THEN** la réponse est vide, sans erreur PHP ni chemin du serveur, même si PHP affiche ses erreurs
