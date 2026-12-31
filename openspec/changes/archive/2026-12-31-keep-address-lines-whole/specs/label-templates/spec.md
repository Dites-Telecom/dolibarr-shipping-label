# Spec Delta

## ADDED Requirements

### Requirement: Lignes d'adresse entières
Avec les modèles livrés, le système MUST imprimer chaque ligne de l'adresse sur une seule ligne. Lorsqu'une ligne est trop large pour l'étiquette, la taille du texte MUST être réduite au lieu de couper la ligne.

#### Scenario: Voie longue avec DK-11208
- **WHEN** l'utilisateur imprime avec DK-11208 l'adresse `MARTIN`, `12 AVENUE DU PRESIDENT ROOSEVELT`, `BATIMENT C`, `59000 LILLE`
- **THEN** l'étiquette porte quatre lignes d'adresse, dont `12 AVENUE DU PRESIDENT ROOSEVELT` en entier sur la deuxième

#### Scenario: Ligne de plus de 38 caractères
- **WHEN** l'adresse contient `112 BIS BOULEVARD DU MARECHAL DE LATTRE DE TASSIGNY`
- **THEN** cette ligne est imprimée en entier sur une seule ligne, en caractères plus petits, avec chacun des modèles livrés

#### Scenario: Adresse courte
- **WHEN** toutes les lignes de l'adresse tiennent dans la largeur de l'étiquette à la taille normale du modèle
- **THEN** le texte n'est pas réduit à cause de sa largeur

### Requirement: Taille du texte de DK-11208
Avec le modèle DK-11208 livré, les majuscules de l'adresse MUST mesurer au moins 2,3 mm de haut tant que l'adresse respecte les limites de La Poste : 6 lignes de 38 caractères en France, 7 lignes à l'étranger.

#### Scenario: Adresse aux limites de La Poste
- **WHEN** l'utilisateur imprime avec DK-11208 une adresse de six lignes, dont `IMMEUBLE COMMANDANT MOUCHOTTE HAMEAU M`, qui compte 38 caractères
- **THEN** les majuscules mesurent au moins 2,3 mm de haut
- **AND** l'adresse ne touche pas le numéro d'expédition
