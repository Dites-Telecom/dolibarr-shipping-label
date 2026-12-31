# Spec Delta

## MODIFIED Requirements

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
