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
Le bouton SHALL ouvrir une fenêtre modale ayant la présentation de la fenêtre de validation d'une expédition, avec une liste déroulante des étiqueteuses, le rouleau chargé, une liste déroulante des modèles, le nombre d'exemplaires, l'aperçu replié et les boutons « Imprimer » et « Annuler ».

#### Scenario: Ouverture
- **WHEN** l'utilisateur clique sur « Imprimer l'étiquette »
- **THEN** la fenêtre s'ouvre avec le numéro de l'expédition, les deux listes, le rouleau chargé, le nombre d'exemplaires, l'aperçu replié et les deux boutons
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
La fenêtre SHALL proposer les modèles actifs. Lorsque l'option de choix selon le rouleau est inactive, le modèle par défaut général du panneau d'administration MUST être présélectionné. Un autre choix MUST valoir pour cette impression seulement.

#### Scenario: Plusieurs modèles actifs
- **GIVEN** l'option de choix selon le rouleau inactive
- **WHEN** DK-22205 et DK-11208 sont actifs et que DK-22205 est le modèle par défaut
- **THEN** les deux sont proposés et DK-22205 est présélectionné

#### Scenario: Un seul modèle actif
- **GIVEN** l'option de choix selon le rouleau inactive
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

#### Scenario: Composant b-PAC absent ou interrompu
- **WHEN** l'extension répond mais ne peut pas joindre b-PAC
- **THEN** le message demande de redémarrer complètement le navigateur, puis d'installer le composant client b-PAC 32 bits si l'erreur persiste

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

### Requirement: Rouleau chargé
La fenêtre SHALL afficher, sous l'étiqueteuse choisie, le rouleau que celle-ci contient, lu à l'ouverture et à chaque changement d'étiqueteuse. L'utilisateur MUST pouvoir demander une nouvelle lecture sans fermer la fenêtre.

#### Scenario: Rouleau lu
- **GIVEN** une QL-700 chargée en étiquettes de 38 × 90 mm
- **WHEN** l'utilisateur ouvre la fenêtre avec cette étiqueteuse
- **THEN** le rouleau de 38 × 90 mm est affiché sous l'étiqueteuse

#### Scenario: Autre étiqueteuse
- **WHEN** l'utilisateur choisit une QL-720NW chargée en rouleau continu de 62 mm
- **THEN** le rouleau affiché devient celui de 62 mm

#### Scenario: Rouleau remplacé
- **GIVEN** la fenêtre ouverte
- **WHEN** l'utilisateur change le rouleau de l'étiqueteuse, puis demande une nouvelle lecture
- **THEN** le nouveau rouleau est affiché et la liste des modèles en tient compte

#### Scenario: Aucun rouleau détecté
- **WHEN** l'étiqueteuse est éteinte ou ne contient pas de rouleau
- **THEN** la fenêtre indique qu'aucun rouleau n'est détecté et demande de vérifier l'alimentation, le rouleau et le capot
- **AND** « Imprimer » est désactivé jusqu'à ce qu'une nouvelle lecture trouve un rouleau

#### Scenario: Lecture en cours
- **WHEN** le rouleau est en cours de lecture
- **THEN** « Imprimer » est désactivé jusqu'à la fin de la lecture

### Requirement: Rouleau attendu dans la liste des modèles
La liste des modèles SHALL indiquer le rouleau attendu par chaque modèle. Les modèles incompatibles avec le rouleau lu MUST rester visibles sans pouvoir être choisis.

#### Scenario: Libellés
- **WHEN** DK-22205 et DK-11208 sont actifs
- **THEN** la liste indique un rouleau continu de 62 mm pour le premier et de 38 × 90 mm pour le second

#### Scenario: Modèle incompatible
- **WHEN** l'étiqueteuse contient des étiquettes de 38 × 90 mm
- **THEN** DK-22205 est affiché dans la liste mais ne peut pas être choisi

#### Scenario: Aucun rouleau détecté
- **WHEN** aucun rouleau n'est détecté
- **THEN** tous les modèles actifs peuvent être choisis, par exemple pour en voir l'aperçu

### Requirement: Présélection selon le rouleau chargé
Lorsque l'option de choix selon le rouleau est active, le modèle présélectionné MUST être le modèle par défaut du rouleau lu ou, à défaut, le seul modèle actif compatible. Dans les autres cas, aucun modèle ne MUST être présélectionné, pas même le modèle par défaut général.

#### Scenario: Modèle par défaut du rouleau
- **GIVEN** DK-11208 défini comme modèle par défaut du rouleau de 38 × 90 mm
- **WHEN** l'utilisateur ouvre la fenêtre avec une étiqueteuse chargée de ce rouleau
- **THEN** DK-11208 est présélectionné

#### Scenario: Un seul modèle compatible
- **WHEN** le rouleau n'a pas de modèle par défaut et qu'un seul modèle actif lui correspond
- **THEN** ce modèle est présélectionné

#### Scenario: Plusieurs modèles compatibles
- **WHEN** le rouleau n'a pas de modèle par défaut et que plusieurs modèles actifs lui correspondent
- **THEN** aucun modèle n'est présélectionné et « Imprimer » est désactivé jusqu'à ce que l'utilisateur en choisisse un

#### Scenario: Aucun modèle compatible
- **WHEN** aucun modèle actif ne correspond au rouleau lu
- **THEN** aucun modèle n'est présélectionné, un message cite le rouleau concerné et « Imprimer » est désactivé

#### Scenario: Aucun rouleau détecté
- **WHEN** aucun rouleau n'est détecté
- **THEN** aucun modèle n'est présélectionné

### Requirement: Réévaluation du modèle présélectionné
Lorsque l'option de choix selon le rouleau est active, le système MUST réévaluer le modèle présélectionné à chaque changement d'étiqueteuse, même après un choix manuel.

#### Scenario: Changement d'étiqueteuse
- **GIVEN** DK-11208 et DK-22205 modèles par défaut de leurs rouleaux respectifs, et DK-11208 présélectionné pour la QL-700
- **WHEN** l'utilisateur choisit la QL-720NW, chargée en 62 mm
- **THEN** DK-22205 devient le modèle sélectionné

#### Scenario: Choix manuel puis changement d'étiqueteuse
- **GIVEN** un modèle choisi à la main
- **WHEN** l'utilisateur change d'étiqueteuse
- **THEN** le modèle sélectionné est celui prévu pour le rouleau de la nouvelle étiqueteuse

#### Scenario: Nouvelle lecture du même rouleau
- **GIVEN** un modèle compatible choisi à la main
- **WHEN** l'utilisateur demande une nouvelle lecture et que le rouleau n'a pas changé
- **THEN** son choix est conservé

#### Scenario: Nouvelle lecture d'un autre rouleau
- **WHEN** une nouvelle lecture indique un rouleau différent
- **THEN** le modèle est réévalué comme lors d'un changement d'étiqueteuse

### Requirement: Impression refusée avec un autre rouleau
Le système MUST refuser l'impression lorsque le rouleau lu ne correspond pas à celui du modèle ou qu'aucun rouleau n'est détecté, que l'option de choix selon le rouleau soit active ou non. Il MUST relire le rouleau juste avant d'imprimer.

#### Scenario: Discordance dans la fenêtre
- **GIVEN** l'option inactive et DK-22205 modèle par défaut général
- **WHEN** l'utilisateur ouvre la fenêtre avec une étiqueteuse chargée en 38 × 90 mm
- **THEN** « Imprimer » est désactivé et un message cite le modèle, le rouleau attendu et le rouleau chargé

#### Scenario: Rouleau changé juste avant l'impression
- **GIVEN** un rouleau compatible à l'ouverture de la fenêtre
- **WHEN** le rouleau est remplacé par un autre format, puis que l'utilisateur clique sur « Imprimer »
- **THEN** rien n'est envoyé à l'étiqueteuse, le message d'échec cite les deux rouleaux et le rouleau affiché est mis à jour

#### Scenario: Rouleau retiré juste avant l'impression
- **WHEN** l'étiqueteuse est éteinte ou vidée après l'ouverture de la fenêtre, puis que l'utilisateur clique sur « Imprimer »
- **THEN** rien n'est envoyé à l'étiqueteuse et le message indique qu'aucun rouleau n'est détecté

#### Scenario: Format inconnu du module
- **WHEN** un rouleau est détecté, mais que le module ne connaît pas son format ou celui du modèle
- **THEN** l'impression n'est pas refusée pour cette raison

#### Scenario: Variante d'un même rouleau
- **WHEN** le modèle utilise un format imprimé en plusieurs bandes sur un rouleau de 62 mm, et que l'étiqueteuse contient un rouleau continu de 62 mm
- **THEN** le modèle est considéré comme compatible

### Requirement: Aperçu avant impression
La fenêtre SHALL proposer une section pliable, fermée à l'ouverture, qui affiche l'image de l'étiquette avec son contenu réel et le modèle choisi. L'aperçu ne MUST rien imprimer et MUST rester facultatif.

#### Scenario: Ouverture de l'aperçu
- **WHEN** l'utilisateur déplie la section avec un modèle choisi
- **THEN** l'étiquette est affichée avec l'adresse et la référence qui seraient imprimées
- **AND** les choix et les boutons de la fenêtre restent utilisables

#### Scenario: Changement de modèle
- **GIVEN** l'aperçu affiché
- **WHEN** le modèle choisi change
- **THEN** l'aperçu montre l'étiquette avec le nouveau modèle

#### Scenario: Aucun modèle choisi
- **WHEN** l'utilisateur déplie la section sans modèle choisi
- **THEN** un texte lui demande d'en choisir un

#### Scenario: Aperçu non demandé
- **WHEN** l'utilisateur imprime sans déplier la section
- **THEN** l'adresse n'est demandée au serveur que pour l'impression

#### Scenario: Échec de l'aperçu
- **WHEN** l'aperçu échoue, ou que le serveur refuse les données de l'étiquette
- **THEN** la cause est affichée dans la section et aucune image précédente ne reste visible
- **AND** cet échec ne désactive pas « Imprimer »

#### Scenario: Fenêtre rouverte pour un autre destinataire
- **GIVEN** un aperçu affiché pour un premier contact, puis la fenêtre fermée
- **WHEN** l'utilisateur ouvre la fenêtre pour un second contact
- **THEN** la section est fermée et l'étiquette du premier contact n'est jamais affichée
