# Design

## Context

Motivation et périmètre : voir `proposal.md`. Comportement attendu : voir `specs/`.

Éléments vérifiés dans le code de Dolibarr 24.0.3 :

- `expedition/card.php` initialise le contexte de hook `expeditioncard` et appelle `addMoreActionsButtons` dans la barre d'actions, uniquement pour les utilisateurs internes.
- Les statuts sont `-1` annulée, `0` brouillon, `1` validée, `2` clôturée et `3` en cours.
- Le modèle de bordereau `espadon` cherche le contact `SHIPPING` sur l'objet d'origine s'il existe, sinon sur l'expédition. Il compose ensuite le nom avec `pdfBuildThirdpartyName()` et l'adresse avec `pdf_build_address()`.

Une page de test hors Dolibarr, servie par `http://localhost`, a imprimé avec succès sur une QL-700 avec un rouleau continu de 62 mm. Elle utilisait un client b-PAC écrit pour l'occasion, et non `bpac-js`. Restent à vérifier : `bpac-js` sur la QL-700, l'extension sur le domaine HTTPS de Dolibarr, le format DK-11208 et l'ouverture d'un modèle par une adresse du module.

### Gestion des modèles PDF dans Dolibarr

Lecture de `admin/expedition.php`, `modules_expedition.php`, `doc_generic_shipment_odt.modules.php` et `admin.lib.php` en version 24.0.3 :

| Mécanisme de Dolibarr | Exploitable ? | Usage dans le module |
|---|---|---|
| Tableau nom, description, état, défaut, infos, aperçu | Oui, présentation seulement | Mêmes colonnes et mêmes icônes ; le code est écrit directement dans la page de Dolibarr, sans fonction à appeler |
| Table `llx_document_model`, où une ligne signifie « actif » | Oui | Type `shippinglabel`, distinct du type `shipping` des bordereaux |
| `addDocumentModel()`, `delDocumentModel()`, `getListOfModels()` | Oui | Activation, désactivation et liste proposée dans la fenêtre d'impression |
| Constante du modèle par défaut (`EXPEDITION_ADDON_PDF`) | Oui, sur le même principe | Constante `SHIPPINGLABEL_ADDON_LBX` |
| Retrait du modèle par défaut | Non | Dolibarr l'accepte et laisse l'expédition sans modèle par défaut ; les specs le refusent |
| Répertoire de fichiers ODT déposés | Oui, sur le même principe | Un fichier `.lbx` par modèle, sans saisie de chemins de répertoires |
| Dépôt de fichiers ODT | Non | Les champs du modèle ne sont pas contrôlés |
| Aperçu `SPECIMEN.pdf` | Non | Le serveur ne sait pas dessiner un `.lbx` ; l'aperçu vient de b-PAC, sur le poste |
| Classe `ModelePdfExpedition` et `write_file()` | Non | Elle produit un fichier sur le serveur, alors que l'étiquette est composée sur le poste |

### Fenêtre de validation d'une expédition

En version 24.0.3, « Valider » recharge la fiche avec `action=valid`, puis `Form::formconfirm()` affiche une boîte `dialog` de jQuery UI. Son bouton de confirmation ferme la boîte et redirige le navigateur vers une nouvelle adresse. Elle accepte des listes déroulantes et des libellés de boutons, mais pas de traitement JavaScript à la confirmation.

### Bibliothèque `bpac-js`

[`bpac-js`](https://github.com/yeasir01/bpac-js) 3.0.0 est sous licence MIT et n'a aucune dépendance à l'exécution. Lecture de son code :

| Besoin des specs | `bpac-js` 3.0.0 |
|---|---|
| Détecter l'extension | Oui, `BrotherSDK.printerIsReady()` |
| Lister les imprimantes | Oui, `BrotherSDK.getPrinterList()` |
| Afficher un aperçu | Oui, `getImageData(data)` renvoie une image |
| Remplir et imprimer | Oui, `print(data, { copies, printName, autoCut })` |
| Contrôler les champs sans imprimer | Oui, `getImageData(data)` échoue si un champ manque |
| Savoir si l'imprimante choisie est en ligne | Non, `getPrinterStatus()` décrit l'imprimante enregistrée dans le modèle |
| Contrôler le support de l'imprimante choisie | Non, pour la même raison |
| Abandonner après 15 secondes | Non, un appel sans réponse reste en attente |
| Messages en français | Non, messages en anglais |

La bibliothèque inclut `bpac.js`, un fichier du SDK Brother sans mention de copyright ni de licence. Aucune autorisation de Brother n'est citée dans son dépôt. La licence MIT ne prouve donc pas que ce fichier puisse être redistribué.

### Protocole de l'extension b-PAC

La page émet sur `document` un `CustomEvent("bpac_send")` dont `detail` contient `method` et les paramètres. L'extension répond par un événement portant le nom de la méthode, sans identifiant de requête. `detail.connect` vaut `false` si b-PAC est injoignable, `detail.ret` donne le résultat.

Seules les méthodes nécessaires au contrôle de l'imprimante choisie sont appelées directement :

| Étape | Méthode | Paramètres | Réponse utile |
|---|---|---|---|
| Ouvrir le modèle | `IDocument::Open` | `filePath` | `ret` |
| Lire le support du modèle | `IDocument::GetMediaName` | | `name` |
| Choisir l'imprimante | `IDocument::SetPrinter` | `name`, `fit` (0) | `ret` |
| Obtenir l'imprimante | `IDocument::GetPrinter` | | `p` |
| Tester la connexion | `IPrinter::IsPrinterOnline` | `p`, `name` | `ret` |
| Lister les supports | `IPrinter::GetSupportedMediaNames` | `p` | `mediaNames` |
| Fermer | `IDocument::Close` | | `ret` |

L'extension signale sa présence par la classe `bpac-extension-installed` sur `document.body`, parfois après le chargement de la page.

## Goals / Non-Goals

**Goals:**

- Isoler `bpac-js` et b-PAC derrière un seul fichier JavaScript du module, pour pouvoir remplacer la bibliothèque sans toucher au reste.
- Rendre testables sans imprimante la composition de l'adresse et le déroulé d'impression.
- Ne modifier aucun fichier du cœur de Dolibarr.

**Non-Goals:**

- Piloter l'imprimante depuis le serveur (CUPS, PrintIPP).
- Dessiner les étiquettes dans Dolibarr : les modèles se créent dans P-touch Editor.
- Prendre en charge les versions de Dolibarr antérieures à 24.0.

## Decisions

### 1. Module `shippinglabel` dans `htdocs/custom`

Le code du module est à la racine du dépôt, qui se déploie dans `custom/shippinglabel`. Le bouton est ajouté par le hook `addMoreActionsButtons` du contexte `expeditioncard`. Le hook renvoie `0` afin de conserver les boutons standard.

*Alternative écartée* : un modèle de document PDF, qui oblige à ouvrir puis imprimer un fichier.

### 2. Impression avec `bpac-js`, derrière un adaptateur

Le module utilise `bpac-js` 3.0.0, en version figée. Un adaptateur du module est le seul fichier qui l'appelle. Il ajoute ce qui manque à la bibliothèque :

- **Contrôle préalable** : présence de l'imprimante, connexion et support, avec les méthodes du tableau ci-dessus, avant tout appel à `print()`.
- **Délai de 15 secondes** sur chaque demande directe et sur chaque appel à la bibliothèque.
- **Un seul traitement à la fois**, les réponses de l'extension n'ayant pas d'identifiant de requête.
- **Messages traduits**, choisis selon l'étape en échec. Le champ `context` des erreurs de `bpac-js` peut contenir l'adresse du destinataire : il n'est ni affiché ni journalisé.

Le fichier compilé est livré avec le module, accompagné de sa licence MIT et d'un fichier `THIRD_PARTY_NOTICES.md`.

**Condition préalable** : le contrat du SDK Brother doit être lu avant d'ajouter la bibliothèque au dépôt (tâche 1.1). S'il interdit la redistribution de `bpac.js`, l'adaptateur appelle directement l'extension, comme dans la page de test ; les specs et le reste de la conception ne changent pas.

*Alternatives écartées* :

- Un client écrit entièrement pour le module : validé par la page de test et sans question de licence, mais tout le protocole serait à maintenir. Il reste la solution de repli.
- `bpac-js` chargé depuis un CDN : le module ne redistribuerait pas le fichier de Brother, mais un script tiers s'exécuterait dans les pages de Dolibarr et l'impression dépendrait de ce service.

### 3. Adresse composée par le module

Un service PHP renvoie `destinataire` et `reference` en JSON. Il suit les règles de choix du bordereau, réutilise `pdfBuildThirdpartyName()` pour le nom et `dol_format_address()` pour l'adresse, puis ajoute le pays s'il diffère.

*Alternative écartée* : appeler `pdf_build_address()`. Selon la configuration, cette fonction ajoute téléphone, e-mail ou numéro de TVA, que les specs excluent.

### 4. Données chargées au clic sur « Imprimer »

La fenêtre ne contient que l'identifiant et le numéro de l'expédition, les modèles actifs et les choix par défaut. L'adresse est demandée au clic sur « Imprimer », à un point d'accès qui contrôle le droit `expedition/lire`, l'entité, le type d'utilisateur, le statut et l'état actif du modèle. L'adresse est ainsi à jour et le contrôle reste côté serveur.

### 5. Modèles d'étiquette gérés comme les modèles de documents

Un modèle est un fichier `.lbx`, comme un modèle ODT dans Dolibarr. Le module n'ajoute aucune table :

- **Fichiers** : les modèles livrés restent dans le dossier du module, en lecture seule. Les modèles déposés et les versions modifiées des modèles livrés vont dans le répertoire de documents du module, propre à chaque entité. À nom égal, ce répertoire est prioritaire : rétablir l'original revient à supprimer la version modifiée, et une mise à jour du module n'écrase rien.
- **État actif** : une ligne de `llx_document_model` de type `shippinglabel`. Le champ `description` y reste vide, car `getListOfModels()` l'interprète comme une constante de répertoires à parcourir. Le champ `nom` limite les noms à 50 caractères.
- **Modèle par défaut** : constante `SHIPPINGLABEL_ADDON_LBX`. Son absence à l'activation signale une première installation ; c'est le seul cas où le module active DK-22205.
- **Description** : dimensions et champs lus dans le fichier, donc toujours exacts.
- **Support** : lu dans le modèle par b-PAC, puis comparé à la liste de l'imprimante choisie. L'administrateur n'a rien à saisir.

Un `.lbx` est une archive ZIP qui contient `label.xml`. Le contrôle au dépôt lit dans ce fichier les attributs `objectName` et l'élément `style:paper`, sans extraire l'archive sur le disque, avec une taille maximale et sans résolution d'entités XML externes.

*Alternatives écartées* :

- Enregistrer les étiquettes comme modèles de type `shipping` : elles apparaîtraient dans la liste des bordereaux et Dolibarr tenterait d'en générer un PDF.
- Une table dédiée : elle dupliquerait `llx_document_model` pour stocker des informations déjà présentes dans les fichiers.
- Des modèles codés en dur, qui imposeraient une nouvelle version pour chaque rouleau.

### 6. Modèles servis par une adresse sans connexion

C'est b-PAC, et non la page, qui peut télécharger le modèle : la session Dolibarr n'est donc pas garantie. Un point d'accès sans connexion sert les seuls modèles de la liste, désignés par leur entité et leur nom, comparés à la liste et jamais utilisés comme chemin. Son adresse se termine par `.lbx`, comme dans la page de test. Les modèles ne contiennent aucune donnée de client.

*Alternative écartée* : copier les modèles sur chaque poste, ce qui complique toute mise à jour.

### 7. Fenêtre d'impression en jQuery UI

La fenêtre utilise la même boîte `dialog` de jQuery UI que la validation, avec la même largeur, la même disposition et les listes `selectarray()` de Dolibarr. Le bouton principal est à la même place que « Oui ». Elle s'ouvre sans recharger la page.

Les modèles et les choix par défaut viennent du serveur. La liste des étiqueteuses est remplie à l'ouverture par l'adaptateur b-PAC, car seul le poste connaît ses imprimantes. Aucun choix n'est mémorisé : chaque ouverture repart des réglages du panneau d'administration.

*Alternatives écartées* :

- Appeler `formconfirm()` : la redirection à la confirmation interromprait l'impression, qui se déroule dans la page.
- Mémoriser une étiqueteuse par poste : la fenêtre permet déjà d'en changer, et la valeur par défaut doit rester celle du panneau d'administration.

### 8. Panneau d'administration

Une seule page, `admin/setup.php`, déclarée dans le descripteur du module et réservée aux administrateurs. Ses sections suivent l'ordre de la page des expéditions de Dolibarr :

1. **Imprimante** : imprimante par défaut, état vu de ce poste et bouton de vérification.
2. **Modèles d'étiquette** : tableau décrit plus haut, avec aperçu, test, téléchargement, suppression ou retour à l'original, puis dépôt d'un fichier.
3. **Options d'impression** : exemplaires et coupe automatique, avec la classe `FormSetup` de Dolibarr.

Les réglages sont enregistrés côté serveur, avec le jeton anti-CSRF de Dolibarr. La détection des imprimantes, l'état, l'aperçu et le test passent par l'adaptateur b-PAC du navigateur : ils complètent la page sans jamais bloquer l'enregistrement, car l'administrateur n'est pas forcément sur un poste d'impression.

*Alternative écartée* : ajouter ces réglages à la page des expéditions de Dolibarr, ce qui demanderait de modifier le cœur.

### 9. Licence Apache 2.0

Le code du module est écrit pour ce projet et publié sous Apache 2.0. `bpac-js` reste sous licence MIT et le fichier `bpac.js` qu'elle inclut relève des conditions de Brother : `THIRD_PARTY_NOTICES.md` le précise. Le squelette ModuleBuilder et la page des modèles d'expédition de Dolibarr, sous GPL, ne doivent pas être copiés dans le dépôt : seule leur présentation est reprise. Les modèles `.lbx` livrés sont créés dans P-touch Editor, et non dérivés des exemples installés avec ce logiciel.

## Risks / Trade-offs

- [Le contrat Brother interdit de redistribuer `bpac.js`] → Lecture du contrat avant tout ajout au dépôt (tâche 1.1) ; à défaut d'accord, repli décrit dans la décision 2.
- [L'extension refuse le domaine de Dolibarr] → Vérifié avant tout autre développement (tâche 1.2).
- [b-PAC n'ouvre pas un modèle servi par le module] → Vérifié juste après (tâche 1.3) ; à défaut, revoir la décision 6 avant de poursuivre.
- [Le protocole de l'extension change ou `bpac-js` n'est plus maintenue] → Version figée, adaptateur isolé, délai maximal et message d'échec explicite.
- [Une impression abandonnée par `bpac-js` reprend si l'extension répond en retard] → Le contrôle préalable détecte la plupart des blocages avant l'impression ; au-delà, le message demande de vérifier l'imprimante avant de recommencer.
- [`ret` confirme l'envoi, pas la sortie papier] → Le message annonce un envoi à l'imprimante, pas une étiquette imprimée.
- [Le nom de l'étiqueteuse varie d'un poste à l'autre] → L'utilisateur choisit dans la liste à chaque impression ; donner le même nom Windows à l'imprimante sur tous les postes évite ce choix.
- [Le rouleau chargé diffère du modèle] → b-PAC ne le signale pas toujours ; le modèle utilisé est affiché dans la confirmation.
- [Le nom du support lu dans le modèle dépend du pilote ou de sa langue] → Vérifié tôt sur la QL-700 (tâche 1.4), avant de développer le contrôle du support.
- [Une évolution de Dolibarr modifie `llx_document_model`] → Accès uniquement par les fonctions de Dolibarr, regroupés dans une classe du module.
- [Archive malveillante déposée comme modèle] → Dépôt réservé aux administrateurs, taille limitée et lecture en mémoire du seul `label.xml`.

## Migration Plan

1. Copier le module dans `custom/shippinglabel` et l'activer : DK-22205 devient le modèle actif par défaut.
2. Préparer chaque poste, puis lancer la vérification et l'impression de test.
3. Retour arrière : désactiver le module. Les modèles déposés ou modifiés, leur état et les réglages sont conservés, sans effet sur les expéditions.

## Open Questions

- Numéro de module définitif : à réserver auprès de Dolibarr avant une diffusion publique. Un numéro de la plage de développement convient d'ici là.
