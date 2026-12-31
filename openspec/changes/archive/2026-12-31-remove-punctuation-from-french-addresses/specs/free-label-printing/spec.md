# Spec Delta

## MODIFIED Requirements

### Requirement: Contenu de l'étiquette libre
L'étiquette MUST contenir uniquement les lignes saisies, dans l'ordre du formulaire, sans ligne vide ni référence. L'adresse et le pays MUST être écrits selon les mêmes règles que l'étiquette d'expédition, et les noms tels qu'ils sont saisis.

#### Scenario: Particulier en France
- **WHEN** l'utilisateur saisit Madame, `Hélène`, `Martin`, `Apt. 4`, aucun bâtiment, `12, rue de l'Église`, `59650`, `Villeneuve-d'Ascq`, en France
- **THEN** l'étiquette porte la civilité et `Hélène Martin`, puis `APT 4`, `12 RUE DE L EGLISE` et `59650 VILLENEUVE D ASCQ`

#### Scenario: Professionnel
- **WHEN** l'utilisateur saisit `Société Générale d'Équipement` et `Service Qualité`
- **THEN** ces deux lignes sont imprimées à l'identique, avant l'adresse

#### Scenario: Adresse à l'étranger
- **WHEN** la société configurée est en France et l'adresse saisie en Allemagne
- **THEN** la ville est en majuscules et `ALLEMAGNE` est la dernière ligne
