# Spec Delta

## Purpose

Permet à un administrateur de régler l'impression des étiquettes et à chaque poste de vérifier qu'il peut imprimer.

## ADDED Requirements

### Requirement: Identité du module
Le module MUST apparaître dans la liste des modules Dolibarr avec Dites Telecom comme éditeur et MUST dépendre du module Expéditions.

#### Scenario: Consultation de la liste des modules
- **WHEN** un administrateur consulte la fiche du module
- **THEN** l'éditeur affiché est « Dites Telecom »

#### Scenario: Module Expéditions inactif
- **WHEN** un administrateur active le module alors qu'Expéditions est inactif
- **THEN** Dolibarr applique la dépendance envers le module Expéditions

### Requirement: Réglages généraux
Le système SHALL permettre à un administrateur de régler le format par défaut, le nom de l'imprimante, le nombre d'exemplaires et la coupe automatique.

#### Scenario: Valeurs initiales
- **WHEN** le module vient d'être activé pour la première fois
- **THEN** les réglages sont DK-11208, `Brother QL-700`, un exemplaire et coupe automatique active

#### Scenario: Nombre d'exemplaires invalide
- **WHEN** un administrateur saisit une valeur hors de l'intervalle de 1 à 10
- **THEN** l'enregistrement est refusé avec un message

#### Scenario: Utilisateur non administrateur
- **WHEN** un utilisateur non administrateur ouvre la page de réglages
- **THEN** l'accès est refusé

### Requirement: Imprimante propre au poste
Le système SHALL permettre à un utilisateur de choisir, pour son navigateur, une imprimante différente de celle du réglage général.

#### Scenario: Poste avec un autre nom d'imprimante
- **GIVEN** un poste où l'imprimante s'appelle `Brother QL-700 (Copie 1)`
- **WHEN** l'utilisateur la choisit pour ce poste
- **THEN** ce navigateur l'utilise et les autres postes gardent le réglage général

#### Scenario: Retour au réglage général
- **WHEN** l'utilisateur efface le choix propre au poste
- **THEN** le navigateur utilise de nouveau l'imprimante du réglage général

### Requirement: Impression de test
La page de réglages SHALL permettre d'imprimer une étiquette fictive avec un format choisi, et de vérifier la configuration du poste sans imprimer.

#### Scenario: Test d'un format
- **WHEN** l'administrateur lance l'impression de test du format DK-11208
- **THEN** une étiquette avec une adresse fictive est envoyée à l'imprimante

#### Scenario: Vérification sans impression
- **WHEN** l'administrateur lance la vérification du poste
- **THEN** l'extension, b-PAC, l'imprimante, le support et les champs du modèle sont contrôlés
- **AND** aucune étiquette n'est imprimée

### Requirement: Langues
L'interface du module MUST être disponible en français et en anglais.

#### Scenario: Utilisateur anglophone
- **WHEN** un utilisateur dont la langue est l'anglais ouvre la fiche expédition
- **THEN** le bouton et les messages du module sont en anglais
