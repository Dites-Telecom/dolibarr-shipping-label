# module-settings Specification

## Purpose
Fournit le panneau d'administration où régler l'imprimante, les modèles et les options d'impression, et permet de vérifier qu'un poste peut imprimer.

## Requirements

### Requirement: Identité du module
Le module MUST apparaître dans la liste des modules Dolibarr avec Dites Telecom comme éditeur et MUST dépendre du module Expéditions.

#### Scenario: Consultation de la liste des modules
- **WHEN** un administrateur consulte la fiche du module
- **THEN** l'éditeur affiché est « Dites Telecom »

#### Scenario: Module Expéditions inactif
- **WHEN** un administrateur active le module alors qu'Expéditions est inactif
- **THEN** Dolibarr applique la dépendance envers le module Expéditions

### Requirement: Panneau d'administration
Le module SHALL fournir un panneau d'administration, ouvert depuis la liste des modules, avec deux onglets : « Étiquettes » et « Contrôle d'adresse ». L'onglet « Étiquettes », ouvert en premier, SHALL contenir trois sections : imprimante, modèles d'étiquette et options d'impression.

#### Scenario: Ouverture du panneau
- **WHEN** un administrateur ouvre la configuration du module depuis la liste des modules
- **THEN** l'onglet « Étiquettes » est affiché, avec ses trois sections et les réglages en vigueur

#### Scenario: Changement d'onglet
- **WHEN** un administrateur clique sur l'onglet « Contrôle d'adresse »
- **THEN** les réglages du contrôle d'adresse sont affichés et l'onglet « Étiquettes » reste accessible

#### Scenario: Retour après un enregistrement
- **WHEN** un administrateur enregistre un réglage dans un onglet
- **THEN** le même onglet est réaffiché, et les réglages de l'autre sont inchangés

#### Scenario: Poste sans b-PAC
- **WHEN** un administrateur ouvre le panneau depuis un poste sans b-PAC
- **THEN** tous les réglages restent consultables et modifiables
- **AND** un message signale, dans l'onglet « Étiquettes », que la détection, l'aperçu et le test sont indisponibles sur ce poste

### Requirement: Accès au panneau
Le système MUST réserver le panneau et toutes ses actions aux administrateurs.

#### Scenario: Utilisateur non administrateur
- **WHEN** un utilisateur non administrateur ouvre le panneau ou envoie directement une de ses actions
- **THEN** l'accès est refusé et aucun réglage n'est modifié

### Requirement: Choix de l'imprimante par défaut
Le panneau SHALL permettre de choisir l'imprimante présélectionnée dans la fenêtre d'impression de tous les postes, dans la liste des imprimantes compatibles détectées ou en saisissant son nom.

#### Scenario: Valeur initiale
- **WHEN** le module vient d'être activé pour la première fois
- **THEN** l'imprimante par défaut est `Brother QL-700`

#### Scenario: Imprimantes détectées
- **WHEN** l'administrateur ouvre le panneau depuis un poste où b-PAC fonctionne
- **THEN** les imprimantes compatibles installées sur ce poste lui sont proposées

#### Scenario: Saisie d'un nom
- **WHEN** l'administrateur saisit le nom d'une imprimante absente de son poste
- **THEN** ce nom est enregistré et un avertissement indique qu'elle n'a pas été trouvée sur ce poste

#### Scenario: Nom vide
- **WHEN** l'administrateur enregistre un nom d'imprimante vide
- **THEN** l'enregistrement est refusé avec un message

### Requirement: État de l'imprimante
Le panneau SHALL indiquer, pour le poste qui l'affiche, si l'imprimante par défaut est installée et en ligne.

#### Scenario: Imprimante en ligne
- **WHEN** l'imprimante par défaut est installée et en ligne sur ce poste
- **THEN** le panneau l'indique en précisant qu'il s'agit de l'état vu depuis ce poste

#### Scenario: Imprimante hors ligne ou absente
- **WHEN** l'imprimante par défaut est hors ligne ou n'est pas installée sur ce poste
- **THEN** le panneau indique lequel des deux cas s'applique

### Requirement: Options d'impression
Le panneau SHALL permettre de régler le nombre d'exemplaires, de 1 à 10, et la coupe automatique.

#### Scenario: Valeurs initiales
- **WHEN** le module vient d'être activé pour la première fois
- **THEN** les réglages sont un exemplaire et coupe automatique active

#### Scenario: Nombre d'exemplaires invalide
- **WHEN** un administrateur saisit une valeur hors de l'intervalle de 1 à 10
- **THEN** l'enregistrement est refusé avec un message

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

### Requirement: Langues
L'interface du module MUST être disponible en français et en anglais.

#### Scenario: Utilisateur anglophone
- **WHEN** un utilisateur dont la langue est l'anglais ouvre la fiche expédition
- **THEN** le bouton, la fenêtre d'impression et les messages du module sont en anglais

### Requirement: Appel direct des fichiers du module
Un fichier du module qui n'est pas une page MUST s'arrêter sans action ni message lorsqu'il est appelé par son URL.

#### Scenario: Fichier de classe
- **WHEN** un visiteur ouvre l'URL d'un fichier de `class/`, de `lib/` ou de `core/modules/`
- **THEN** la réponse est vide, sans erreur PHP ni chemin du serveur, même si PHP affiche ses erreurs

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

### Requirement: Activation du contrôle d'adresse
L'onglet « Contrôle d'adresse » SHALL permettre d'activer ou de désactiver le contrôle d'adresse. Le contrôle MUST être disponible dans les formulaires seulement s'il est activé et si une clé est enregistrée.

#### Scenario: Valeur initiale
- **WHEN** le module vient d'être activé pour la première fois, ou mis à jour depuis une version sans cette fonction
- **THEN** le contrôle d'adresse est désactivé et absent des formulaires

#### Scenario: Activation avec une clé
- **GIVEN** une clé enregistrée
- **WHEN** un administrateur active le contrôle d'adresse
- **THEN** le lien de vérification apparaît dans les formulaires concernés

#### Scenario: Activation sans clé
- **WHEN** le contrôle d'adresse est activé alors qu'aucune clé n'est enregistrée
- **THEN** l'onglet signale que la clé manque et le lien n'apparaît pas dans les formulaires

#### Scenario: Désactivation puis réactivation
- **GIVEN** un contrôle d'adresse actif et une clé enregistrée
- **WHEN** un administrateur le désactive, puis le réactive
- **THEN** le lien disparaît, puis réapparaît sans que la clé soit à saisir de nouveau

### Requirement: Clé de l'API La Poste
L'onglet « Contrôle d'adresse » SHALL permettre d'enregistrer, de remplacer et de retirer la clé de l'API La Poste. La clé MUST être chiffrée dans la base et ne MUST jamais être affichée ni renvoyée au navigateur après son enregistrement.

#### Scenario: Enregistrement
- **WHEN** un administrateur enregistre une clé
- **THEN** l'onglet indique qu'une clé est enregistrée, sans la montrer, et la base n'en contient qu'une forme chiffrée

#### Scenario: Champ laissé vide
- **GIVEN** une clé enregistrée
- **WHEN** un administrateur enregistre l'onglet sans saisir de clé
- **THEN** la clé en place est conservée

#### Scenario: Retrait
- **WHEN** un administrateur retire la clé
- **THEN** le lien de vérification disparaît des formulaires

#### Scenario: Information sur le service
- **WHEN** un administrateur ouvre l'onglet
- **THEN** il indique où obtenir une clé, et que les adresses vérifiées sont transmises à La Poste
