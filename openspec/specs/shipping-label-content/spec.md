# shipping-label-content Specification

## Purpose
Définit les données imprimées sur l'étiquette d'expédition et garantit que l'adresse correspond à celle du bordereau d'expédition Dolibarr, écrite selon les règles de La Poste.

## Requirements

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

### Requirement: Affichage du pays
Le système MUST imprimer le pays de destination uniquement lorsqu'il diffère du pays de la société configurée dans Dolibarr. Il MUST être en majuscules.

#### Scenario: Livraison dans le même pays
- **WHEN** la société et l'adresse de livraison sont en France
- **THEN** le pays n'est pas imprimé

#### Scenario: Livraison à l'étranger
- **WHEN** la société est en France et l'adresse de livraison en Belgique
- **THEN** le nom du pays est imprimé sur la dernière ligne de l'adresse

### Requirement: Écriture de l'adresse en France
Pour une destination en France, outre-mer compris, le système MUST imprimer toutes les lignes de l'adresse en majuscules, sans accents ni ponctuation. Chaque signe de ponctuation MUST être remplacé par une espace, y compris l'apostrophe, le tiret, la barre oblique et « & », sans espaces doubles ni ligne vide. Les points d'un sigle sont retirés sans espace.

#### Scenario: Adresse accentuée et ponctuée
- **WHEN** l'adresse est `12, rue de l'Église`, `59650 Villeneuve-d'Ascq`
- **THEN** l'étiquette porte `12 RUE DE L EGLISE`, puis `59650 VILLENEUVE D ASCQ`

#### Scenario: Points dans l'adresse
- **WHEN** l'adresse contient `B.P. 18` ou `St.Martin`
- **THEN** l'étiquette porte `BP 18` ou `ST MARTIN`

#### Scenario: Ligatures
- **WHEN** l'adresse contient `Sacré-Cœur`
- **THEN** l'étiquette porte `SACRE COEUR`

#### Scenario: Tirets, barres obliques et « & »
- **WHEN** l'adresse contient `12/14 rue Pierre & Marie Curie`, `Zone Est - Lot 3` et la ville `Saint-Denis`
- **THEN** l'étiquette porte `12 14 RUE PIERRE MARIE CURIE`, `ZONE EST LOT 3` et `SAINT DENIS`

#### Scenario: Pays non renseigné
- **GIVEN** une société configurée en France
- **WHEN** ni l'adresse de livraison ni le tiers n'ont de pays renseigné
- **THEN** l'adresse est écrite comme une adresse en France

### Requirement: Écriture de l'adresse à l'étranger
Pour une destination hors de France, le système MUST imprimer la ville et le pays en majuscules et laisser le reste de l'adresse inchangé.

#### Scenario: Adresse en Allemagne
- **WHEN** la société est en France et l'adresse est `Königstraße 5`, `70173 Köln`, en Allemagne
- **THEN** l'étiquette porte `Königstraße 5`, `70173 KÖLN`, puis `ALLEMAGNE`

### Requirement: Données d'origine conservées
Le système MUST imprimer les noms de société et de contact tels qu'ils sont saisis, et ne MUST modifier aucune fiche de Dolibarr.

#### Scenario: Noms accentués
- **WHEN** la société s'appelle `Société Générale d'Équipement` et le contact `Hélène Martin`
- **THEN** ces deux noms sont imprimés à l'identique

#### Scenario: Fiches inchangées
- **WHEN** l'utilisateur imprime une étiquette
- **THEN** l'adresse enregistrée dans Dolibarr et celle du bordereau restent telles qu'elles ont été saisies

### Requirement: Lisibilité des adresses longues
L'étiquette MUST présenter l'adresse complète, sans texte coupé ni superposé au numéro d'expédition.

#### Scenario: Adresse de sept lignes
- **WHEN** l'adresse comporte sept lignes, dont une de 50 caractères
- **THEN** la taille du texte est réduite pour que toute l'adresse tienne dans sa zone

#### Scenario: Caractères accentués
- **WHEN** un nom, ou une adresse à l'étranger, contient des caractères accentués
- **THEN** ils sont imprimés lisiblement, sans caractère de remplacement

#### Scenario: Adresse au-delà des limites de La Poste
- **WHEN** l'adresse dépasse six lignes ou contient une ligne de plus de 38 caractères
- **THEN** elle est imprimée en entier, sans être tronquée ni abrégée

### Requirement: Adresse incomplète
Le système MUST refuser l'impression si l'adresse de livraison n'a ni rue ni ville.

#### Scenario: Tiers sans adresse
- **WHEN** l'utilisateur demande l'étiquette d'une expédition dont l'adresse retenue est vide
- **THEN** rien n'est imprimé et un message indique que l'adresse de livraison est à compléter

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
