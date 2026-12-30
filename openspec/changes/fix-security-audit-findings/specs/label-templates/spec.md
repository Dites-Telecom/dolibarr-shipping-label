# Spec Delta

## ADDED Requirements

### Requirement: Affichage des noms de champs
Le panneau d'administration MUST afficher comme du texte les noms de champs lus dans un modèle.

#### Scenario: Nom contenant du HTML
- **GIVEN** un modèle déposé dont un champ se nomme `<img src=x onerror=alert(1)>`
- **WHEN** un administrateur survole l'icône d'information de ce modèle
- **THEN** le nom s'affiche tel quel et aucun script n'est exécuté

#### Scenario: Nom ordinaire
- **WHEN** un champ se nomme `Logo & "Fils" été`
- **THEN** l'infobulle affiche exactement ce nom

### Requirement: Analyse antivirus du modèle déposé
Le système MUST soumettre un modèle déposé à l'antivirus de Dolibarr lorsqu'il est activé, avant tout enregistrement.

#### Scenario: Fichier refusé par l'antivirus
- **GIVEN** l'antivirus activé dans Dolibarr
- **WHEN** un administrateur dépose un modèle que l'antivirus refuse
- **THEN** le dépôt est refusé avec un message, rien n'est enregistré et un modèle existant du même nom reste inchangé

#### Scenario: Antivirus en erreur
- **WHEN** l'antivirus est activé mais ne peut pas analyser le fichier
- **THEN** le dépôt est refusé avec le même message

#### Scenario: Antivirus désactivé
- **WHEN** l'antivirus n'est pas activé dans Dolibarr
- **THEN** le dépôt se déroule comme auparavant

### Requirement: Avertissement sur la publicité des modèles
L'aide au dépôt SHALL indiquer que le modèle est lisible sans connexion, même inactif, et qu'il ne doit contenir aucune donnée confidentielle ni vraie adresse de client.

#### Scenario: Avant le dépôt
- **WHEN** un administrateur consulte le formulaire de dépôt, en français ou en anglais
- **THEN** l'avertissement est visible sans action de sa part
