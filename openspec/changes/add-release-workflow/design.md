# Design

## Context

Voir `proposal.md` pour la motivation. État du dépôt :

- Il est public, sans tag, sans release et sans workflow. `main` n'est pas protégée.
- La version figure à un seul endroit : `$this->version = '1.1.0';` dans `core/modules/modShippingLabel.class.php`.
- `.gitattributes` exclut déjà des archives les tests, les outils et OpenSpec, avec `export-ignore`.
- Les tests PHP demandent un Dolibarr complet, fourni par `dev/docker-compose.yml`. Les tests JavaScript utilisent `node --test`.

Contraintes de Dolibarr, lues dans le code de la version 24.0 et vérifiées sur la 24.0.3 :

- **Nom du ZIP** (`admin/modules.php`) : il doit finir par un tiret, puis des chiffres et des points. `module_shippinglabel-1.1.0.zip` est accepté ; `-v1.1.0.zip` et `-1.1.0-rc.1.zip` sont refusés. Dolibarr en déduit le dossier attendu à la racine, `shippinglabel`.
- **Mise à jour** : le dossier du module est supprimé, puis remplacé. Les modèles déposés sont dans le répertoire de documents et ne sont pas touchés.
- **Recherche de version** (`DolibarrModules::checkForUpdate()`) : Dolibarr lit l'adresse `url_last_version`, suit les redirections, exige moins de 30 caractères et compare avec `version_compare()`. Il **ne vérifie pas le code HTTP**. Seuls les modules actifs sont contrôlés.

## Goals / Non-Goals

**Goals:**

- Tout échec avant l'envoi laisse le dépôt public intact ; tout échec après l'envoi se reprend sans intervention sur git.
- La logique de version et d'archive s'exécute et se teste sur un poste, sans GitHub.

**Non-Goals:**

- Signer les archives ou les tags.
- Annuler automatiquement une release publiée : on corrige en publiant une version supérieure.

## Decisions

### 1. Quatre jobs, l'envoi après toutes les vérifications

```text
verifier --> tester --> preparer et pousser --> publier
```

| Job | Rôle | Droit sur le dépôt |
|---|---|---|
| `check` | Branche, format et progression de la version | lecture |
| `test` | PHPUnit dans Dolibarr, puis `node --test` | lecture |
| `tag` | Descripteur, commit, tag, ZIP, contrôle, dépôt des fichiers comme artefact, puis envoi | écriture |
| `publish` | Release GitHub à partir de l'artefact | écriture |

Deux écarts avec l'ordre demandé au départ : la version est contrôlée avant les tests, car cela prend quelques secondes ; le ZIP est fabriqué avant l'envoi du tag, pour qu'une archive incorrecte ne laisse pas de tag sans release.

`publish` est séparé pour que « Re-run failed jobs » ne relance que lui. L'artefact est déposé **avant** l'envoi : si le tag est public, le ZIP est donc disponible. À la reprise, un brouillon laissé par la tentative précédente est supprimé ; une release déjà publiée n'est jamais modifiée.

*Alternative écartée* : un seul job. Une reprise repartirait du début et serait bloquée par le tag déjà existant.

### 2. Envoi atomique sur `main`

`git push --atomic origin HEAD:main vX.Y.Z`, depuis le commit sur lequel le workflow a été lancé et testé. Si `main` a avancé, git refuse l'ensemble. Aucun `--force`.

Le commit est signé de `github-actions[bot]` avec le `GITHUB_TOKEN`. Un envoi fait avec ce jeton ne déclenche pas d'autre workflow.

*Alternative écartée* : passer par une pull request de version. Elle ajoute une étape manuelle et n'a d'intérêt que si `main` devient protégée.

### 3. Un script Node.js, `dev/release.js`

Il fournit `check <version>` et `build <version>`, sans dépendance. Le workflow ne fait que l'appeler, et `test/js/release.test.js` le teste avec `node --test` dans un dépôt git temporaire. Node.js 24 est déjà requis pour le développement.

- Format : `^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$`. Comparaison numérique, champ par champ.
- Descripteur : le script échoue s'il ne trouve pas exactement une ligne `$this->version`.

*Alternatives écartées* : du shell dans le YAML, difficile à tester ; `semantic-release` ou `release-please`, qui choisissent eux-mêmes la version et ajoutent des dépendances.

### 4. ZIP produit par `git archive`

`git archive --format=zip --prefix=shippinglabel/ HEAD`, sur le commit de version, ne prend que des fichiers versionnés et applique les `export-ignore` existants. `/.github` y est ajouté.

Contrôle avant la création du tag : dossier racine unique, descripteur présent avec la bonne version, et aucun élément à la racine du module hors d'une liste autorisée (`admin`, `ajax`, `class`, `core`, `img`, `js`, `labels.php`, `langs`, `lib`, `public`, `templates`, `LICENSE`, `README.md`). Le nom du fichier est comparé à la règle de Dolibarr par un test. Un nouveau dossier de développement oublié dans `.gitattributes` fait ainsi échouer la release au lieu d'être diffusé.

### 5. Dernière version lue dans un fichier de la release

`url_last_version` vaut `https://github.com/Dites-Telecom/dolibarr-shipping-label/releases/latest/download/version.txt`. GitHub redirige cette adresse vers la dernière release publiée, hors brouillons.

| Source | Résultat sur Dolibarr 24.0.3 |
|---|---|
| API GitHub `releases/latest` | Erreur : réponse de plus de 30 caractères |
| `VERSION` sur `main`, par `raw.githubusercontent.com` | Annonce la version avant sa release ; si le fichier manque, « 404: Not Found » devient une fausse version `404NotFound`, jugée plus récente |
| **`version.txt` de la release** | Si le fichier manque, « Not Found » n'est pas jugé plus récent : aucune fausse alerte |

La redirection de GitHub vers un fichier de release a été suivie avec succès par Dolibarr, sur un autre dépôt public.

### 6. Sécurité du workflow

- Droits en lecture par défaut ; `contents: write` seulement pour `tag` et `publish`.
- La version saisie passe par une variable d'environnement, jamais directement dans une commande shell.
- Les actions externes se limitent à celles de GitHub (`actions/*`), fixées par empreinte de commit.
- `concurrency` sur un groupe unique, sans annulation de l'exécution en cours.

## Risks / Trade-offs

- [`main` devient protégée et refuse l'envoi] → l'envoi échoue sans rien publier ; prévoir une exception ou revoir la décision 2.
- [Le commit de version n'est pas testé lui-même] → il ne diffère du commit testé que par une ligne, contrôlée dans le ZIP.
- [Renommer ou rendre privé le dépôt] → un renommage est redirigé par GitHub ; un dépôt privé rendrait la recherche muette.
- [Serveur sans accès à Internet] → Dolibarr peut répondre qu'aucune mise à jour n'existe plutôt que signaler l'échec ; ce comportement vient de Dolibarr et est indiqué dans le README.
- [`checkForUpdate()` change dans Dolibarr] → des tests PHP l'exécutent dans le Dolibarr de test. Comme il refuse les adresses locales, un faux proxy répond à la place d'Internet.
- [Un autre module utilise le même numéro] → peu probable avec un tirage au hasard parmi près de 500 000 numéros, mais aucune réservation ne le garantit. Une diffusion sur DoliStore demanderait un numéro réservé.
- [Test complet possible seulement sur GitHub] → la logique est testée localement ; la première release sert de validation finale.

## Migration Plan

1. Fusionner le changement dans `main` : GitHub ne propose un workflow manuel que s'il existe sur la branche par défaut.
2. Remplacer le numéro de module provisoire.
3. Publier la première version, au moins `1.1.1`, l'installer par ZIP et vérifier la recherche de mises à jour.
4. Mettre à jour à la main les installations en 1.1.0 ou antérieures.

Retour arrière : supprimer le workflow n'a aucun effet sur les versions publiées. Une version défectueuse est corrigée par une version supérieure. En attendant, supprimer sa release fait annoncer de nouveau la précédente.
