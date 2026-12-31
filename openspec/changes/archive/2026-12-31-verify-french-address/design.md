# Design

## Context

Voir proposal.md pour la motivation. Points constatés dans Dolibarr 24.0.4 et sur le portail de La Poste :

- Les quatre formulaires (tiers et contact, création et modification) nomment leurs champs de la même façon : `address`, `zipcode`, `town` et `selectcountry_id`. Changer le pays renvoie le formulaire, qui est réaffiché sans enregistrer.
- Aucun hook n'est placé à côté du champ Adresse. Le module utilise déjà `printCommonFooter` dans les contextes `thirdpartycard` et `contactcard` ; ce hook est appelé aussi sur les formulaires, avec l'action en cours.
- Le formulaire d'un contact a déjà un lien du même genre à cet endroit, « Copier l'adresse du tiers ».
- `getURLContent()` écrit dans le journal, au niveau INFO, l'URL et les en-têtes envoyés. La clé et l'adresse s'y trouveraient.
- `dolibarr_set_const()` chiffre les constantes dont le nom finit par `_KEY`, et Dolibarr les déchiffre au chargement.
- ControlAdresse v2 s'utilise en deux appels `GET`, avec l'en-tête `X-Okapi-Key` : `/adresses?q=` renvoie une liste de `{adresse, code}`, puis `/adresses/{code}` renvoie `destinataire`, `pointRemise`, `numeroVoie`, `libelleVoie`, `lieuDit`, `codePostal`, `codeCedex`, `commune`, `codeInsee` et `blocAdresse`. Le code est temporaire. Aucun score de confiance n'est documenté.

### Essais du 31 décembre 2026

Faits avec une clé Sandbox et des adresses publiques ou fictives. Rien ne dit si l'offre Freemium répond de la même façon.

| Cas | Réponse de ControlAdresse |
|---|---|
| Adresse exacte, abrégée (`av`) ou sans code postal | Le plus souvent une seule adresse, la bonne |
| CEDEX | Entreprise, `codeCedex` et commune corrects ; `lieuDit` peut contenir `BP 90205` ou `PARIS 16` |
| Lieu-dit | Trouvé ; son nom arrive dans `libelleVoie`, et non dans `lieuDit` |
| Adresse introuvable | `200` et `[]`, ou jusqu'à 30 adresses sans rapport |
| Recherche vide | `200` et 30 adresses sans rapport |
| Code inconnu | `200` et `{}` ; un code reste valable au moins quelques minutes |
| Clé fausse ou absente | `401` et `{"code": "UNAUTHORIZED"}` |

Les mots non reconnus sont conservés dans le libellé proposé (`REPUBLQIUE 12 RUE DE LA REPUBLIQUE 69002 LYON`), mais pas dans le détail. Le libellé affiché ne correspond donc pas toujours à l'adresse remplie.

**Correction des erreurs.** Rang de l'adresse attendue, comparé au géocodage de la Géoplateforme :

| Saisie | ControlAdresse | Géoplateforme |
|---|---|---|
| `12 rue de la republic 69002 lyon` | Absente des 30 adresses | 1re |
| `12 rue de la républqiue 69002 lyon` | 1re | 1re |
| `20 avenue de seggur 75007 paris` | 2e | 1re |
| `8 bd du port 95000 cergy` | 20e | 1re |
| `8 boulevard du prot 95000 cergy` | Absente | 1re |
| `8 rue du port 95000 cergy` (boulevard) | Absente | 1re |
| `1 place de la mairie 35000 renes` | Absente | 1re, sans le numéro |
| `20 avenue de segur 75001 paris` (75007) | Absente | Absente |
| `BP 1234 59650 villeneuve d ascq cedex` | Entreprises voisines | Rues sans rapport |

ControlAdresse confirme bien une adresse juste et connaît les CEDEX, mais corrige mal un nom de rue ou de ville erroné.

**Bâtiments.** ControlAdresse les renvoie dans `pointRemise`, même s'ils n'ont pas été saisis :

| Saisie | Propositions |
|---|---|
| `17 boulevard du port 95000 cergy` | `BATIMENT A LOTISSEMENT CROIX PETIT 17 BOULEVARD DU PORT`, puis la même adresse sans bâtiment |
| `bat A 17 boulevard du port 95000 cergy` | La seule adresse du bâtiment A |
| `batiment Z 17 boulevard du port 95000 cergy` | Le bâtiment A aussi, avec un `Z` en tête du libellé |
| `12 rue du plat 69002 lyon` | `ENTREE A 12 RUE DU PLAT`, puis la même adresse sans entrée |

**Bis et ter.** Pour `12 BIS RUE SALA`, `numeroVoie` vaut `12` et rien d'autre ne porte le `BIS`, sauf `blocAdresse`.

**Abréviations.** `av`, `ave`, `pl`, `r`, `imp`, `sq`, `qu`, `bat` et `res` sont comprises. `bd`, `bld`, `bvd`, `blvd`, `boul`, `fg`, `fbg` et `st` ne le sont pas.

**Ordre.** La première proposition n'est pas toujours la plus proche : `2 impasse catelin` donne d'abord `4 IMPASSE CATELIN`.

### Conditions d'utilisation

Lues sur developer.laposte.fr/cgu (version du 31 mars 2026), dans la FAQ et dans l'introduction technique :

- Il faut un Compte Pro La Poste. L'usage est permis pour sa propre activité professionnelle ou dans ses propres applications ; la revente et la mise à disposition de tiers sont interdites sans accord. Chaque société utilise donc sa propre clé.
- **Reste inconnu :** le code HTTP d'un quota dépassé, le décompte exact des appels et une éventuelle limite à la conservation des adresses. Les conditions propres à ControlAdresse ne s'affichent qu'à la souscription : l'administrateur doit les lire à ce moment. Le module traite `403` et `429` comme un quota dépassé ou une clé sans accès, et le message cite les deux causes.

## Goals / Non-Goals

**Goals:**

- Garder la clé et la règle de remplissage côté serveur, où elles se testent avec PHPUnit.
- Consommer le quota au plus juste : un appel par clic, un autre par choix.

**Non-Goals:**

- Une couche commune à plusieurs fournisseurs d'adresses.
- Un cache des réponses, un compteur de quota ou une trace des vérifications.
- La mise à jour du département, que l'étiquette n'imprime pas en France.

## Decisions

### 1. ControlAdresse plutôt que le géocodage de l'État

Choix de l'utilisateur, confirmé après les essais, pour deux raisons : ControlAdresse renvoie le bâtiment, et son écriture est la plus proche de celle que La Poste lira ensuite sur les plis. Le géocodage de la Géoplateforme est gratuit, sans clé, corrige mieux les fautes de frappe et garde les accents. Mais il n'a donné aucun bâtiment lors des essais et ignore les CEDEX et les boîtes postales : lors d'un essai, `BP 1234 59650 Villeneuve d'Ascq CEDEX` a donné `59 Rue de Lille`. ControlAdresse s'appuie sur les référentiels postaux et connaît les entreprises et les CEDEX.

### 2. Vérification dans le formulaire, pas sur la fiche

Le formulaire a déjà un enregistrement, une annulation et un contrôle des droits. Une icône sur la fiche demanderait une écriture directe en base, avec sa confirmation et ses propres droits, et ne servirait pas à la création.

### 3. Lien placé par script depuis `printCommonFooter`

Le hook imprime le bloc masqué et son script si l'action est `create`, `edit` ou celle qui réaffiche le formulaire après une erreur, si l'utilisateur est interne et peut créer la fiche, et si le contrôle est disponible (décision 9). Le script place le bloc après `#address` s'il trouve le champ, et ne fait rien sinon.

Le bloc porte l'identifiant de la France (`country_id`) ; le script compare cette valeur à `#selectcountry_id`. Cela évite de déduire le pays côté serveur, où sa source diffère selon le formulaire.

Alternative : `formObjectOptions`, appelé dans les formulaires, mais dont le résultat est imprimé dans un tableau, loin de l'adresse.

### 4. Appel par le serveur, dans un point d'accès unique

`ajax/verify.php` accepte uniquement `POST`, avec un jeton (`CSRFCHECK_WITH_TOKEN`) et `NOTOKENRENEWAL`, comme `ajax/label.php` :

| Paramètres | Réponse |
|---|---|
| `address`, `zipcode`, `town` | `{"addresses": [{"label", "code"}]}` |
| `code`, `address` | `{"fields": {"address", "zipcode", "town"}}` |

Il exige `societe/creer` ou `societe/contact/creer`, et refuse les utilisateurs externes. Il ne lit aucune fiche, donc aucun contrôle par fiche n'est nécessaire. Le `code` est encodé dans l'URL appelée, pour ne pas pouvoir en changer le chemin.

Un appel direct depuis le navigateur est écarté : il révélerait la clé.

### 5. Appel cURL direct, sans `getURLContent()`

`getURLContent()` journaliserait la clé et l'adresse. Une classe `ShippingLabelLaPoste` fait donc l'appel avec cURL : hôte fixe en HTTPS, certificat vérifié, aucune redirection suivie, délai total de 10 secondes, et réglages de proxy de Dolibarr (`MAIN_PROXY_*`) respectés. En cas d'échec, seul le code HTTP ou le numéro d'erreur cURL est journalisé.

La méthode qui fait l'appel est isolée, pour que les tests la remplacent par des réponses enregistrées.

### 6. Texte envoyé

La rue est trouvée comme dans `ShippingLabelAddress::split()` : la première ligne qui commence par un numéro, sinon la dernière. Un rang, comme `2e étage`, ne compte pas pour un numéro. Cette règle est mise en commun, pour qu'elle reste la même partout.

Sont envoyés la rue, le code postal, la ville et les lignes qui décrivent un bâtiment, c'est-à-dire qui commencent par un mot comme bâtiment, résidence, immeuble, entrée, escalier, tour, lotissement, zone ou leurs abréviations. Le bâtiment réduit la recherche à la bonne adresse. Les autres lignes, comme `2e étage` ou `chez M. Dupont`, ne sont pas envoyées : elles n'aident pas et peuvent nommer une personne.

Avant l'envoi, les abréviations que l'API ne comprend pas sont développées : `bd`, `bld`, `bvd`, `blvd` et `boul` en boulevard, `fg` et `fbg` en faubourg, `st` en saint, `ste` en sainte. Le formulaire n'est pas modifié par ce développement.

### 7. Adresse composée

Elle est tirée de `blocAdresse`, seul champ qui garde `BIS`. On en retire le destinataire, s'il est renseigné, et la dernière ligne, remplacée par `codeCedex`, ou à défaut `codePostal`, et `commune`. Restent le bâtiment, la rue et le lieu-dit ou la boîte postale, dans l'ordre de La Poste.

Ces lignes prennent la place de la rue saisie. Une autre ligne saisie est retirée seulement si tous ses mots, sans accents et abréviations développées, figurent dans le bâtiment ou le lieu-dit renvoyé : `Bât. A` disparaît au profit de `BATIMENT A LOTISSEMENT CROIX PETIT`, alors que `Bâtiment Z` et `2e étage` restent. Ainsi, rien de ce que l'utilisateur a saisi n'est perdu. Si `blocAdresse` ne laisse aucune ligne, l'adresse saisie est gardée telle quelle.

Alternative écartée : reprendre `blocAdresse` seul, ce qui effacerait l'étage.

### 8. Texte de La Poste repris tel quel

Ses majuscules sans accents entrent donc dans la fiche, et sur les factures. C'est l'écriture voulue pour la lecture automatique des plis. Une remise en minuscules se tromperait aussi sur les accents et les noms propres. L'utilisateur voit le texte avant de l'accepter.

### 9. Une page par onglet, deux constantes

L'onglet « Étiquettes » reste `admin/setup.php`, dont l'adresse et les actions ne changent pas. L'onglet « Contrôle d'adresse » est une nouvelle page, `admin/address.php`, avec les mêmes contrôles : administrateur, module actif et jeton pour chaque action. Une fonction de `lib/shippinglabel.lib.php` décrit les onglets, affichés par `dol_get_fiche_head()` comme dans les autres modules de Dolibarr. Des onglets gérés par script dans une seule page sont écartés : ils chargeraient b-PAC pour rien et compliqueraient le retour au bon onglet.

| Constante | Rôle |
|---|---|
| `SHIPPINGLABEL_ADDRESS_CHECK` | `1` si le contrôle est activé ; absente ou `0` sinon |
| `SHIPPINGLABEL_LAPOSTE_KEY` | Clé, chiffrée par Dolibarr grâce au suffixe `_KEY` |

Une seule fonction dit si le contrôle est disponible, c'est-à-dire activé et doté d'une clé. Le hook et `ajax/verify.php` l'utilisent tous deux : une demande directe est donc refusée quand le contrôle est désactivé.

Le champ de la clé est de type mot de passe et toujours vide à l'affichage ; un lien distinct la retire. Les deux constantes ne sont pas déclarées dans le descripteur : leur absence vaut désactivation, y compris après une mise à jour sans réactivation du module.

## Risks / Trade-offs

- [ControlAdresse corrige mal les fautes de frappe, voir les essais] → Accepté par l'utilisateur. Les abréviations non comprises sont développées, et un message invite à corriger la rue ou la ville quand l'adresse est mal reconnue.
- [Bâtiment différent de celui saisi : `batiment Z` donne le bâtiment A] → La ligne saisie est conservée si elle n'est pas contenue dans celle de La Poste, et un message demande de relire l'adresse.
- [L'offre Freemium répond autrement que la clé Sandbox] → Non vérifié : l'essai final (tâche 5.3) a été fait avec la clé Sandbox. Refaire une vérification après la saisie de la clé définitive.
- [Quota gratuit épuisé : au plus 1 000 vérifications complètes par an, si chaque appel est compté] → Appels à la demande seulement, message dédié, README. Chaque clic consomme un appel, même sans suite.
- [Proposition fausse mais plausible] → Aucun remplissage automatique, l'utilisateur choisit.
- [Ligne de rue mal reconnue] → Règle partagée avec la page d'étiquette libre, où un rang comme `3e étage` n'est plus pris pour la rue ; le résultat est visible et modifiable avant l'enregistrement.
- [Sans numéro, la dernière ligne est prise pour la rue et envoyée, même si c'est `chez M. Dupont`] → Nécessaire pour les lieux-dits ; signalé dans le README.
- [Changement du formulaire dans une version future de Dolibarr] → Si le champ manque, le lien n'apparaît pas et le formulaire reste intact.
- [Un utilisateur autorisé peut épuiser le quota] → Accepté : ce sont des utilisateurs internes qui peuvent déjà modifier les fiches.

## Migration Plan

Les contextes de hooks existent déjà : aucune réactivation n'est nécessaire pour cette fonction. Elle reste absente tant qu'un administrateur ne l'a pas activée et n'a pas enregistré de clé. Pour revenir en arrière, il suffit de la désactiver.
