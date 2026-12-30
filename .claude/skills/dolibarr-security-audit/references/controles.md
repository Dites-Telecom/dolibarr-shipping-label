# Contrôles

Parcourir tous les thèmes. Pour chacun, noter « conforme », « constat », « sans objet » ou « non fait », avec la preuve. Les motifs cités aident à chercher ; leur absence ne prouve rien.

## 1. Accès sans connexion

- Pages définissant `NOLOGIN` : le besoin est-il réel et expliqué ? Quelles données exactes sortent ? Des paramètres permettent-ils d'en obtenir d'autres (entité, nom, élément inactif, énumération) ?
- La page vérifie-t-elle que le module est actif ?
- Chaque fichier PHP livré, appelé directement par son URL sans passer par Dolibarr : exécute-t-il une action ? Peut-il révéler un chemin ou une erreur ? Une classe qui échoue sur une constante absente n'est au pire qu'une fuite de chemin, selon `display_errors`.
- Fichiers livrés dans l'archive : comparer `git ls-files` et les règles `export-ignore` de `.gitattributes`. Signaler tests, `vendor/`, `dev/`, configuration du projet et fichiers cachés.
- Fichiers lisibles si le dossier est installé par `git clone` ou copié avec `vendor/` : risque de déploiement, « à confirmer ».

## 2. Contournement des sécurités de Dolibarr

- Constantes `NO…` et `CSRFCHECK_WITH_TOKEN` : pour chacune, son effet, sa justification et ce qui la remplace.
- `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_FILES`, `$_SERVER` lus directement : la valeur est-elle validée avant usage ?
- `GETPOST(…, 'none')` ou filtre trop large pour l'usage.
- Page n'incluant pas `main.inc.php`.
- Droits forcés : `$user->admin = 1`, `$user->rights` modifié, `$user->fetch()` d'un autre compte, `$conf->entity` changé.
- Hook du module renvoyant une valeur qui remplace un contrôle de Dolibarr, dont un hook `restrictedArea`.
- `eval`, `dol_eval`, `include` ou `call_user_func` sur une valeur extérieure ; `unserialize` ; commandes système.

## 3. Permissions

- Chaque point d'entrée contrôle-t-il l'activation du module, puis le droit précis, **avant** de lire ou d'agir ?
- Le contrôle arrête-t-il vraiment la page ? Un `restrictedArea(…, nodie = 1)` dont le résultat est ignoré ne protège rien.
- L'action est-elle contrôlée côté serveur, et pas seulement par un bouton masqué ou un menu ?
- Les réglages sont-ils réservés aux administrateurs, y compris les téléchargements et les actions par GET ?
- Droits et menus du descripteur : cohérents avec les pages ?

## 4. Restriction par fiche

Pour chaque fiche lue par un identifiant venant de la requête, comparer avec l'appel de la fiche standard dans `dolibarr-24.md`.

- Commercial sans `societe/client/voir` : tiers, contacts **et** expéditions des autres refusés ?
- Utilisateur externe : refusé, ou limité à son tiers ?
- Contact privé d'un autre utilisateur : refusé ?
- Autre entité : refusée ? Attention à `Contact::fetch()`. Vérifier aussi les fichiers et les réglages.
- Listes, suggestions, compteurs et messages d'erreur : mêmes restrictions ? Un message différent révèle-t-il qu'une fiche existe ?
- Paramètres couplés, comme un tiers et un contact : leur lien est-il vérifié ?

## 5. Accès indirects

- Lister chaque objet lu à partir d'un autre : `fetch_thirdparty`, `fetch_contact`, `fetch_origin`, `getIdContact`, `new Contact` suivi de `fetch`, ou une fonction de Dolibarr qui en charge un.
- Pour chacun : ses propres droits sont-ils contrôlés ? Quelles données sortent ? Pour quel profil ?
- Comparer à ce que Dolibarr montre déjà au même utilisateur. Une exposition identique reste à signaler, avec une gravité réduite et la comparaison citée.

## 6. Anti-CSRF

- Lister toutes les modifications : base, réglages, fichiers, session. Pour chacune, la requête qui la déclenche.
- Un jeton est-il exigé quel que soit `MAIN_SECURITY_CSRF_WITH_TOKEN` ? Sinon, dire à partir de quelle valeur l'action est protégée.
- Modification déclenchée sans paramètre `action` : aucun jeton n'est exigé par GET.
- Jeton invalide : que fait encore la page avec les paramètres GET restants, `$_REQUEST` et `$_FILES` ?
- Le jeton figure-t-il dans une URL visible par un tiers ?

## 7. Écritures de fichiers

**Règle :** à l'exécution, le module n'écrit que sous `DOL_DATA_ROOT`.

- Recenser toutes les écritures. PHP : `fopen` en écriture, `file_put_contents`, `fwrite`, `copy`, `rename`, `move_uploaded_file`, `unlink`, `mkdir`, `rmdir`, `touch`, `chmod`, `symlink`, `tempnam`, `tmpfile`, `ZipArchive` (création et `extractTo`), `DOMDocument::save`, `imagepng` et semblables, `error_log` vers un fichier. Dolibarr : voir la liste de `dolibarr-24.md`.
- Remonter à la base de chaque chemin. Conforme : `DOL_DATA_ROOT`, `$conf->…->dir_output`, `multidir_output`, `dir_temp`. Constat : `__DIR__`, `dirname(…)`, `DOL_DOCUMENT_ROOT`, `dol_buildpath(…)`, chemin relatif ou fixe, `sys_get_temp_dir()`.
- Admis : le fichier temporaire créé par PHP lors d'un envoi ; `dev/` et `test/` s'ils sont absents de l'archive.
- Nom venant de l'utilisateur : liste blanche de caractères, extension imposée, ni `..`, ni `/`, ni `\`, ni octet nul, y compris pour une suppression.
- Fichier temporaire du module : dans le dossier documents, supprimé en cas d'échec.
- Entité : chacune son sous-dossier.
- Relecture : accès contrôlé, ou caractère public justifié.
- Toujours ajouter le contrôle manuel : le dossier documents doit être inaccessible par URL.

## 8. Injections

- Infobulles de Dolibarr : leur texte est du HTML, une donnée doit y être échappée deux fois.
- HTML et attributs en PHP : chaque valeur affichée, dont traductions avec paramètres, `data-*` et JSON.
- JavaScript : `.html()`, `innerHTML`, `append` d'une chaîne, `$.jnotify`, titres de fenêtres, HTML reçu en JSON.
- URL : `urlencode` ou `rawurlencode`, schéma `javascript:`, redirection vers une adresse fournie.
- SQL : concaténations, `ORDER BY`, listes `IN`.
- En-têtes : nom de fichier et retour à la ligne dans `Content-Disposition` ou `Location`.
- Chemins et inclusions de fichiers.

## 9. Fichiers déposés

- Antivirus de Dolibarr : appliqué, ou évité par une copie directe ?
- Envoi vérifié : `is_uploaded_file`, code d'erreur, taille.
- Contenu vérifié avant d'être conservé, sans se fier au type annoncé.
- Archive ZIP : taille décompressée limitée par une lecture bornée, et non par la taille annoncée ; rien d'extrait à un chemin venant de l'archive.
- XML : ni `LIBXML_NOENT`, ni `LIBXML_DTDLOAD` ; `LIBXML_NONET` ; DOCTYPE refusé, et expansion d'entités bornée.
- Remplacement d'un fichier existant confirmé. Fichier renvoyé avec un type neutre, `nosniff` et en téléchargement.

## 10. Données personnelles et poste d'impression

- Noms et adresses dans une URL, `dol_syslog`, `error_log`, la console, le cache HTTP, `localStorage` ou un message d'erreur.
- Réponses contenant des données personnelles : `Cache-Control: no-store`.
- Données envoyées au-delà du besoin.
- Extension d'impression : quelles données passent par les événements de `document` ? Tout script de la page peut les lire : le dire comme une limite de b-PAC. Scripts tous locaux ?
- Le nom du document envoyé à la file d'impression contient-il des données personnelles ?

## 11. Dépendances et secrets

- Dépendances de `composer.json` et `composer.lock`, scripts tiers, images Docker : usage, version, présence dans l'archive.
- Vulnérabilités connues : donner le contrôle manuel `composer audit`, ne pas affirmer.
- Secrets dans les fichiers suivis par Git : mot de passe, clé, jeton, adresse interne. Donner l'emplacement, **jamais la valeur**. Des identifiants limités au Dolibarr jetable de développement ne sont pas une fuite.

## 12. Tests de refus

- Pour chaque case « refusé » de la matrice, chercher le test qui la vérifie dans `test/`.
- Un refus non testé est un manque de test, pas une faille.
- Ne pas dire que les tests passent : ils n'ont pas été lancés.
