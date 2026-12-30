# Design

## Context

Voir `proposal.md` pour la motivation. Éléments vérifiés dans le code de Dolibarr 24.0.3 :

- Le bandeau des fiches tiers et contact et la liste des contacts affichent l'adresse par `getBannerAddress()`, qui appelle `dol_print_address()`. Cette fonction exécute le hook `printAddress` avec le type d'objet (`societe`, `contact`) et son identifiant.
- Si le hook renvoie `0`, son texte est placé **avant** l'adresse. S'il renvoie une valeur positive, il remplace l'adresse et les icônes de carte.
- Le hook s'exécute dès qu'un pays est renseigné, même sans rue ni ville.
- `getBannerAddress()` rappelle `dol_print_address()` pour l'adresse en langue étrangère, si l'option `PDF_USE_ALSO_LANGUAGE_CODE` est utilisée : le hook peut donc s'exécuter plusieurs fois pour la même fiche.
- Dans la liste des contacts, le bloc d'adresse est répété dans l'infobulle de la cellule.
- Contextes : `thirdpartycard` (fiche tiers), `contactcard` (fiche contact) et `thirdpartycontact` (onglet des contacts). La liste des contacts peut aussi figurer sur la fiche tiers.
- Le hook `printCommonFooter` s'exécute une fois, en bas de page. Son `resPrint` n'est pas affiché : le contenu doit être écrit directement.
- `restrictedArea()` contrôle le droit de lecture, l'entité, le commercial et, pour un contact, son caractère privé.
- La page `barcode/printsheet.php` est un formulaire simple (`load_fiche_titre()`, texte d'aide, lignes `tagtable`, boutons radio). Son entrée de menu est rattachée à `fk_mainmenu=tools`, en position 200.
- Les listes de tiers et de contacts sont filtrées par entité et par commercial. Celle des contacts exclut aussi les contacts privés des autres utilisateurs.
- Les suggestions de code postal et de ville viennent des fiches tiers, sans filtre par commercial, ou du dictionnaire des villes si `MAIN_USE_ZIPTOWN_DICTIONNARY` est active. Sans dictionnaire, elles exigent le droit de lire les tiers.
- L'adresse d'un tiers ou d'un contact est un seul bloc de texte. Un tiers particulier (`TE_PRIVATE`) n'a qu'un nom complet, prénom compris.
- `dol_format_address()` n'écrit le département ou l'État que pour certains pays : AU, CA, US, CN, GB, ES, TR, JP, IT et IN.

Règles de La Poste pour les six lignes, consultées en décembre 2026 : [aide en ligne](https://aide.laposte.fr/kb/guide/fr/comment-saisir-correctement-une-destination-CqmMXgvqbs), qui distingue particulier et professionnel sur les deux premières lignes.

Dans le module, la fenêtre porte un identifiant unique et une seule adresse de données (`dataUrl`), et `js/print_dialog.js` ne connaît qu'un bouton.

## Goals / Non-Goals

**Goals:**

- Garder une seule fenêtre, un seul client b-PAC, un seul bloc de choix d'impression et une seule mise en forme de l'adresse.
- Ne changer, depuis une expédition, que le choix du nombre d'exemplaires.

**Non-Goals:**

- Prendre en charge les contextes des autres onglets, même si le hook y fonctionnerait.
- Créer un modèle d'étiquette sans champ `reference` : le contrôle des modèles exige ce champ.

## Decisions

### 1. Hook `printAddress`, qui renvoie `0`

L'icône est placée entre celle de copie et l'adresse. Le hook n'agit que dans les trois contextes ci-dessus, pour `societe` (ou `thirdparty`) et `contact`, et une seule fois par fiche et par page. Comme l'icône de copie, elle est masquée sur mobile, où b-PAC n'existe pas.

*Alternatives écartées* :

- Renvoyer `1` pour placer l'icône après l'adresse : les icônes de carte disparaîtraient et le module entrerait en conflit avec les autres modules utilisant ce hook.
- `formDolBanner` : couvre le bandeau, mais pas la liste des contacts.
- Un bouton d'action en bas de fiche : loin de l'adresse et absent de la liste.

### 2. Fiche lue au moment d'afficher l'icône

Le hook ne reçoit que l'identifiant et un texte déjà mis en forme. Il lit la fiche pour connaître le nom à citer dans la fenêtre et vérifier la présence d'une rue ou d'une ville. La même fonction sert au contrôle côté serveur, pour que les deux règles restent identiques.

*Alternative écartée* : analyser le texte reçu, dont le format dépend du pays et de la configuration.

### 3. Une seule fenêtre par page, écrite en bas de page

Sur les fiches tiers et contact, `printCommonFooter` écrit la fenêtre et les scripts, seulement si une icône a été affichée. Cette information est gardée dans une propriété statique, car Dolibarr crée une instance de la classe par contexte.

Chaque icône porte, dans des attributs `data-`, l'adresse de ses données et le texte de confirmation. À l'ouverture, le script les reprend dans la fenêtre. Le bouton de l'expédition suit le même mécanisme. Le clic est géré par délégation, avec une classe et non un identifiant, car une page peut avoir plusieurs icônes. Dans l'infobulle de la liste des contacts, Dolibarr retire les liens : le pictogramme y est affiché, mais sans action. Le nom est inséré comme texte, jamais comme HTML.

*Alternative écartée* : une fenêtre par icône, qui répéterait les identifiants et les listes sur chaque ligne.

### 4. Même point d'accès, avec un paramètre `element`

`ajax/label.php` reçoit `element` : `shipment` par défaut, `societe`, `contact`, ou `free` pour la page (décision 9). Toute autre valeur est refusée. Les contrôles communs (module actif, utilisateur interne, modèle actif) restent partagés ; le droit dépend du type :

| Type | Droit | Contrôle de la fiche |
|---|---|---|
| `shipment` | `expedition/lire` | inchangé |
| `societe` | `societe/lire` | `restrictedArea()` comme `societe/card.php` |
| `contact` | `societe/contact/lire` | `restrictedArea()` comme `contact/card.php` |

L'adresse est lue au clic sur « Imprimer », comme pour une expédition. Les messages de refus et d'adresse incomplète ont un texte propre, car les actuels citent l'expédition et l'adresse de livraison.

*Alternative écartée* : un second fichier, qui dupliquerait l'initialisation et les contrôles.

### 5. Composition partagée dans `ShippingLabelContent`

La fin de `build()` (nom, contact, adresse, pays) devient une méthode commune. Une nouvelle méthode l'appelle pour un tiers ou un contact, avec une `reference` vide. Le pays absent est cherché sur le tiers du contact, puis sur la société configurée.

Un contact sans rue ni ville n'est pas imprimable, alors qu'une expédition utilise dans ce cas l'adresse de sa société. L'écart est voulu : l'icône doit imprimer l'adresse à côté de laquelle elle se trouve.

### 6. Référence vide avec les modèles actuels

Le champ `reference` est rempli avec un texte vide, ce qui efface le texte d'exemple du modèle. Le client b-PAC relit chaque champ et compare : un texte vide doit donc être relu vide.

*Alternatives écartées* :

- Ne pas envoyer le champ : le texte d'exemple « Reference » serait imprimé.
- Imprimer le code client : information interne, inutile sur un courrier.

### 7. Nombre d'exemplaires dans la fenêtre

La fenêtre contient un champ numérique limité de 1 à 10, comme celui du panneau d'administration, dont la valeur devient la valeur par défaut. Le champ est réinitialisé à chaque ouverture, comme les deux listes. Le client b-PAC reçoit déjà le nombre d'exemplaires et ne change pas. Le contrôle se fait dans le navigateur : l'impression ne passe pas par le serveur.

*Alternative écartée* : retirer le réglage du panneau d'administration, utile à ceux qui impriment toujours plusieurs exemplaires.

### 8. Bloc d'impression partagé

La fenêtre et la page utilisent le même bloc : listes des étiqueteuses et des modèles, nombre d'exemplaires, message d'état et envoi au client b-PAC. Une fonction PHP écrit les champs et un script les pilote. La fenêtre et la page n'ajoutent que leur présentation et la façon d'obtenir le texte de l'étiquette. Dans la page, la recherche des étiqueteuses se fait au chargement.

*Alternative écartée* : une copie dans la page, qui doublerait les règles de présélection, de blocage et les messages.

### 9. Page à la racine du module, impression par POST

L'entrée de menu est déclarée dans le descripteur, en position 201, pour les utilisateurs internes. La page refuse elle-même les utilisateurs externes, car masquer le menu ne suffit pas.

Au clic sur « Imprimer », le script envoie les champs par POST à `ajax/label.php` avec `element=free` et le jeton anti-CSRF. Le jeton n'est pas renouvelé par ce point d'accès, ce qui permet d'imprimer plusieurs fois. Une demande `free` faite par GET est refusée : l'adresse figurerait dans les journaux du serveur web. Le serveur contrôle les champs obligatoires et compose le texte ; le navigateur ne fait que signaler les erreurs plus tôt.

*Alternative écartée* : composer l'adresse en JavaScript, ce qui dupliquerait les règles postales.

### 10. Composition à partir des champs

Les lignes d'adresse sont réunies dans un objet tiers en mémoire, jamais enregistré, puis confiées à la composition commune de la décision 5. Les lignes de nom (civilité, prénom, nom, raison sociale, destinataire ou service) ne passent pas par l'écriture postale. L'appartement, lui, fait partie de l'adresse.

Le choix Particulier ou Professionnel limite l'adresse à six lignes en France, pays exclu.

*Alternative écartée* : un formulaire unique avec société, personne, appartement et bâtiment, qui peut produire sept lignes.

### 11. Reprise d'un tiers ou d'un contact

Les listes sont celles de Dolibarr. À la sélection, un point d'accès du module renvoie les champs du formulaire, déjà répartis, après les contrôles de la décision 4. Aucun bouton n'est nécessaire. La liste des contacts n'est affichée qu'avec le droit de les lire, et se met à jour selon le tiers.

La répartition cherche la première ligne qui commence par un chiffre : elle devient la voie, les lignes précédentes vont au-dessus et les suivantes dans le lieu-dit ou la boîte postale. Sans chiffre, la dernière ligne devient la voie. Le résultat est visible et modifiable avant l'impression.

Un contact sans adresse reprend celle du tiers, contrairement à l'icône (décision 5) : ici, l'utilisateur voit l'adresse avant d'imprimer.

### 12. Suggestions de code postal et de ville standard

Le formulaire utilise `select_ziptown()` sans restriction. Un utilisateur limité à ses tiers peut donc voir une ville provenant du tiers d'un autre commercial, sans nom ni rue. C'est un choix : cette donnée n'est pas jugée assez sensible pour s'écarter des formulaires de Dolibarr.

*Alternative écartée* : réserver les suggestions à ceux qui voient tous les tiers.

## Risks / Trade-offs

- [b-PAC refuse un texte vide ou ne le relit pas vide] → Vérifié en premier sur le poste de la QL-700 (tâche 1.1) ; à défaut, envoyer une espace, que la comparaison du client ignore déjà en fin de texte.
- [Le hook d'un autre module remplace l'adresse] → Selon l'ordre d'exécution, l'icône peut disparaître ; l'adresse reste affichée.
- [Une lecture de fiche par ligne dans la liste des contacts] → Accepté : Dolibarr fait déjà plusieurs requêtes par ligne.
- [L'icône n'apparaît pas après la mise à jour] → Les contextes ne sont enregistrés qu'à l'activation ; le README demande de désactiver puis de réactiver le module.
- [La modification de la fenêtre casse l'impression d'une expédition] → Les tests existants doivent passer, et la fenêtre est vérifiée depuis les deux types de page.
- [L'adresse reprise est mal répartie] → Aucune ligne n'est perdue et l'utilisateur corrige avant d'imprimer.
- [Un département reste choisi après un changement de pays] → Il est vidé à chaque changement de pays, et ignoré par le serveur pour les pays qui ne l'écrivent pas.
- [La page est ouverte sur un poste sans étiqueteuse] → La cause est affichée et « Imprimer » est désactivé ; aucun PDF n'est proposé.
- [Le tiers et le contact portent le même nom] → Le nom est imprimé deux fois, comme sur le bordereau d'expédition.

## Migration Plan

1. Mettre à jour les fichiers du module, puis le désactiver et le réactiver.
2. Vérifier l'icône sur une fiche tiers et l'entrée du menu Outils, puis imprimer une étiquette depuis chacune.
3. Retour arrière : remettre la version précédente, puis désactiver et réactiver le module. Aucune donnée n'est à convertir.
