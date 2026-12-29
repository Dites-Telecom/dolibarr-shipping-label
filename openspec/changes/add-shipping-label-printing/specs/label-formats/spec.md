# Spec Delta

## Purpose

Permet d'adapter l'impression au rouleau chargé dans l'imprimante en associant chaque format à un modèle d'étiquette, sans modifier le code.

## ADDED Requirements

### Requirement: Formats livrés
Le module SHALL fournir les formats DK-11208 (38 × 90 mm) et DK-22205 (continu 62 mm, coupé à 29 mm) dès son activation.

#### Scenario: Première activation
- **WHEN** un administrateur active le module pour la première fois
- **THEN** les deux formats sont disponibles et DK-11208 est le format par défaut

#### Scenario: Réactivation
- **GIVEN** des formats modifiés ou ajoutés par un administrateur
- **WHEN** le module est désactivé puis réactivé
- **THEN** ces formats et le choix du format par défaut sont conservés

### Requirement: Définition d'un format
Un format MUST comporter un nom et un modèle d'étiquette `.lbx`. Le nom du support attendu dans le pilote Brother est facultatif.

#### Scenario: Ajout d'un format
- **WHEN** un administrateur enregistre un nom et un modèle valide
- **THEN** le format apparaît dans la liste et peut devenir le format par défaut

#### Scenario: Modèle manquant
- **WHEN** un administrateur enregistre un nouveau format sans modèle
- **THEN** l'enregistrement est refusé avec un message

### Requirement: Contrôle du modèle déposé
Le système MUST refuser un fichier qui n'est pas un modèle P-touch lisible ou auquel il manque le champ `destinataire` ou `reference`.

#### Scenario: Champ absent
- **WHEN** un administrateur dépose un modèle sans champ `reference`
- **THEN** le fichier est refusé et le message cite le champ manquant

#### Scenario: Fichier d'un autre type
- **WHEN** un administrateur dépose un fichier qui n'est pas un modèle `.lbx`
- **THEN** le fichier est refusé et rien n'est conservé

### Requirement: Format par défaut
Le système MUST avoir un seul format par défaut, utilisé pour toutes les impressions depuis la fiche expédition.

#### Scenario: Changement de format par défaut
- **WHEN** un administrateur choisit DK-22205 comme format par défaut
- **THEN** l'impression suivante utilise le modèle DK-22205

#### Scenario: Suppression du format par défaut
- **WHEN** un administrateur tente de supprimer le format par défaut
- **THEN** la suppression est refusée et le message demande d'en choisir un autre d'abord

### Requirement: Contrôle du support
Lorsqu'un format précise le nom du support, le système MUST refuser l'impression si ce support n'est pas reconnu par l'imprimante choisie.

#### Scenario: Support non reconnu
- **WHEN** le nom du support d'un format n'existe pas dans le pilote de l'imprimante
- **THEN** rien n'est imprimé et le message cite le support attendu

### Requirement: Accès aux modèles
Le système MUST rendre accessibles à b-PAC uniquement les modèles des formats enregistrés.

#### Scenario: Fichier hors liste
- **WHEN** une demande vise un fichier qui n'est pas le modèle d'un format enregistré
- **THEN** le serveur répond que le fichier est introuvable
