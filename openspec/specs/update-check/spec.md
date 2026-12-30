# update-check Specification

## Purpose
Permet à un administrateur de savoir, depuis la liste des modules de Dolibarr, qu'une version plus récente du module a été publiée.

## Requirements

### Requirement: Signalement d'une nouvelle version
Le module SHALL participer à la recherche de mises à jour des modules externes de Dolibarr et y signaler la dernière version publiée lorsqu'elle est plus récente que la version installée.

#### Scenario: Version plus récente disponible
- **WHEN** la version 1.1.0 est installée et active, que la 1.2.0 est publiée et que l'administrateur recherche les mises à jour
- **THEN** Dolibarr signale que la version 1.2.0 est disponible

#### Scenario: Module à jour
- **WHEN** la version installée est la dernière publiée et que l'administrateur recherche les mises à jour
- **THEN** aucune mise à jour n'est signalée pour le module

### Requirement: Versions annoncées
Le module MUST n'annoncer que des versions dont la release est publiée avec son ZIP.

#### Scenario: Release en échec
- **WHEN** le tag de la version 1.2.0 existe mais que sa release n'est pas encore publiée
- **THEN** la version précédente reste annoncée comme la dernière

### Requirement: Absence de fausse alerte
Le module MUST ne pas signaler de mise à jour lorsque la dernière version ne peut pas être lue.

#### Scenario: Information introuvable
- **WHEN** aucune release n'est publiée ou que son fichier de version est absent
- **THEN** aucune mise à jour n'est signalée pour le module

#### Scenario: Serveur sans accès à GitHub
- **WHEN** le serveur Dolibarr ne peut pas joindre GitHub
- **THEN** aucune mise à jour n'est signalée et le module reste utilisable

### Requirement: Recherche à la demande
Le module MUST ne contacter GitHub que lorsque Dolibarr recherche les mises à jour des modules, et MUST ne lui transmettre aucune donnée de Dolibarr ni de ses clients.

#### Scenario: Utilisation courante
- **WHEN** un utilisateur imprime une étiquette ou qu'un administrateur ouvre le panneau du module
- **THEN** le serveur n'envoie aucune requête à GitHub
