# Spec Delta

## Purpose

Définit les données imprimées sur l'étiquette d'expédition et garantit que l'adresse correspond à celle du bordereau d'expédition Dolibarr.

## ADDED Requirements

### Requirement: Contenu de l'étiquette
L'étiquette MUST contenir uniquement le destinataire et le numéro d'expédition.

#### Scenario: Étiquette d'une expédition validée
- **WHEN** l'utilisateur imprime l'étiquette de l'expédition `SH2612-0042`
- **THEN** l'étiquette contient le nom et l'adresse du destinataire ainsi que `SH2612-0042`

#### Scenario: Données exclues
- **WHEN** le destinataire a un téléphone, un e-mail et un numéro de TVA renseignés
- **THEN** l'étiquette ne contient aucune de ces données, ni l'adresse de l'expéditeur, ni code-barres

### Requirement: Choix de l'adresse de livraison
Le système MUST utiliser le contact de livraison de l'expédition lorsqu'il existe, et l'adresse du tiers dans le cas contraire. Le contact de livraison MUST être recherché au même endroit que pour le bordereau d'expédition Dolibarr.

#### Scenario: Contact de livraison défini sur la commande d'origine
- **GIVEN** une expédition créée depuis une commande qui a un contact de livraison avec une adresse
- **WHEN** l'utilisateur imprime l'étiquette
- **THEN** l'étiquette porte le nom de la société, le nom du contact et l'adresse du contact

#### Scenario: Aucun contact de livraison
- **GIVEN** une expédition sans contact de livraison
- **WHEN** l'utilisateur imprime l'étiquette
- **THEN** l'étiquette porte le nom et l'adresse du tiers

#### Scenario: Contact de livraison sans adresse
- **GIVEN** un contact de livraison dont l'adresse est vide
- **WHEN** l'utilisateur imprime l'étiquette
- **THEN** l'étiquette porte le nom du contact et l'adresse de la société à laquelle il est rattaché

#### Scenario: Contact d'une autre société
- **GIVEN** un contact de livraison rattaché à une autre société que le tiers de l'expédition
- **WHEN** l'utilisateur imprime l'étiquette
- **THEN** le nom de société imprimé est celui que porte le bordereau d'expédition

### Requirement: Affichage du pays
Le système MUST imprimer le pays de destination uniquement lorsqu'il diffère du pays de la société configurée dans Dolibarr.

#### Scenario: Livraison dans le même pays
- **WHEN** la société et l'adresse de livraison sont en France
- **THEN** le pays n'est pas imprimé

#### Scenario: Livraison à l'étranger
- **WHEN** la société est en France et l'adresse de livraison en Belgique
- **THEN** le nom du pays est imprimé sur la dernière ligne de l'adresse

### Requirement: Lisibilité des adresses longues
L'étiquette MUST présenter l'adresse complète, sans texte coupé ni superposé au numéro d'expédition.

#### Scenario: Adresse de sept lignes
- **WHEN** l'adresse comporte sept lignes, dont une de 50 caractères
- **THEN** la taille du texte est réduite pour que toute l'adresse tienne dans sa zone

#### Scenario: Caractères accentués
- **WHEN** l'adresse contient des caractères accentués ou des apostrophes
- **THEN** ils sont imprimés à l'identique

### Requirement: Adresse incomplète
Le système MUST refuser l'impression si l'adresse de livraison n'a ni rue ni ville.

#### Scenario: Tiers sans adresse
- **WHEN** l'utilisateur demande l'étiquette d'une expédition dont l'adresse retenue est vide
- **THEN** rien n'est imprimé et un message indique que l'adresse de livraison est à compléter
