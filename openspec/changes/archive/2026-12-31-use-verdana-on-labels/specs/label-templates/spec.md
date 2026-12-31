# Spec Delta

## ADDED Requirements

### Requirement: Police de l'adresse
Les modèles livrés MUST imprimer l'adresse en Verdana, police reconnue par La Poste, en noir, sans gras, italique ni souligné, et en 12 points au plus.

#### Scenario: Adresse courte
- **WHEN** l'utilisateur imprime avec un des modèles livrés l'adresse `MARTIN`, `12 RUE DE LILLE`, `59000 LILLE`
- **THEN** l'adresse est imprimée en Verdana de 12 points
- **AND** ses majuscules mesurent environ 3,1 mm de haut

#### Scenario: Adresse aux limites de La Poste
- **WHEN** l'utilisateur imprime avec un des modèles livrés une adresse de six lignes, dont `IMMEUBLE COMMANDANT MOUCHOTTE HAMEAU M`, qui compte 38 caractères
- **THEN** l'adresse est imprimée en Verdana, entre 9 et 12 points

#### Scenario: Poste sans P-touch Editor
- **GIVEN** un poste Windows équipé seulement du pilote de l'étiqueteuse, du composant client b-PAC et de l'extension de navigateur
- **WHEN** l'utilisateur imprime avec un des modèles livrés
- **THEN** l'adresse est imprimée en Verdana, sans police à installer

### Requirement: Espace entre les lignes de l'adresse
Avec les modèles livrés, l'espace vide entre deux lignes de l'adresse MUST mesurer au moins 1 mm tant que l'adresse respecte les limites de La Poste : 6 lignes de 38 caractères en France, 7 lignes à l'étranger.

#### Scenario: Adresse de sept lignes
- **WHEN** l'utilisateur imprime avec un des modèles livrés une adresse de sept lignes, dont `IMMEUBLE COMMANDANT MOUCHOTTE HAMEAU M`, qui compte 38 caractères
- **THEN** au moins 1 mm de vide sépare chaque ligne de la suivante
- **AND** l'adresse ne touche pas le numéro d'expédition
