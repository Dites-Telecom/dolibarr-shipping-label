# Comportements de sécurité de Dolibarr 24.0.3

Faits lus dans le code de Dolibarr **24.0.3**. Les fonctions de contrôle d'accès, d'échappement et de dépôt ont été comparées à **24.0.4** : aucune différence pour les tiers, les contacts et les expéditions. Une version antérieure peut se comporter autrement, même au sein de la branche 24.0. Chemins relatifs à `htdocs/`. Les numéros de ligne peuvent changer d'une version à l'autre : se repérer aux fonctions.

Pour un comportement absent d'ici, lire le code public à la version visée : `https://raw.githubusercontent.com/Dolibarr/dolibarr/24.0.3/htdocs/<chemin>`. Ne jamais transmettre d'extrait du module. Sans source lisible, le constat est « à confirmer ».

## Connexion et constantes d'une page

Source : `main.inc.php`, `master.inc.php`, `filefunc.inc.php`, `waf.inc.php`.

| Constante définie avant `main.inc.php` | Effet |
|---|---|
| `NOLOGIN` | Pas de connexion exigée, pas de contrôle du compte actif, droits non chargés, restriction d'adresse IP ignorée |
| `NOIPCHECK` | Restriction d'adresse IP ignorée |
| `NOCSRFCHECK` | Contrôle du jeton désactivé, sauf si `CSRFCHECK_WITH_TOKEN` est aussi définie |
| `CSRFCHECK_WITH_TOKEN` | Contrôle du jeton imposé, même si l'administrateur l'a désactivé |
| `NOTOKENRENEWAL` | Le jeton de session n'est pas renouvelé. Ne désactive aucun contrôle |
| `NOSCANGETFORINJECTION`, `NOSCANPOSTFORINJECTION` | Filtre général contre les injections désactivé pour GET ou POST |
| `NOREQUIREMENU`, `NOREQUIREHTML`, `NOREQUIREAJAX` | Chargements en moins, sans effet sur la sécurité |
| `DOLENTITY` | Fixe l'entité, donc ses réglages. Attention si la valeur vient de la requête |

- Sans `NOLOGIN`, un visiteur anonyme reçoit la page de connexion **avec un code 200**. Le code HTTP ne prouve donc pas un accès.
- Un fichier qui n'inclut pas `main.inc.php` n'a aucune protection de Dolibarr.
- `main.inc.php` écrit dans le journal la méthode, la page et l'action, pas les autres paramètres. Le journal du serveur web, lui, contient l'URL entière.

## Jeton anti-CSRF

Source : `main.inc.php`, bloc « Check validity of token » ; valeur par défaut dans `core/class/conf.class.php`, `setValues()`.

`MAIN_SECURITY_CSRF_WITH_TOKEN` vaut **3** si elle n'est pas définie :

| Valeur | Un jeton est exigé pour |
|---|---|
| 0 | Rien, sauf si la page définit `CSRFCHECK_WITH_TOKEN` |
| 1 | Toutes les requêtes POST |
| 2 | POST, et GET dont `action` figure dans une liste d'actions sensibles |
| 3 | POST, et GET avec `action` ou `massaction`, sauf une liste d'actions jugées sans effet (`create`, `edit`, `view`, `preview`, `presend`…) |

`CSRFCHECK_WITH_TOKEN` exige un jeton pour tout POST et pour tout GET contenant `action`, quelle que soit la valeur de l'action.

- **Jeton absent alors qu'il est exigé :** code 403 et arrêt.
- **Jeton fourni mais invalide :** la page **continue**. Dolibarr vide `$_POST` (sauf `id`) et retire de `$_GET` : `action`, `massaction`, `confirm`, `confirmmassaction` et `token`. Les autres paramètres GET, `$_REQUEST` et `$_FILES` ne sont pas vidés.
- **GET sans `action` :** aucun jeton n'est exigé, à aucun niveau. Une page qui modifie des données sur un simple paramètre GET n'est donc pas protégée.

`newToken()` et `currentToken()` sont dans `core/lib/functions.lib.php`. `currentToken()` convient à un point d'accès qui définit `NOTOKENRENEWAL`.

## `restrictedArea()`

Source : `core/lib/security.lib.php`, `restrictedArea()` puis `checkUserAccessToObject()`.

```
restrictedArea($user, $features, $object = 0, $tableandshare = '', $feature2 = '',
               $dbt_keyfield = 'fk_soc', $dbt_select = 'rowid', $isdraft = 0, $nodie = 0, $mode = '')
```

- Avec `$nodie = 1`, elle renvoie 0 ou 1 et n'arrête rien : **l'appelant doit tester le résultat**.
- Si `$object` est vide, 0 ou négatif, seul le droit général est contrôlé, pas la fiche.
- Un hook `restrictedArea` d'un autre module peut accorder ou refuser l'accès avant ces contrôles.
- Pour `societe`, le droit `fournisseur/lire` suffit au contrôle général.

| `$features` | Contrôle de la fiche |
|---|---|
| `societe` | Externe : seulement son tiers. Sans `societe/client/voir` : seulement les tiers dont il est commercial, et l'entité. Sinon l'entité, si Multicompany est actif |
| `contact` | Externe : seulement les contacts de son tiers. Sans `societe/client/voir` : contacts de ses tiers **ou sans tiers**. Dans tous les cas, un contact privé est réservé à son créateur |
| `expedition` et autres documents liés à un tiers | Externe : seulement son tiers. Sans `societe/client/voir` : commercial du tiers et entité. Sinon l'entité, si Multicompany est actif |

Le contrôle des contacts privés demande `$features = 'contact'` et la table `socpeople` (ou `contact`).

**Il n'existe qu'à partir de 24.0.3.** En 24.0.0, 24.0.1 et 24.0.2, `restrictedArea()` laisse passer un contact privé. `contact/card.php` fait en plus son propre test dans ces quatre versions : `$object->priv && $object->user_creation_id != $user->id`. Un module qui accepte une version antérieure à 24.0.3 doit faire de même.

Appels des fiches standard, à comparer avec ceux du module :

| Fiche | Appel |
|---|---|
| `societe/card.php` | `restrictedArea($user, 'societe', $object->id, '&societe', '', 'fk_soc', 'rowid', 0)` |
| `contact/card.php` | `restrictedArea($user, 'contact', $id, 'socpeople&societe', '', '', 'rowid', 0)` |
| `expedition/card.php`, `contact.php`, `document.php` | `restrictedArea($user, 'expedition', $object->id, '')` |

## Droits

Source : `user/class/user.class.php`, `hasRight()`.

- `hasRight()` renvoie 0 si le module concerné est désactivé.
- `societe/client/voir` : voir tous les tiers. Sans lui, l'utilisateur est limité aux tiers dont il est commercial.
- `$user->socid` non vide : utilisateur externe. `hasRight()` lui refuse toujours `societe/client/voir`, mais pas les autres lectures.
- `accessforbidden()` (`core/lib/security.lib.php`) arrête la page.

## Lecture des fiches

Une méthode `fetch()` ne contrôle **jamais** les droits de l'utilisateur.

| Méthode | Filtre d'entité | Contact privé | Commercial |
|---|---|---|---|
| `Societe::fetch()` | Oui | Sans objet | Non |
| `Expedition::fetch()` | Oui | Sans objet | Non |
| `Contact::fetch($id)` | **Non**, pour une lecture par identifiant | **Non** | Non |

`fetch_contact()`, `fetch_thirdparty()`, `fetch_origin()` et `getIdContact()` (`core/class/commonobject.class.php`) ne contrôlent aucun droit non plus. `getIdContact()` filtre toutefois l'entité du contact.

Le modèle standard de bordereau d'expédition (`core/modules/expedition/doc/pdf_espadon.modules.php`) utilise lui aussi le contact de livraison sans contrôler le droit de le lire.

## Listes

Source : `core/class/html.form.class.php`.

- `selectcontacts()` filtre l'entité, les contacts privés, le commercial et l'utilisateur externe. Elle ne contrôle pas le droit `societe/contact/lire` : c'est à l'appelant de le faire.
- `select_thirdparty_list()`, utilisée par `select_company()`, filtre l'entité, le commercial et l'utilisateur externe. Elle ne contrôle pas le droit `societe/lire`.
- `core/ajax/ziptown.php` exige le droit de lire les tiers, sauf si le dictionnaire des villes est actif.

## Lecture des paramètres et échappement

Source : `core/lib/functions.lib.php`.

- `GETPOSTINT()` renvoie un entier.
- `GETPOST()` lit GET puis POST par défaut ; 2 comme troisième paramètre limite à POST.
- `'aZ09'` accepte aussi `_`, `-` et `.`. `'alphanohtml'` retire les balises, `"` et `../`. `'nohtml'` ne retire que les balises : guillemets et `../` restent. `'none'` ne filtre rien.
- Aucun de ces filtres ne remplace l'échappement à la sortie. `dol_escape_htmltag()` convient au texte HTML et aux attributs entre guillemets **doubles** : elle n'échappe pas l'apostrophe. `dol_escape_js()` convient aux chaînes JavaScript.
- `$langs->transnoentities()` renvoie un texte non échappé. `$langs->trans()` (`core/class/translate.class.php`) échappe le texte **mais conserve** `"` et des balises comme `<a `, `<span` ou `<b>`, y compris quand elles viennent d'un paramètre : une donnée passée en paramètre doit être échappée.
- `Form::textwithpicto()` et `Form::textwithtooltip()` (`core/class/html.form.class.php`) affichent leur infobulle comme du HTML, avec `core/js/lib_initTooltips.js`. Une donnée échappée une seule fois avant l'appel y redevient une balise active.
- Requêtes SQL : `$db->escape()` pour une chaîne entre apostrophes, `(int)` pour un nombre, `$db->sanitize()` pour une liste ou un nom de champ.

## Fichiers

- `DOL_DATA_ROOT` (`filefunc.inc.php`) vaut `$dolibarr_main_data_root`, ou `documents` à côté de `htdocs` à défaut. Rien dans le code ne garantit que ce dossier est hors de portée du serveur web.
- `$conf->entity` supérieur à 1 : les fichiers vont dans `DOL_DATA_ROOT/<entité>/<module>`. Voir `core/class/conf.class.php`, et `create_dirs()` dans `core/modules/DolibarrModules.class.php`.
- `DOL_DOCUMENT_ROOT` désigne `htdocs` : c'est une zone servie par le serveur web.
- `document.php` refuse `..` et appelle `dol_check_secure_access_document()` (`core/lib/files.lib.php`).
- `dol_move_uploaded_file()` appelle `dolCheckVirus()`, active si `MAIN_ANTIVIRUS_UPLOAD_ON` l'est. Un module qui copie lui-même un fichier déposé évite cette analyse.
- Fonctions d'écriture de `core/lib/files.lib.php` : `dol_copy`, `dol_move`, `dol_move_uploaded_file`, `dol_add_file_process`, `dol_delete_file`, `dol_delete_dir`, `dol_delete_dir_recursive`, `dol_compress_file`, `dol_uncompress`. Dans `functions.lib.php` : `dol_mkdir`, `dolChmod`.
