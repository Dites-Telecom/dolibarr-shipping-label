# Spec Delta

## ADDED Requirements

### Requirement: Choix du nombre d'exemplaires
La fenêtre SHALL permettre de choisir le nombre d'exemplaires, de 1 à 10, avec la valeur du panneau d'administration préremplie. Un autre choix MUST valoir pour cette impression seulement.

#### Scenario: Valeur préremplie
- **GIVEN** un nombre d'exemplaires réglé à 2 dans le panneau d'administration
- **WHEN** l'utilisateur ouvre la fenêtre
- **THEN** le nombre d'exemplaires affiché est 2

#### Scenario: Choix ponctuel
- **WHEN** l'utilisateur imprime 5 exemplaires, puis rouvre la fenêtre
- **THEN** 5 étiquettes identiques ont été demandées à l'étiqueteuse
- **AND** la valeur du panneau d'administration est de nouveau affichée

#### Scenario: Valeur invalide
- **WHEN** le nombre d'exemplaires est vide, décimal, inférieur à 1 ou supérieur à 10
- **THEN** « Imprimer » est désactivé et un message rappelle l'intervalle autorisé

## MODIFIED Requirements

### Requirement: Fenêtre d'impression
Le bouton SHALL ouvrir une fenêtre modale ayant la présentation de la fenêtre de validation d'une expédition, avec une liste déroulante des étiqueteuses, une liste déroulante des modèles, le nombre d'exemplaires et les boutons « Imprimer » et « Annuler ».

#### Scenario: Ouverture
- **WHEN** l'utilisateur clique sur « Imprimer l'étiquette »
- **THEN** la fenêtre s'ouvre avec le numéro de l'expédition, les deux listes, le nombre d'exemplaires et les deux boutons
- **AND** rien n'est encore imprimé

#### Scenario: Annulation
- **WHEN** l'utilisateur clique sur « Annuler »
- **THEN** la fenêtre se ferme et rien n'est imprimé

#### Scenario: Poste sans b-PAC
- **WHEN** l'extension ou b-PAC est indisponible à l'ouverture
- **THEN** la fenêtre affiche la cause et l'action à effectuer, et « Imprimer » est désactivé

### Requirement: Impression depuis le poste de l'utilisateur
Le système SHALL imprimer sur l'étiqueteuse du poste qui affiche la page, sans que le serveur ait besoin d'y accéder.

#### Scenario: Impression réussie
- **GIVEN** un poste avec b-PAC, son extension et une QL-700 prête
- **WHEN** l'utilisateur clique sur « Imprimer » dans la fenêtre
- **THEN** le nombre d'exemplaires choisi dans la fenêtre est envoyé à l'étiqueteuse choisie avec le modèle choisi
- **AND** la fenêtre se ferme et un message confirme l'envoi

#### Scenario: Échec
- **WHEN** l'impression échoue
- **THEN** la fenêtre reste ouverte avec le message d'échec et les choix de l'utilisateur, pour lui permettre de recommencer

#### Scenario: Impression en cours
- **WHEN** une impression est en cours
- **THEN** les listes, le nombre d'exemplaires et les boutons sont désactivés et aucune impression supplémentaire ne peut être lancée
