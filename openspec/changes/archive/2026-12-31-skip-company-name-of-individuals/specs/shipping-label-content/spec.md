# Spec Delta

## MODIFIED Requirements

### Requirement: Choix de l'adresse de livraison
Le système MUST utiliser le contact de livraison de l'expédition lorsqu'il existe, et l'adresse du tiers dans le cas contraire. Le contact de livraison MUST être recherché au même endroit que pour le bordereau d'expédition Dolibarr.

#### Scenario: Contact de livraison défini sur la commande d'origine
- **GIVEN** une expédition vers une société, créée depuis une commande qui a un contact de livraison avec une adresse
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
- **GIVEN** un contact de livraison rattaché à une autre société que le tiers de l'expédition, aucun des deux n'étant un particulier
- **WHEN** l'utilisateur imprime l'étiquette
- **THEN** le nom de société imprimé est celui que porte le bordereau d'expédition

## ADDED Requirements

### Requirement: Destinataire particulier
Lorsque l'expédition a un contact de livraison et que le tiers dont le nom serait imprimé est de type Particulier, l'étiquette MUST porter le nom du contact sans celui du tiers. L'adresse retenue MUST rester la même.

#### Scenario: Contact de livraison d'un particulier
- **GIVEN** une expédition vers le tiers `MARTIN`, de type Particulier, dont le contact de livraison est `Monsieur Paul Martin`
- **WHEN** l'utilisateur imprime l'étiquette
- **THEN** la première ligne est `Monsieur Paul Martin`, suivie de l'adresse, sans la ligne `MARTIN`

#### Scenario: Contact au nom différent
- **GIVEN** le même tiers, dont le contact de livraison est `Madame Hélène Durand`
- **WHEN** l'utilisateur imprime l'étiquette
- **THEN** l'étiquette porte seulement `Madame Hélène Durand` comme nom

#### Scenario: Contact sans adresse
- **GIVEN** un tiers particulier dont le contact de livraison n'a pas d'adresse
- **WHEN** l'utilisateur imprime l'étiquette
- **THEN** l'étiquette porte le nom du contact, puis l'adresse du tiers

#### Scenario: Particulier sans contact de livraison
- **WHEN** l'expédition vers un particulier n'a pas de contact de livraison
- **THEN** l'étiquette porte le nom et l'adresse du tiers

#### Scenario: Contact rattaché à une société
- **GIVEN** une expédition vers un particulier, dont le contact de livraison est rattaché à une société, et le réglage par défaut du bordereau
- **WHEN** l'utilisateur imprime l'étiquette
- **THEN** l'étiquette porte le nom de cette société, puis celui du contact
