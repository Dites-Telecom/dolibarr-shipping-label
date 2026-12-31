# Spec Delta

## MODIFIED Requirements

### Requirement: Écriture de l'adresse imprimée
Le système MUST écrire l'adresse et le pays selon les mêmes règles que l'étiquette d'expédition. Il MUST utiliser l'adresse enregistrée au moment de l'impression.

#### Scenario: Adresse en France
- **WHEN** l'adresse du tiers est `12, rue de l'Église`, `59650 Villeneuve-d'Ascq`
- **THEN** l'étiquette porte `12 RUE DE L EGLISE`, puis `59650 VILLENEUVE D ASCQ`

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
