# Spec Delta

## ADDED Requirements

### Requirement: Protection des contacts privés
Le système MUST refuser à un utilisateur l'adresse du contact privé d'un autre utilisateur, sur toutes les versions de Dolibarr acceptées par le module. Ce refus ne MUST PAS dépendre du seul contrôle de Dolibarr.

#### Scenario: Contact privé d'un autre utilisateur
- **GIVEN** un Dolibarr 24.0.0 et un contact privé créé par un autre utilisateur
- **WHEN** un utilisateur interne autorisé à lire les contacts demande l'étiquette de ce contact, ou sa reprise dans une adresse libre
- **THEN** le serveur refuse la demande et ne renvoie aucune adresse

#### Scenario: Son propre contact privé
- **WHEN** un utilisateur autorisé à lire les contacts demande l'étiquette d'un contact privé qu'il a créé
- **THEN** l'étiquette lui est fournie

#### Scenario: Icône d'un contact privé
- **WHEN** l'icône d'impression serait affichée pour le contact privé d'un autre utilisateur
- **THEN** elle n'est pas affichée
