# Spec Delta

## ADDED Requirements

### Requirement: Option de choix du modèle selon le rouleau
Le panneau SHALL proposer l'option « Choisir le modèle selon le rouleau chargé ». Les modèles par défaut par rouleau MUST être affichés seulement lorsqu'elle est active.

#### Scenario: Valeur initiale
- **WHEN** le module vient d'être activé pour la première fois, ou mis à jour depuis une version sans cette option
- **THEN** l'option est inactive et le modèle par défaut général est présélectionné à l'impression comme auparavant

#### Scenario: Activation
- **WHEN** un administrateur active l'option
- **THEN** le panneau affiche une ligne pour chaque rouleau attendu par au moins un modèle actif

#### Scenario: Désactivation puis réactivation
- **GIVEN** des modèles par défaut choisis pour plusieurs rouleaux
- **WHEN** un administrateur désactive l'option, puis la réactive
- **THEN** ces choix sont de nouveau affichés, tant que les modèles sont actifs et prévus pour ces rouleaux

#### Scenario: Poste sans b-PAC
- **WHEN** un administrateur utilise un poste sans b-PAC
- **THEN** il peut activer l'option et choisir les modèles par défaut par rouleau

## MODIFIED Requirements

### Requirement: Impression de test
Le panneau SHALL permettre d'imprimer une étiquette fictive avec n'importe quel modèle de la liste, actif ou non, si l'imprimante par défaut contient le rouleau attendu.

#### Scenario: Test d'un modèle
- **WHEN** l'administrateur lance l'impression de test du modèle DK-22205
- **THEN** une étiquette avec une adresse fictive est envoyée à l'imprimante par défaut

#### Scenario: Autre rouleau chargé
- **WHEN** l'administrateur lance l'impression de test de DK-22205 alors que l'imprimante contient des étiquettes de 38 × 90 mm
- **THEN** rien n'est imprimé et le message cite le rouleau attendu et le rouleau chargé

### Requirement: Vérification du poste
Le panneau SHALL permettre de vérifier la configuration du poste sans imprimer. La vérification MUST porter sur le modèle qui serait présélectionné à l'impression ou, si aucun ne l'est, sur le modèle par défaut général.

#### Scenario: Vérification sans impression
- **WHEN** l'administrateur lance la vérification du poste
- **THEN** l'extension, b-PAC, l'imprimante, le support et les champs du modèle vérifié sont contrôlés, avec un résultat pour chacun
- **AND** aucune étiquette n'est imprimée

#### Scenario: Option de choix selon le rouleau active
- **GIVEN** l'option active, une imprimante chargée en 38 × 90 mm et DK-11208 modèle par défaut de ce rouleau
- **WHEN** l'administrateur lance la vérification du poste
- **THEN** le modèle vérifié est DK-11208 et son nom est affiché

#### Scenario: Rouleau différent
- **WHEN** le rouleau chargé ne correspond pas au modèle vérifié
- **THEN** l'étape du support échoue et son message cite les deux rouleaux
