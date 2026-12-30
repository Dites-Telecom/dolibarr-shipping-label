# label-templates Specification

## Purpose
Permet d'adapter l'impression au rouleau chargé dans l'imprimante en gérant des modèles d'étiquette `.lbx`, comme Dolibarr gère ses modèles de documents, sans modifier le code.

## Requirements

### Requirement: Modèles livrés
Le module SHALL être distribué avec un modèle par défaut pour rouleau continu de 62 mm, DK-22205 (étiquette de 100 × 62 mm, en paysage), et avec un modèle DK-11208 (38 × 90 mm).

#### Scenario: Première activation
- **WHEN** un administrateur active le module pour la première fois
- **THEN** les deux modèles sont listés, et seul DK-22205 est actif et choisi par défaut
- **AND** l'impression est possible sans déposer de modèle

#### Scenario: Réactivation
- **GIVEN** des modèles ajoutés, modifiés, activés ou désactivés par un administrateur
- **WHEN** le module est désactivé puis réactivé
- **THEN** ces modèles, leur état et le choix du modèle par défaut sont conservés

#### Scenario: Suppression d'un modèle livré
- **WHEN** un administrateur consulte un modèle livré avec le module
- **THEN** il peut le modifier ou le désactiver, mais pas le supprimer

### Requirement: Taille du texte de DK-22205
Avec le modèle DK-22205 livré, les majuscules de l'adresse MUST mesurer entre 2,5 et 5 mm de haut tant que l'adresse respecte les limites de La Poste : 6 lignes de 38 caractères en France, 7 lignes à l'étranger.

#### Scenario: Adresse aux limites de La Poste
- **WHEN** l'utilisateur imprime avec DK-22205 une adresse de six lignes, dont une de 38 caractères en majuscules
- **THEN** chaque ligne de l'adresse est imprimée sur une seule ligne, sans être coupée
- **AND** les majuscules mesurent au moins 2,5 mm de haut

### Requirement: Modification d'un modèle livré
Le système SHALL permettre à un administrateur de télécharger un modèle livré, y compris celui par défaut, de le modifier dans P-touch Editor, puis de déposer sa version modifiée, qui remplace l'original à l'impression.

#### Scenario: Modification du modèle par défaut
- **GIVEN** un administrateur a téléchargé `DK-22205.lbx` et l'a modifié dans P-touch Editor
- **WHEN** il dépose le fichier modifié sous le même nom et confirme
- **THEN** les impressions suivantes avec DK-22205 utilisent la version modifiée
- **AND** le modèle reste actif, reste celui par défaut et est signalé comme modifié

#### Scenario: Version modifiée invalide
- **WHEN** le fichier modifié n'a plus le champ `destinataire`
- **THEN** il est refusé et la version précédente reste utilisée

#### Scenario: Retour à l'original
- **WHEN** l'administrateur demande de rétablir le modèle d'origine et confirme
- **THEN** la version livrée avec le module est de nouveau utilisée

#### Scenario: Mise à jour du module
- **WHEN** le module est mis à jour alors qu'un modèle livré a été modifié
- **THEN** la version modifiée est conservée

### Requirement: Liste des modèles
Le panneau d'administration SHALL présenter les modèles d'étiquette comme les modèles de documents de Dolibarr : nom, description, état, modèle par défaut, informations et aperçu.

#### Scenario: Consultation de la liste
- **WHEN** un administrateur ouvre le panneau d'administration
- **THEN** chaque modèle est affiché avec son nom, ses dimensions, son état et sa provenance (livré, livré et modifié, ou déposé)
- **AND** le modèle par défaut est signalé

### Requirement: Activation des modèles
Le système SHALL permettre à un administrateur d'activer ou de désactiver chaque modèle. Seuls les modèles actifs MUST être proposés à l'impression.

#### Scenario: Activation
- **WHEN** un administrateur active DK-11208
- **THEN** ce modèle est proposé dans la fenêtre d'impression

#### Scenario: Désactivation
- **WHEN** un administrateur désactive un modèle qui n'est pas celui par défaut
- **THEN** ce modèle n'est plus proposé dans la fenêtre d'impression et reste dans la liste d'administration

### Requirement: Modèle par défaut
Le système MUST avoir un seul modèle par défaut, et ce modèle MUST être actif.

#### Scenario: Changement de modèle par défaut
- **WHEN** un administrateur choisit comme modèle par défaut un modèle inactif
- **THEN** ce modèle devient actif et remplace le précédent modèle par défaut

#### Scenario: Retrait du modèle par défaut
- **WHEN** un administrateur tente de désactiver ou de supprimer le modèle par défaut
- **THEN** l'action est refusée et le message demande d'en choisir un autre d'abord

### Requirement: Dépôt d'un modèle
Le système SHALL permettre à un administrateur de déposer un fichier `.lbx`. Le nom du modèle est celui du fichier, sans son extension.

#### Scenario: Dépôt valide
- **WHEN** un administrateur dépose le fichier valide `DK-11202.lbx`
- **THEN** le modèle `DK-11202` apparaît dans la liste, inactif, avec les dimensions lues dans le fichier

#### Scenario: Nom déjà utilisé par un modèle déposé
- **WHEN** un administrateur dépose un fichier portant le nom d'un modèle déjà déposé
- **THEN** le fichier est remplacé après confirmation et l'état du modèle est conservé

#### Scenario: Abandon du remplacement
- **WHEN** l'administrateur ne confirme pas le remplacement d'un modèle existant
- **THEN** le modèle existant reste inchangé

### Requirement: Contrôle du modèle déposé
Le système MUST refuser un fichier qui n'est pas un modèle P-touch lisible, dont le nom dépasse 50 caractères, ou auquel il manque le champ `destinataire` ou `reference`.

#### Scenario: Champ absent
- **WHEN** un administrateur dépose un modèle sans champ `reference`
- **THEN** le fichier est refusé et le message cite le champ manquant

#### Scenario: Fichier d'un autre type
- **WHEN** un administrateur dépose un fichier qui n'est pas un modèle `.lbx`, même renommé avec cette extension
- **THEN** le fichier est refusé et rien n'est conservé

### Requirement: Téléchargement et suppression
Le panneau d'administration SHALL permettre de télécharger tout modèle et de supprimer un modèle déposé.

#### Scenario: Téléchargement
- **WHEN** un administrateur télécharge un modèle
- **THEN** il obtient le fichier `.lbx` actuellement utilisé, modifiable dans P-touch Editor

#### Scenario: Suppression
- **WHEN** un administrateur confirme la suppression d'un modèle déposé qui n'est pas celui par défaut
- **THEN** le modèle et son fichier sont supprimés

### Requirement: Aperçu d'un modèle
Le panneau d'administration SHALL afficher sur demande l'image d'un modèle rempli avec des données fictives. L'aperçu dépend de b-PAC et MUST rester facultatif.

#### Scenario: Poste équipé
- **WHEN** l'administrateur demande l'aperçu depuis un poste où b-PAC fonctionne
- **THEN** l'image de l'étiquette est affichée et rien n'est imprimé

#### Scenario: Poste non équipé
- **WHEN** l'administrateur demande l'aperçu depuis un poste sans b-PAC
- **THEN** un message indique que l'aperçu nécessite b-PAC et la gestion des modèles reste utilisable

### Requirement: Contrôle du support
Le système MUST refuser l'impression si le support prévu par le modèle n'est pas reconnu par l'imprimante choisie.

#### Scenario: Support non reconnu
- **WHEN** le support du modèle n'existe pas dans le pilote de l'imprimante choisie
- **THEN** rien n'est imprimé et le message cite le modèle et le support attendu

### Requirement: Accès aux fichiers des modèles
Le système MUST rendre accessibles à b-PAC uniquement les fichiers des modèles de la liste.

#### Scenario: Fichier hors liste
- **WHEN** une demande vise un fichier qui n'est pas celui d'un modèle de la liste
- **THEN** le serveur répond que le fichier est introuvable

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
