# Spec Delta

## ADDED Requirements

### Requirement: Appel direct des fichiers du module
Un fichier du module qui n'est pas une page MUST s'arrêter sans action ni message lorsqu'il est appelé par son URL.

#### Scenario: Fichier de classe
- **WHEN** un visiteur ouvre l'URL d'un fichier de `class/`, de `lib/` ou de `core/modules/`
- **THEN** la réponse est vide, sans erreur PHP ni chemin du serveur, même si PHP affiche ses erreurs
