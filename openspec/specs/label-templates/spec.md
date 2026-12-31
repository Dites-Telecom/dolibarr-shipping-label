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
- **THEN** chaque modèle est affiché avec son nom, le rouleau attendu, les dimensions de l'étiquette, son état et sa provenance (livré, livré et modifié, ou déposé)
- **AND** le modèle par défaut général est signalé

### Requirement: Activation des modèles
Le système SHALL permettre à un administrateur d'activer ou de désactiver chaque modèle. Seuls les modèles actifs MUST être proposés à l'impression.

#### Scenario: Activation
- **WHEN** un administrateur active DK-11208
- **THEN** ce modèle est proposé dans la fenêtre d'impression

#### Scenario: Désactivation
- **WHEN** un administrateur désactive un modèle qui n'est pas celui par défaut
- **THEN** ce modèle n'est plus proposé dans la fenêtre d'impression et reste dans la liste d'administration

### Requirement: Modèle par défaut
Le système MUST avoir un seul modèle par défaut général, et ce modèle MUST être actif, que l'option de choix selon le rouleau soit active ou non.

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
Le système MUST refuser l'impression si le support prévu par le modèle n'est pas reconnu par l'imprimante choisie, s'il diffère du rouleau que celle-ci indique contenir, ou si elle n'en détecte aucun.

#### Scenario: Support non reconnu
- **WHEN** le support du modèle n'existe pas dans le pilote de l'imprimante choisie
- **THEN** rien n'est imprimé et le message cite le modèle et le support attendu

#### Scenario: Support reconnu mais non chargé
- **WHEN** l'imprimante reconnaît le support du modèle mais indique contenir un autre rouleau
- **THEN** rien n'est imprimé et le message cite le modèle, le rouleau attendu et le rouleau chargé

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

### Requirement: Rouleau attendu par un modèle
Le système MUST déterminer le rouleau attendu par un modèle à partir de son fichier, sans b-PAC ni saisie de l'administrateur.

#### Scenario: Modèles livrés
- **WHEN** le système lit DK-22205 et DK-11208
- **THEN** il indique un rouleau continu de 62 mm pour le premier et des étiquettes de 38 × 90 mm pour le second

#### Scenario: Modèle remplacé
- **WHEN** un administrateur remplace un modèle par une version prévue pour un autre rouleau
- **THEN** le rouleau attendu affiché est celui du nouveau fichier

#### Scenario: Format inconnu
- **WHEN** le fichier désigne un format que le module ne connaît pas
- **THEN** le modèle reste utilisable et ses dimensions sont affichées à la place du nom du rouleau

### Requirement: Modèle par défaut par rouleau
Lorsque l'option de choix selon le rouleau est active, le système SHALL permettre à un administrateur de choisir, pour chaque rouleau attendu par au moins un modèle actif, un modèle par défaut parmi les modèles actifs prévus pour ce rouleau, ou aucun.

#### Scenario: Choix par rouleau
- **GIVEN** deux modèles actifs pour le rouleau de 62 mm et un pour celui de 38 × 90 mm
- **WHEN** l'administrateur ouvre le panneau
- **THEN** chacun des deux rouleaux a sa propre liste, limitée aux modèles actifs prévus pour lui

#### Scenario: Enregistrement
- **WHEN** l'administrateur choisit un modèle pour un rouleau et enregistre
- **THEN** ce choix est conservé et le modèle par défaut général reste inchangé

#### Scenario: Aucun modèle choisi
- **WHEN** l'administrateur ne choisit aucun modèle pour un rouleau
- **THEN** l'enregistrement est accepté

#### Scenario: Choix incohérent
- **WHEN** une demande associe à un rouleau un modèle inactif, inconnu ou prévu pour un autre rouleau
- **THEN** elle est refusée avec un message et aucun des choix enregistrés n'est modifié

#### Scenario: Modèle devenu inadapté
- **GIVEN** un modèle par défaut du rouleau de 62 mm
- **WHEN** son fichier est remplacé par une version prévue pour un autre rouleau
- **THEN** il n'est plus le modèle par défaut du rouleau de 62 mm

### Requirement: Protection du modèle par défaut d'un rouleau
Lorsque l'option de choix selon le rouleau est active, le système MUST refuser de désactiver ou de supprimer le modèle par défaut d'un rouleau.

#### Scenario: Option active
- **WHEN** un administrateur tente de désactiver ou de supprimer le modèle par défaut d'un rouleau
- **THEN** l'action est refusée et le message cite le rouleau concerné

#### Scenario: Option inactive
- **GIVEN** l'option inactive et un modèle auparavant choisi pour un rouleau
- **WHEN** un administrateur désactive ce modèle, qui n'est pas le modèle par défaut général
- **THEN** le modèle est désactivé et n'est plus le modèle par défaut de ce rouleau si l'option est réactivée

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
