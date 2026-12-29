# Design

## Context

Motivation et périmètre : voir `proposal.md`. Comportement attendu : voir `specs/`.

Éléments vérifiés dans le code de Dolibarr 24.0.3 :

- `expedition/card.php` initialise le contexte de hook `expeditioncard` et appelle `addMoreActionsButtons` dans la barre d'actions, uniquement pour les utilisateurs internes.
- Les statuts sont `-1` annulée, `0` brouillon, `1` validée, `2` clôturée et `3` en cours.
- Le modèle de bordereau `espadon` cherche le contact `SHIPPING` sur l'objet d'origine s'il existe, sinon sur l'expédition. Il compose ensuite le nom avec `pdfBuildThirdpartyName()` et l'adresse avec `pdf_build_address()`.

Une page de test hors Dolibarr, servie par `http://localhost`, a imprimé avec succès sur une QL-700 avec un rouleau continu de 62 mm. Restent à vérifier : l'extension sur le domaine HTTPS de Dolibarr, le format DK-11208 et l'ouverture d'un modèle par une adresse du module.

### Protocole de l'extension b-PAC

La page émet sur `document` un `CustomEvent("bpac_send")` dont `detail` contient `method` et les paramètres. L'extension répond par un événement portant le nom de la méthode. `detail.connect` vaut `false` si b-PAC est injoignable, `detail.ret` donne le résultat.

| Étape | Méthode | Paramètres | Réponse utile |
|---|---|---|---|
| Ouvrir le modèle | `IDocument::Open` | `filePath` | `ret` |
| Obtenir l'imprimante | `IDocument::GetPrinter` | | `p` |
| Lister les imprimantes | `IPrinter::GetInstalledPrinters` | `p` | `printers` |
| Tester la connexion | `IPrinter::IsPrinterOnline` | `p`, `name` | `ret` |
| Choisir l'imprimante | `IDocument::SetPrinter` | `name`, `fit` (0) | `ret` |
| Choisir le support | `IDocument::SetMediaByName` | `name`, `fit` (0) | `ret` |
| Trouver un champ | `IDocument::GetObject` | `name` | `p` |
| Remplir un champ | `IObject::SetText` | `p`, `text` | aucune réponse |
| Relire un champ | `IObject::GetText` | `p` | `text` |
| Démarrer | `IDocument::StartPrint` | `docName`, `option` (1 = coupe automatique) | `ret` |
| Imprimer | `IDocument::PrintOut` | `copyCount`, `option` (0) | `ret` |
| Terminer | `IDocument::EndPrint` | | `ret` |
| Fermer | `IDocument::Close` | | `ret` |
| Lire l'erreur | `IDocument::GetErrorCode` | | `errorCode` |

L'extension signale sa présence par la classe `bpac-extension-installed` sur `document.body`, parfois après le chargement de la page.

## Goals / Non-Goals

**Goals:**

- Isoler b-PAC dans un seul fichier JavaScript, remplaçable si le protocole change.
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

Le module contient son propre client, sans dépendance et limité aux méthodes du tableau ci-dessus. Les réponses n'ayant pas d'identifiant de requête, les appels sont strictement séquentiels, avec un délai maximal de 15 secondes. `SetText` ne répondant pas, chaque champ est relu avant l'impression.

*Alternative écartée* : intégrer `bpac.js` de Brother, dont les conditions de redistribution n'ont pas été vérifiées, ou la bibliothèque `bpac-js`, qui embarque ce fichier.

### 3. Adresse composée par le module

Un service PHP renvoie `destinataire` et `reference` en JSON. Il suit les règles de choix du bordereau, réutilise `pdfBuildThirdpartyName()` pour le nom et `dol_format_address()` pour l'adresse, puis ajoute le pays s'il diffère.

*Alternative écartée* : appeler `pdf_build_address()`. Selon la configuration, cette fonction ajoute téléphone, e-mail ou numéro de TVA, que les specs excluent.

### 4. Données chargées au moment du clic

Le bouton ne contient que l'identifiant de l'expédition. L'adresse est demandée au clic à un point d'accès qui contrôle le droit `expedition/lire`, l'entité, le type d'utilisateur et le statut. L'adresse est ainsi à jour et le contrôle reste côté serveur.

### 5. Formats dans une table dédiée

La table `llx_shippinglabel_format` contient l'entité, le nom, le nom du support, le fichier du modèle et sa provenance (livré ou déposé). Le format par défaut est une constante du module, ce qui garantit son unicité. Les modèles déposés sont rangés dans le répertoire de documents du module, sous un nom généré.

Un `.lbx` est une archive ZIP qui contient `label.xml`. Le contrôle lit les attributs `objectName` de ce fichier, sans extraire l'archive sur le disque, avec une taille maximale et sans résolution d'entités XML externes.

*Alternative écartée* : des formats codés en dur, qui imposeraient une nouvelle version pour chaque rouleau.

### 6. Modèles servis par une adresse sans connexion

C'est b-PAC, et non la page, qui peut télécharger le modèle : la session Dolibarr n'est donc pas garantie. Un point d'accès sans connexion sert les seuls modèles enregistrés, désignés par leur identifiant. Son adresse se termine par `.lbx`, comme dans la page de test. Les modèles ne contiennent aucune donnée de client.

*Alternative écartée* : copier les modèles sur chaque poste, ce qui complique toute mise à jour.

### 7. Imprimante du poste dans `localStorage`

Le nom de l'imprimante dépend du poste, pas de l'utilisateur. Le choix local prime sur le réglage général. Il se fait depuis la fiche expédition, accessible aux utilisateurs non administrateurs.

### 8. Licence Apache 2.0

Le code est écrit pour ce projet. Le squelette ModuleBuilder de Dolibarr, sous GPL, ne doit pas être copié dans le dépôt. Les modèles `.lbx` livrés sont créés dans P-touch Editor, et non dérivés des exemples installés avec ce logiciel.

## Risks / Trade-offs

- [L'extension refuse le domaine de Dolibarr] → Vérifié en premier (tâche 1.1), avant tout autre développement.
- [b-PAC n'ouvre pas un modèle servi par le module] → Vérifié en même temps ; à défaut, revoir la décision 6 avant de poursuivre.
- [Le protocole de l'extension change] → Client isolé, délai maximal et message d'échec explicite.
- [`ret` confirme l'envoi, pas la sortie papier] → Le message annonce un envoi à l'imprimante, pas une étiquette imprimée.
- [Le rouleau chargé diffère du format] → b-PAC ne le signale pas toujours ; le format utilisé est affiché dans la confirmation.
- [Archive malveillante déposée comme modèle] → Dépôt réservé aux administrateurs, taille limitée et lecture en mémoire du seul `label.xml`.

## Migration Plan

1. Copier le module dans `custom/shippinglabel` et l'activer : la table et les formats livrés sont créés.
2. Préparer chaque poste, puis lancer la vérification et l'impression de test.
3. Retour arrière : désactiver le module. La table et les modèles déposés sont conservés, sans effet sur les expéditions.

## Open Questions

- Numéro de module définitif : à réserver auprès de Dolibarr avant une diffusion publique. Un numéro de la plage de développement convient d'ici là.
