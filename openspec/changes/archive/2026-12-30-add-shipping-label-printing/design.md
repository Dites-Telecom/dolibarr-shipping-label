# Design

## Context

Motivation et périmètre : voir `proposal.md`. Comportement attendu : voir `specs/`.

Éléments vérifiés dans le code de Dolibarr 24.0.3 :

- `expedition/card.php` initialise le contexte de hook `expeditioncard` et appelle `addMoreActionsButtons` dans la barre d'actions, uniquement pour les utilisateurs internes.
- Les statuts sont `-1` annulée, `0` brouillon, `1` validée, `2` clôturée et `3` en cours.
- Le modèle de bordereau `espadon` cherche le contact `SHIPPING` sur l'objet d'origine s'il existe, sinon sur l'expédition. Il compose ensuite le nom avec `pdfBuildThirdpartyName()` et l'adresse avec `pdf_build_address()`.

Une page de test hors Dolibarr, servie par `http://localhost`, a imprimé avec succès sur une QL-700 avec un rouleau continu de 62 mm. Elle utilisait un client b-PAC écrit pour l'occasion, dont le module reprend le principe. Le module a ensuite imprimé une étiquette depuis le serveur Dolibarr en HTTPS, avec un modèle servi par sa propre adresse. L'impression en paysage est vérifiée pour les deux modèles livrés : DK-22205 sur une QL-720NW, DK-11208 sur une QL-700.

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

### Contrat du SDK Brother b-PAC

Lecture du contrat installé avec le SDK 3.4 (`Doc/bPAC3Eula.pdf`), article 2(I) :

- `bpac.js` peut être redistribué au sein d'une application, sans aucune modification (a, f). Sa copie du dossier d'exemples est modifiable (b).
- Dans les deux cas, le contrat doit être joint (i) et l'application doit interdire à ses utilisateurs de redistribuer ces fichiers (j).

Cette dernière condition est incompatible avec une diffusion publique sous Apache 2.0, qui autorise la redistribution. `bpac-js` 3.0.0, sous MIT, contient une version recompilée de `bpac.js` : sa licence ne lève pas cette condition.

### Protocole de l'extension b-PAC

La page émet sur `document` un `CustomEvent("bpac_send")` dont `detail` contient `method` et les paramètres. L'extension répond par un événement portant le nom de la méthode, sans identifiant de requête. `detail.connect` vaut `false` si b-PAC est injoignable, `detail.ret` donne le résultat.

Méthodes utilisées par le module :

| Étape | Méthode | Paramètres | Réponse utile |
|---|---|---|---|
| Ouvrir le modèle | `IDocument::Open` | `filePath` | `ret` |
| Lire le support du modèle | `IDocument::GetMediaName` | | `name` |
| Choisir l'imprimante | `IDocument::SetPrinter` | `name`, `fit` (0) | `ret` |
| Obtenir l'imprimante | `IDocument::GetPrinter` | | `p` |
| Tester la connexion | `IPrinter::IsPrinterOnline` | `p`, `name` | `ret` |
| Lister les supports | `IPrinter::GetSupportedMediaNames` | `p` | `mediaNames` |
| Lister les imprimantes | `IPrinter::GetInstalledPrinters` | `p` | `printers` |
| Trouver un champ | `IDocument::GetObject` | `name` | `ret`, `p` |
| Remplir un champ | `IObject::SetText` | `p`, `text` | aucune réponse |
| Relire un champ | `IObject::GetText` | `p` | `text` |
| Obtenir l'image | `IDocument::GetImageData` | `type`, `width`, `height` | `image` |
| Imprimer | `IDocument::StartPrint`, `PrintOut`, `EndPrint` | `docName`, `option`, `copyCount` | `ret` |
| Fermer | `IDocument::Close` | | `ret` |

L'extension signale sa présence par la classe `bpac-extension-installed` sur `document.body`, parfois après le chargement de la page.

### Règles d'adressage de La Poste

Sources consultées en décembre 2026 : [aide en ligne](https://aide.laposte.fr/kb/guide/fr/comment-saisir-correctement-une-destination-CqmMXgvqbs), valable pour le courrier et les colis ; spécification SP8855 v1.14, [volume 2](https://lastation.laposte.fr/sites/p8_u1/files/2026-07/SP8855-Volume%202_V1.14%20-%20Adressage%20des%20plis.pdf) et [volume 4](https://lastation.laposte.fr/sites/p8_u1/files/2026-07/SP8855-Volume%204_V1.14%20-%20Signaletique%20du%20pli.pdf), écrite pour la presse et utilisée ici comme repère. La norme AFNOR NF Z10-011, payante, n'a pas été consultée.

| Règle | Source |
|---|---|
| 6 lignes au maximum en France, 7 à l'étranger, 38 caractères par ligne | Aide en ligne |
| Majuscules obligatoires sur la ligne du code postal, conseillées dès la ligne 3 | Aide en ligne |
| Pas de ponctuation ni d'italique | Aide en ligne |
| Pas d'accents (recommandation) | SP8855, volume 4 |
| Caractères de 2,5 à 5 mm de haut ; un autre passage du volume 4 admet 1,8 mm | SP8855, volumes 2 et 4 |
| À l'étranger, suivre les normes locales | Aide en ligne |

## Goals / Non-Goals

**Goals:**

- Isoler b-PAC derrière un seul fichier JavaScript du module, pour pouvoir changer de solution sans toucher au reste.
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

### 2. Client b-PAC écrit pour le module

Un seul fichier du module, `js/bpac_client.js`, dialogue avec l'extension par les événements décrits plus haut, comme dans la page de test. Il n'inclut aucun fichier de Brother et assure :

- **Contrôle préalable** : présence de l'imprimante, connexion, support et champs, avant tout appel à `StartPrint`.
- **Délai de 15 secondes** sur chaque demande.
- **Un seul traitement à la fois**, les réponses de l'extension n'ayant pas d'identifiant de requête.
- **Messages traduits**, choisis selon l'étape en échec. Les données de l'étiquette ne sont ni affichées dans les erreurs ni journalisées.

*Alternatives écartées* :

- `bpac-js` ou `bpac.js` livré avec le module : incompatible avec la licence Apache 2.0 du module, voir le contrat ci-dessus.
- `bpac-js` chargé depuis un CDN : un script tiers s'exécuterait dans les pages de Dolibarr et l'impression dépendrait de ce service.
- Demander à chaque administrateur d'installer lui-même `bpac-js` : une étape de plus, pour un protocole déjà validé.

### 3. Adresse composée par le module

Un service PHP renvoie `destinataire` et `reference` en JSON. Il suit les règles de choix du bordereau, réutilise `pdfBuildThirdpartyName()` pour le nom et `dol_format_address()` pour l'adresse, puis ajoute le pays s'il diffère.

*Alternative écartée* : appeler `pdf_build_address()`. Selon la configuration, cette fonction ajoute téléphone, e-mail ou numéro de TVA, que les specs excluent.

Le module met ensuite l'adresse en forme, à part des noms, selon les règles de `shipping-label-content`. Le traitement complet est réservé à la France, outre-mer compris : ailleurs, retirer accents ou virgules pourrait rendre fausse une adresse valide. Les apostrophes et les tirets sont conservés, comme dans l'exemple « 25 RUE DE L'EGLISE » de La Poste.

*Alternatives écartées* :

- Normaliser aussi les noms : les majuscules n'y sont pas exigées, et le nom doit rester celui du client.
- Abréger ou tronquer les lignes trop longues : risque de rendre l'adresse fausse.
- Corriger les fiches des tiers : l'impression ne doit pas modifier les données de Dolibarr.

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

C'est b-PAC, et non la page, qui peut télécharger le modèle : la session Dolibarr n'est donc pas garantie. Un point d'accès sans connexion sert les seuls modèles de la liste, désignés par leur entité et leur nom, comparés à la liste et jamais utilisés comme chemin. Constaté avec b-PAC 3.4 : il retire les paramètres (`?…`) de l'adresse. L'entité et le nom sont donc dans le chemin : `public/template.php/1/DK-22205.lbx`. Le serveur web doit transmettre ce chemin à PHP, ce qu'Apache fait par défaut. Les modèles ne contiennent aucune donnée de client.

*Alternative écartée* : copier les modèles sur chaque poste, ce qui complique toute mise à jour.

### 7. Fenêtre d'impression en jQuery UI

La fenêtre utilise la même boîte `dialog` de jQuery UI que la validation, avec la même largeur, la même disposition et les listes `selectarray()` de Dolibarr. Le bouton principal est à la même place que « Oui ». Elle s'ouvre sans recharger la page.

Les modèles et les choix par défaut viennent du serveur. La liste des étiqueteuses est remplie à l'ouverture par le client b-PAC, car seul le poste connaît ses imprimantes. Aucun choix n'est mémorisé : chaque ouverture repart des réglages du panneau d'administration.

*Alternatives écartées* :

- Appeler `formconfirm()` : la redirection à la confirmation interromprait l'impression, qui se déroule dans la page.
- Mémoriser une étiqueteuse par poste : la fenêtre permet déjà d'en changer, et la valeur par défaut doit rester celle du panneau d'administration.

### 8. Panneau d'administration

Une seule page, `admin/setup.php`, déclarée dans le descripteur du module et réservée aux administrateurs. Ses sections suivent l'ordre de la page des expéditions de Dolibarr :

1. **Imprimante** : imprimante par défaut, état vu de ce poste et bouton de vérification.
2. **Modèles d'étiquette** : tableau décrit plus haut, avec aperçu, test, téléchargement, suppression ou retour à l'original, puis dépôt d'un fichier.
3. **Options d'impression** : exemplaires et coupe automatique, dans un formulaire propre au module. La classe `FormSetup` de Dolibarr ne permet pas de refuser une valeur hors limites.

Les réglages sont enregistrés côté serveur, avec le jeton anti-CSRF de Dolibarr. La détection des imprimantes, l'état, l'aperçu et le test passent par le client b-PAC du navigateur : ils complètent la page sans jamais bloquer l'enregistrement, car l'administrateur n'est pas forcément sur un poste d'impression.

*Alternative écartée* : ajouter ces réglages à la page des expéditions de Dolibarr, ce qui demanderait de modifier le cœur.

### 9. Licence Apache 2.0

Le code du module est écrit pour ce projet et publié sous Apache 2.0. Il n'inclut aucun fichier tiers. L'extension et le composant client b-PAC sont installés sur chaque poste depuis le site de Brother. Le squelette ModuleBuilder et la page des modèles d'expédition de Dolibarr, sous GPL, ne doivent pas être copiés dans le dépôt : seule leur présentation est reprise. Les modèles `.lbx` livrés sont produits par `dev/build_templates.py`, écrit pour ce projet, et non dérivés des exemples installés avec P-touch Editor. Ils restent modifiables dans ce logiciel.

### 10. DK-22205 en paysage, 100 × 62 mm

Le rouleau de 62 mm limitait la largeur du texte : dans l'ancien format de 62 × 29 mm, une ligne de 38 majuscules était réduite à environ 1,85 mm de haut. En paysage, le texte suit la longueur du rouleau. Avec 100 mm, la même ligne mesure de 2,7 à 3,1 mm selon les lettres, et une adresse courte environ 3,6 mm. Ces hauteurs ont été relevées sur l'image produite par b-PAC, sans impression.

Le champ `destinataire` utilise un cadre fixe (`FIXEDFRAME`) sans retour à la ligne : le texte est réduit jusqu'à ce que la ligne la plus longue tienne. Au-delà de 38 caractères, les lettres peuvent descendre sous 2,5 mm.

*Alternatives écartées* :

- 90 mm : environ 2,6 mm, trop proche du minimum de 2,5 mm.
- Allonger l'étiquette en portrait : la largeur du texte resterait limitée.
- Garder le cadre `LONGTEXTFIXED` de DK-11208 : b-PAC y coupe une ligne longue en deux au lieu de la réduire.

## Risks / Trade-offs

- [DK-22205 n'a pas été imprimé en paysage sur une QL-700] → Accepté : l'étiquette est conforme sur une QL-720NW, et la QL-700 reconnaît le support du modèle (tâche 1.4).
- [Une étiquette consomme 3,4 fois plus de rouleau qu'à 29 mm] → Accepté pour la lisibilité ; un modèle plus court peut être déposé.
- [Un DK-22205 déjà modifié et redéposé garde l'ancien format] → Comportement voulu ; « Rétablir le modèle d'origine » donne le nouveau, ce que le README signale.
- [L'extension refuse le domaine de Dolibarr] → Vérifié avant tout autre développement (tâche 1.2).
- [b-PAC n'ouvre pas un modèle servi par le module] → Vérifié juste après (tâche 1.3) ; à défaut, revoir la décision 6 avant de poursuivre.
- [Le protocole de l'extension change] → Client isolé dans un seul fichier, délai maximal et message d'échec explicite.
- [Une demande abandonnée après 15 secondes a pu atteindre l'imprimante] → Le contrôle préalable détecte la plupart des blocages avant l'impression ; au-delà, le message demande de vérifier l'imprimante avant de recommencer.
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
