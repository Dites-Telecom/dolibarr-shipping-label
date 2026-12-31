# address-label-printing Specification

## Purpose
Permet d'imprimer une étiquette portant l'adresse d'un tiers ou d'un contact, sans passer par une expédition.

## Requirements

### Requirement: Icône d'impression à côté de l'adresse
Le système SHALL afficher une icône d'impression à côté de l'adresse sur la fiche d'un tiers, sur la fiche d'un contact et sur chaque ligne de la liste des contacts d'un tiers. L'affichage standard de l'adresse MUST être conservé.

#### Scenario: Fiche d'un tiers
- **WHEN** un utilisateur autorisé ouvre la fiche d'un tiers qui a une adresse
- **THEN** l'icône est affichée à côté de l'adresse, avec l'infobulle « Imprimer l'étiquette d'adresse »

#### Scenario: Fiche d'un contact
- **WHEN** un utilisateur autorisé ouvre la fiche d'un contact qui a une adresse
- **THEN** l'icône est affichée à côté de l'adresse du contact

#### Scenario: Liste des contacts
- **GIVEN** un tiers dont deux contacts ont une adresse, et la colonne Adresse affichée
- **WHEN** l'utilisateur ouvre la liste des contacts du tiers
- **THEN** chaque ligne a sa propre icône, qui concerne le contact de cette ligne

#### Scenario: Autres icônes de l'adresse
- **WHEN** l'icône de copie ou celle d'une carte est affichée à côté de l'adresse
- **THEN** elle reste affichée et utilisable

### Requirement: Adresse imprimable
Le système MUST réserver l'impression aux tiers et aux contacts dont la fiche contient une rue ou une ville.

#### Scenario: Pays seul
- **WHEN** la fiche ne contient qu'un pays
- **THEN** l'icône n'est pas affichée

#### Scenario: Adresse vidée après l'affichage de la page
- **GIVEN** une page affichée avec l'icône, dont l'adresse a ensuite été vidée par un autre utilisateur
- **WHEN** l'utilisateur clique sur « Imprimer »
- **THEN** rien n'est imprimé et un message indique que l'adresse de la fiche est à compléter

### Requirement: Droit d'imprimer une adresse
Le système MUST réserver l'impression aux utilisateurs internes autorisés à consulter la fiche concernée, et MUST vérifier ce droit côté serveur à chaque demande. Le droit de consulter les expéditions ne MUST PAS être exigé.

#### Scenario: Utilisateur sans accès aux expéditions
- **WHEN** un utilisateur interne peut consulter les tiers mais pas les expéditions
- **THEN** il peut imprimer l'étiquette d'un tiers

#### Scenario: Utilisateur sans droit
- **WHEN** un utilisateur sans droit de lecture des contacts demande directement les données d'un contact
- **THEN** le serveur refuse la demande et ne renvoie aucune adresse

#### Scenario: Fiche inaccessible
- **WHEN** un utilisateur demande un tiers d'une autre entité, un client d'un autre commercial qu'il n'a pas le droit de voir, ou le contact privé d'un autre utilisateur
- **THEN** le serveur refuse la demande et ne renvoie aucune adresse

#### Scenario: Utilisateur externe
- **WHEN** un utilisateur externe consulte la fiche de sa société
- **THEN** l'icône n'est pas affichée et une demande directe est refusée

### Requirement: Fenêtre d'impression commune
L'icône SHALL ouvrir la même fenêtre d'impression que la fiche expédition, avec les mêmes listes, valeurs présélectionnées, boutons et messages d'échec. La fenêtre MUST citer le nom du tiers ou du contact concerné.

#### Scenario: Ouverture
- **WHEN** l'utilisateur clique sur l'icône d'un contact
- **THEN** la fenêtre s'ouvre avec le nom de ce contact et rien n'est encore imprimé

#### Scenario: Deux contacts à la suite
- **GIVEN** la fenêtre ouverte puis annulée pour un premier contact
- **WHEN** l'utilisateur clique sur l'icône d'un second contact et imprime
- **THEN** la fenêtre cite le second contact et l'étiquette porte son adresse

#### Scenario: Adresse non modifiable
- **WHEN** la fenêtre est ouverte
- **THEN** elle ne propose aucun champ pour modifier l'adresse

### Requirement: Contenu de l'étiquette d'adresse
L'étiquette MUST contenir uniquement le nom et l'adresse du destinataire. Le nom d'un tiers de type Particulier ne MUST PAS être imprimé au-dessus de celui de son contact. L'emplacement de la référence MUST rester vide.

#### Scenario: Tiers
- **WHEN** l'utilisateur imprime l'étiquette d'un tiers
- **THEN** l'étiquette porte le nom du tiers, puis son adresse

#### Scenario: Contact rattaché à un tiers
- **WHEN** l'utilisateur imprime l'étiquette d'un contact rattaché à un tiers qui n'est pas un particulier, ou dont le type n'est pas renseigné
- **THEN** l'étiquette porte le nom du tiers, le nom du contact, puis l'adresse du contact

#### Scenario: Contact d'un particulier
- **GIVEN** le tiers `MARTIN`, de type Particulier, et son contact `Monsieur Paul Martin`
- **WHEN** l'utilisateur imprime l'étiquette du contact
- **THEN** l'étiquette porte `Monsieur Paul Martin`, puis l'adresse du contact, sans la ligne `MARTIN`

#### Scenario: Tiers particulier sans contact choisi
- **WHEN** l'utilisateur imprime l'étiquette du tiers particulier lui-même
- **THEN** l'étiquette porte le nom du tiers, puis son adresse

#### Scenario: Contact sans tiers
- **WHEN** le contact n'est rattaché à aucun tiers
- **THEN** l'étiquette porte le nom du contact, puis son adresse, sans ligne vide

#### Scenario: Données exclues
- **WHEN** la fiche contient un téléphone, un e-mail et un numéro de TVA
- **THEN** l'étiquette ne contient aucune de ces données, ni texte d'exemple du modèle

### Requirement: Écriture de l'adresse imprimée
Le système MUST écrire l'adresse et le pays selon les mêmes règles que l'étiquette d'expédition. Il MUST utiliser l'adresse enregistrée au moment de l'impression.

#### Scenario: Adresse en France
- **WHEN** l'adresse du tiers est `12, rue de l'Église`, `59650 Villeneuve-d'Ascq`
- **THEN** l'étiquette porte `12 RUE DE L'EGLISE`, puis `59650 VILLENEUVE-D'ASCQ`

#### Scenario: Adresse à l'étranger
- **WHEN** la société configurée est en France et le contact en Allemagne, à `Königstraße 5`, `70173 Köln`
- **THEN** l'étiquette porte `Königstraße 5`, `70173 KÖLN`, puis `ALLEMAGNE`

#### Scenario: Pays du contact non renseigné
- **GIVEN** un contact sans pays, rattaché à un tiers en Belgique
- **WHEN** l'utilisateur imprime son étiquette
- **THEN** l'adresse est écrite comme une adresse en Belgique

#### Scenario: Adresse modifiée après l'affichage de la page
- **WHEN** l'adresse a été modifiée depuis l'affichage de la page
- **THEN** l'étiquette porte la nouvelle adresse

### Requirement: Fiches inchangées
L'impression ne MUST modifier ni le tiers, ni le contact.

#### Scenario: État après impression
- **WHEN** une étiquette d'adresse vient d'être imprimée
- **THEN** les données du tiers et du contact sont identiques à celles d'avant l'impression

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
