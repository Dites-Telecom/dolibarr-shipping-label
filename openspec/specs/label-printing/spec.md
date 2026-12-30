# label-printing Specification

## Purpose
Permet d'imprimer une étiquette depuis la fiche expédition sur l'imprimante Brother branchée au poste de l'utilisateur.

## Requirements

### Requirement: Bouton d'impression sur la fiche expédition
Le système SHALL proposer le bouton « Imprimer l'étiquette » sur la fiche d'une expédition validée, en cours ou clôturée.

#### Scenario: Expédition validée
- **WHEN** un utilisateur autorisé ouvre la fiche d'une expédition validée
- **THEN** le bouton « Imprimer l'étiquette » est affiché

#### Scenario: Expédition clôturée
- **WHEN** un utilisateur autorisé ouvre la fiche d'une expédition clôturée
- **THEN** le bouton est affiché, pour permettre une réimpression

#### Scenario: Brouillon ou expédition annulée
- **WHEN** l'expédition est à l'état de brouillon ou annulée
- **THEN** le bouton n'est pas affiché

### Requirement: Droit d'imprimer
Le système MUST réserver l'impression aux utilisateurs internes qui ont le droit de consulter les expéditions, et MUST vérifier ce droit côté serveur.

#### Scenario: Utilisateur sans droit
- **WHEN** un utilisateur sans droit de consultation demande directement les données d'une étiquette
- **THEN** le serveur refuse la demande et ne renvoie aucune adresse

#### Scenario: Expédition d'une autre entité
- **WHEN** un utilisateur demande les données d'une expédition à laquelle son entité n'a pas accès
- **THEN** le serveur refuse la demande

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

### Requirement: Choix de l'étiqueteuse
La fenêtre SHALL proposer les étiqueteuses compatibles installées sur le poste, avec celle du panneau d'administration présélectionnée. Un autre choix MUST valoir pour cette impression seulement.

#### Scenario: Étiqueteuse configurée présente
- **WHEN** l'étiqueteuse du panneau d'administration est installée sur le poste
- **THEN** elle est présélectionnée

#### Scenario: Étiqueteuse configurée absente
- **WHEN** l'étiqueteuse du panneau d'administration n'est pas installée sur le poste
- **THEN** aucune étiqueteuse n'est présélectionnée et un message cite celle qui est attendue
- **AND** « Imprimer » reste désactivé jusqu'à ce que l'utilisateur en choisisse une

#### Scenario: Choix ponctuel
- **WHEN** l'utilisateur imprime avec une autre étiqueteuse, puis rouvre la fenêtre
- **THEN** l'étiqueteuse du panneau d'administration est de nouveau présélectionnée

### Requirement: Choix du modèle
La fenêtre SHALL proposer les modèles actifs, avec le modèle par défaut du panneau d'administration présélectionné. Un autre choix MUST valoir pour cette impression seulement.

#### Scenario: Plusieurs modèles actifs
- **WHEN** DK-22205 et DK-11208 sont actifs et que DK-22205 est le modèle par défaut
- **THEN** les deux sont proposés et DK-22205 est présélectionné

#### Scenario: Un seul modèle actif
- **WHEN** un seul modèle est actif
- **THEN** la fenêtre s'ouvre avec ce modèle présélectionné

#### Scenario: Choix ponctuel
- **WHEN** l'utilisateur imprime avec un autre modèle que celui par défaut
- **THEN** cette impression utilise le modèle choisi et le modèle par défaut reste inchangé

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

### Requirement: Expédition inchangée
L'impression MUST laisser inchangés l'expédition, son statut et les stocks.

#### Scenario: État après impression
- **WHEN** une étiquette vient d'être imprimée
- **THEN** le statut, les lignes et les mouvements de stock de l'expédition sont identiques à ceux d'avant l'impression

### Requirement: Messages d'échec
Le système MUST afficher un message propre à chaque cause d'échec détectable, avec l'action à effectuer, et ne MUST PAS annoncer de réussite dans ce cas.

#### Scenario: Extension absente
- **WHEN** l'extension Brother b-PAC n'est pas détectée dans le navigateur
- **THEN** le message demande de l'installer et de recharger la page

#### Scenario: Composant b-PAC absent
- **WHEN** l'extension répond mais ne peut pas joindre b-PAC
- **THEN** le message demande d'installer le composant client b-PAC 32 bits

#### Scenario: Imprimante introuvable
- **WHEN** l'étiqueteuse choisie n'est plus installée au moment d'imprimer
- **THEN** le message cite son nom et demande d'en choisir une autre

#### Scenario: Imprimante hors ligne
- **WHEN** l'imprimante est installée mais hors ligne
- **THEN** le message demande de vérifier son alimentation et son câble

#### Scenario: Modèle inaccessible
- **WHEN** b-PAC ne peut pas ouvrir le modèle d'étiquette
- **THEN** le message cite le modèle concerné

#### Scenario: Absence de réponse
- **WHEN** l'extension ne répond pas à une demande dans les 15 secondes
- **THEN** l'impression est abandonnée, un message l'indique et les boutons de la fenêtre redeviennent utilisables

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
