# Spec Delta

## ADDED Requirements

### Requirement: Aperçu de l'adresse libre
La page SHALL proposer le même aperçu pliable que la fenêtre d'impression, avec l'adresse saisie. L'adresse ne MUST être ni enregistrée, ni journalisée, ni placée dans l'URL d'une requête d'aperçu.

#### Scenario: Adresse complète
- **WHEN** l'utilisateur déplie l'aperçu après avoir saisi une adresse complète
- **THEN** l'étiquette est affichée avec cette adresse, écrite comme à l'impression

#### Scenario: Adresse corrigée
- **GIVEN** l'aperçu affiché
- **WHEN** l'utilisateur modifie un champ de l'adresse puis le quitte
- **THEN** l'aperçu montre l'adresse corrigée

#### Scenario: Adresse incomplète
- **WHEN** l'aperçu est déplié alors qu'un champ obligatoire est vide
- **THEN** la section cite le champ à compléter et n'affiche aucune étiquette

#### Scenario: Reprise d'un tiers
- **GIVEN** l'aperçu affiché
- **WHEN** l'utilisateur choisit un autre tiers ou un autre contact
- **THEN** l'aperçu montre la nouvelle adresse

## MODIFIED Requirements

### Requirement: Impression depuis la page
La page SHALL proposer les mêmes étiqueteuses, rouleau chargé, modèles, nombre d'exemplaires, règles de présélection, contrôle du rouleau et messages d'échec que la fenêtre d'impression.

#### Scenario: Impression réussie
- **WHEN** l'utilisateur clique sur « Imprimer » avec une adresse complète et une étiqueteuse prête
- **THEN** le nombre d'exemplaires choisi est envoyé à l'étiqueteuse et un message confirme l'envoi
- **AND** le formulaire reste rempli

#### Scenario: Poste sans b-PAC
- **WHEN** l'extension ou b-PAC est indisponible à l'ouverture de la page
- **THEN** la page affiche la cause et l'action à effectuer, et « Imprimer » est désactivé

#### Scenario: Impression en cours
- **WHEN** une impression est en cours
- **THEN** « Imprimer » est désactivé et aucune impression supplémentaire ne peut être lancée

#### Scenario: Autre rouleau chargé
- **WHEN** le rouleau lu ne correspond pas au modèle choisi
- **THEN** « Imprimer » est désactivé, le message cite les deux rouleaux et l'adresse saisie est conservée
