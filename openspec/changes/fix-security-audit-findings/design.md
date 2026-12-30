# Design

## Context

Voir `proposal.md` pour les constats. Les faits suivants ont été vérifiés dans le code public de Dolibarr :

- le contrôle des contacts privés de `restrictedArea()` est absent de 24.0.0, 24.0.1 et 24.0.2, présent en 24.0.3 et 24.0.4 ;
- `contact/card.php` contrôle lui-même `priv` et `user_creation_id` de 24.0.0 à 24.0.3, et ce contrôle n'a pas changé en 24.0.4 ;
- le texte passé à `Form::textwithpicto()` est interprété comme du HTML. Essai avec les fonctions de Dolibarr 24.0.3 : échappé une fois, un nom piégé redevient une balise active ; échappé deux fois, il reste du texte et les noms ordinaires s'affichent correctement ;
- `dolCheckVirus()` existe dès 24.0.0.

La branche actuelle est en retard sur `origin/main`, publiée en 1.1.1. Les seules différences dans les fichiers concernés portent sur `README.md` et `core/modules/modShippingLabel.class.php`.

## Goals / Non-Goals

**Goals:**

- Corriger les six constats avec des changements courts, chacun couvert par un test quand il est automatisable.

**Non-Goals:**

- Contrôler le contact de livraison d'une expédition : risque accepté.
- Protéger l'accès public aux modèles par un lien signé.

## Decisions

### 1. Contrôle du contact privé dans `shippinglabel_fetch_record()`

Après `fetch()`, refuser si `priv` est vrai et si `user_creation_id` n'est pas l'utilisateur, comme la fiche standard. Tous les accès directs à un contact passent par cette fonction : étiquette, reprise d'adresse et icône.

Autre solution : exiger Dolibarr 24.0.3. Écartée, car le module resterait dépendant d'un seul contrôle, pour quelques lignes économisées.

### 2. Double échappement dans l'infobulle

Échapper deux fois la liste des champs dans `admin/setup.php`, avec un commentaire qui explique pourquoi.

Autre solution : refuser certains caractères dans les noms de champs. Écartée, car P-touch Editor accepte des noms libres et des modèles valides seraient refusés.

### 3. Antivirus par `dolCheckVirus()`

Appeler cette fonction dans `admin/setup.php`, sur le fichier reçu et avant `store()`. `dol_move_uploaded_file()` est écartée : elle ne garde pas l'enregistrement par copie puis renommage. Le détail renvoyé par l'antivirus va dans le journal, pas à l'écran.

### 4. Avertissement plutôt que blocage des modèles inactifs

b-PAC lit les modèles sans session, et l'aperçu comme le test portent aussi sur des modèles inactifs. Les bloquer casserait ces fonctions.

### 5. Arrêt des fichiers appelés directement

Ajouter `if (!defined('DOL_DOCUMENT_ROOT')) { exit; }` avant le premier chargement des quatre fichiers qui utilisent cette constante. `class/shippinglabeladdress.class.php` charge l'un d'eux en premier et s'arrête donc aussi. Les autres fichiers ne font que déclarer du code.

### 6. README plutôt que suppression des suggestions

Les suggestions de code postal et de ville sont une fonction demandée, et Dolibarr les utilise de la même façon sur ses fiches. Le README précisera cette limite.

## Risks / Trade-offs

- **Le contrôle du contact privé ne peut pas échouer sur 24.0.3 ou 24.0.4**, car Dolibarr refuse déjà. → Le test est aussi lancé sur 24.0.0, avant et après la correction.
- **Les tests complets pourraient échouer sur 24.0.0 pour une autre raison.** → Seuls les tests d'accès aux fiches y sont exigés ; tout autre échec est signalé.
- **Un double échappement peut passer pour une erreur et être retiré.** → Commentaire dans le code et test avec un nom piégé.
