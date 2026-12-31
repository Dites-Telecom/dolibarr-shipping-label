# free-label-printing Specification

## Purpose
Permet d'imprimer, depuis le menu Outils, une étiquette portant une adresse saisie librement ou reprise d'un tiers puis corrigée.

## Requirements

### Requirement: Page « Imprimer des étiquettes »
Le système SHALL proposer dans le menu Outils une entrée « Imprimer des étiquettes », qui ouvre une page ayant la présentation de « Imprimer des codes-barres ». La saisie et l'impression MUST se faire dans cette page, sans fenêtre modale, avec « Imprimer » pour seul bouton d'action.

#### Scenario: Ouverture
- **WHEN** un utilisateur interne choisit Outils > « Imprimer des étiquettes »
- **THEN** la page affiche le formulaire d'adresse, puis l'étiqueteuse, le modèle et le nombre d'exemplaires, et enfin « Imprimer »

#### Scenario: Module désactivé
- **WHEN** le module est désactivé
- **THEN** l'entrée de menu n'est pas affichée et la page est refusée

### Requirement: Accès à la page
Le système MUST réserver la page et ses données aux utilisateurs internes, sans exiger d'autre droit.

#### Scenario: Utilisateur interne sans droit particulier
- **WHEN** un utilisateur interne n'a accès ni aux tiers ni aux expéditions
- **THEN** il peut saisir une adresse et l'imprimer

#### Scenario: Utilisateur externe
- **WHEN** un utilisateur externe demande directement la page ou une étiquette
- **THEN** le serveur refuse la demande

### Requirement: Champs de l'adresse
Le formulaire SHALL proposer un choix Particulier ou Professionnel, puis les champs correspondant aux lignes conseillées par La Poste. Seuls les champs du choix actif MUST être imprimés.

#### Scenario: Particulier
- **WHEN** « Particulier » est choisi, ce qui est le cas à l'ouverture
- **THEN** les champs sont, dans l'ordre : civilité, prénom et nom ; appartement ou étage ; bâtiment ou résidence ; numéro et voie ; lieu-dit ou boîte postale ; code postal et ville ; pays

#### Scenario: Professionnel
- **WHEN** « Professionnel » est choisi
- **THEN** les deux premières lignes sont la raison sociale, puis le destinataire ou le service, et les autres champs sont identiques

#### Scenario: Changement de choix
- **GIVEN** un appartement saisi pour un particulier
- **WHEN** l'utilisateur choisit « Professionnel » et imprime
- **THEN** l'appartement n'est pas imprimé et l'adresse commune aux deux choix est conservée

### Requirement: Listes et suggestions de Dolibarr
Le formulaire SHALL utiliser les dictionnaires de Dolibarr pour la civilité et le pays, et ses suggestions habituelles pour le code postal et la ville.

#### Scenario: Pays à l'ouverture
- **WHEN** la page s'ouvre
- **THEN** le pays de la société configurée dans Dolibarr est présélectionné

#### Scenario: Choix d'une suggestion
- **WHEN** l'utilisateur choisit une suggestion de code postal
- **THEN** la ville et le pays correspondants sont remplis

#### Scenario: Suggestions indisponibles
- **WHEN** Dolibarr ne propose aucune suggestion à cet utilisateur
- **THEN** le code postal et la ville peuvent être saisis à la main

### Requirement: Département ou État
Le formulaire SHALL afficher la liste des départements ou États seulement pour les pays dont l'adresse Dolibarr comporte cette information.

#### Scenario: Adresse en France
- **WHEN** le pays est la France
- **THEN** le département n'est ni affiché ni imprimé

#### Scenario: Adresse aux États-Unis
- **WHEN** le pays est les États-Unis
- **THEN** la liste des États est affichée et l'État choisi est imprimé à la place prévue par Dolibarr

### Requirement: Reprise d'un tiers ou d'un contact
La page SHALL permettre de préremplir le formulaire depuis un tiers, puis depuis l'un de ses contacts, dès leur sélection. Tous les champs MUST rester modifiables et les fiches MUST rester inchangées.

#### Scenario: Tiers professionnel
- **WHEN** l'utilisateur choisit un tiers qui n'est pas un particulier
- **THEN** « Professionnel » est choisi, et la raison sociale et l'adresse du tiers sont remplies

#### Scenario: Tiers particulier
- **WHEN** l'utilisateur choisit un tiers de type Particulier
- **THEN** « Particulier » est choisi et le nom complet du tiers est placé dans le nom, sans prénom ni civilité

#### Scenario: Contact d'un tiers professionnel
- **WHEN** l'utilisateur choisit ensuite un contact de ce tiers
- **THEN** la raison sociale est conservée et la civilité, le prénom et le nom du contact remplissent la deuxième ligne

#### Scenario: Contact d'un tiers particulier
- **WHEN** l'utilisateur choisit un contact d'un tiers particulier
- **THEN** la civilité, le prénom et le nom du contact remplacent le nom du tiers

#### Scenario: Adresse du contact
- **WHEN** le contact choisi a une rue ou une ville
- **THEN** son adresse est reprise ; dans le cas contraire, celle du tiers l'est

#### Scenario: Correction avant impression
- **WHEN** l'utilisateur corrige l'adresse reprise, puis imprime
- **THEN** l'étiquette porte l'adresse corrigée et la fiche garde l'adresse d'origine

#### Scenario: Nouvelle sélection
- **WHEN** l'utilisateur choisit un autre tiers
- **THEN** tout le formulaire est remplacé, corrections comprises
- **AND** si la sélection est simplement vidée, les champs restent tels quels

### Requirement: Répartition de l'adresse reprise
Le système MUST répartir toutes les lignes de l'adresse enregistrée entre les champs du formulaire, sans en perdre.

#### Scenario: Une seule ligne
- **WHEN** l'adresse est `12 rue de l'Église`
- **THEN** elle est placée dans le numéro et la voie

#### Scenario: Ligne commençant par un numéro
- **WHEN** l'adresse est `Résidence du Parc`, `12 rue de l'Église`, `BP 18`
- **THEN** ces lignes sont placées dans le bâtiment, dans le numéro et la voie, puis dans le lieu-dit ou la boîte postale

#### Scenario: Aucun numéro
- **WHEN** l'adresse est `Zone industrielle`, `Rue des Artisans`
- **THEN** la dernière ligne est placée dans le numéro et la voie, et la précédente dans le bâtiment

#### Scenario: Plus de lignes que de champs
- **WHEN** l'adresse a plus de lignes que le formulaire n'a de champs pour les recevoir
- **THEN** les lignes en trop sont regroupées dans le champ le plus proche, dans leur ordre d'origine

### Requirement: Droits sur les tiers et les contacts
Le système MUST limiter la reprise aux tiers et aux contacts que l'utilisateur peut consulter, y compris lorsqu'il ne peut voir que ses propres tiers, et MUST le vérifier côté serveur.

#### Scenario: Utilisateur limité à ses tiers
- **GIVEN** un utilisateur qui ne peut voir que les tiers dont il est commercial
- **WHEN** il ouvre la liste des tiers
- **THEN** seuls ses tiers sont proposés

#### Scenario: Demande directe
- **WHEN** cet utilisateur demande directement les données du tiers d'un autre commercial, ou de l'un de ses contacts
- **THEN** le serveur refuse la demande et ne renvoie ni nom ni adresse

#### Scenario: Sans droit sur les tiers
- **WHEN** l'utilisateur n'a pas le droit de lire les tiers
- **THEN** la reprise n'est pas proposée et la saisie manuelle reste possible

#### Scenario: Sans droit sur les contacts
- **WHEN** l'utilisateur peut lire les tiers mais pas les contacts
- **THEN** seul le choix du tiers est proposé

### Requirement: Champs obligatoires
Le système MUST refuser l'impression s'il manque le nom ou la raison sociale, le numéro et la voie, la ville, ou le code postal d'une adresse en France, outre-mer compris. Une boîte postale ou un lieu-dit MUST pouvoir remplacer la voie.

#### Scenario: Champ manquant
- **WHEN** l'utilisateur clique sur « Imprimer » sans avoir saisi la ville
- **THEN** rien n'est imprimé et un message cite le champ à compléter

#### Scenario: Boîte postale
- **WHEN** la voie est vide et le lieu-dit ou la boîte postale contient `BP 18`
- **THEN** l'impression est possible

#### Scenario: Pays sans code postal
- **WHEN** le pays n'est pas la France et le code postal est vide
- **THEN** l'impression est possible

### Requirement: Avertissement de longueur
La page SHALL avertir l'utilisateur lorsqu'une ligne à imprimer dépasse 38 caractères, espaces compris, sans empêcher l'impression ni tronquer la ligne.

#### Scenario: Ligne trop longue
- **WHEN** le numéro et la voie comptent 45 caractères
- **THEN** un avertissement cite la ligne concernée et « Imprimer » reste utilisable

#### Scenario: Ligne corrigée
- **WHEN** l'utilisateur ramène la ligne à 38 caractères ou moins
- **THEN** l'avertissement disparaît

### Requirement: Contenu de l'étiquette libre
L'étiquette MUST contenir uniquement les lignes saisies, dans l'ordre du formulaire, sans ligne vide ni référence. L'adresse et le pays MUST être écrits selon les mêmes règles que l'étiquette d'expédition, et les noms tels qu'ils sont saisis.

#### Scenario: Particulier en France
- **WHEN** l'utilisateur saisit Madame, `Hélène`, `Martin`, `Apt. 4`, aucun bâtiment, `12, rue de l'Église`, `59650`, `Villeneuve-d'Ascq`, en France
- **THEN** l'étiquette porte la civilité et `Hélène Martin`, puis `APT 4`, `12 RUE DE L'EGLISE` et `59650 VILLENEUVE-D'ASCQ`

#### Scenario: Professionnel
- **WHEN** l'utilisateur saisit `Société Générale d'Équipement` et `Service Qualité`
- **THEN** ces deux lignes sont imprimées à l'identique, avant l'adresse

#### Scenario: Adresse à l'étranger
- **WHEN** la société configurée est en France et l'adresse saisie en Allemagne
- **THEN** la ville est en majuscules et `ALLEMAGNE` est la dernière ligne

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

### Requirement: Adresse non conservée
Le module ne MUST ni enregistrer ni journaliser l'adresse saisie, et ne MUST PAS la placer dans l'URL d'une requête d'impression.

#### Scenario: Après une impression
- **WHEN** une étiquette libre vient d'être imprimée
- **THEN** aucune donnée n'est ajoutée ni modifiée dans Dolibarr et l'adresse ne figure dans aucune URL demandée pour l'impression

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
