# Étiquettes d'expédition pour Dolibarr

Module Dolibarr édité par **Dites Telecom**. Il imprime une étiquette d'expédition sur une imprimante Brother QL-700 branchée en USB au poste de l'utilisateur, depuis la fiche expédition.

> **État : en cours de validation.** Le module est développé et testé sur un Dolibarr 24.0.3 avec une extension b-PAC simulée. Une première étiquette a été imprimée avec succès sur une QL-700 réelle. D'autres essais restent à faire, voir les [tâches](openspec/changes/add-shipping-label-printing/tasks.md).

## Fonctionnement

L'impression part du navigateur, pas du serveur : elle fonctionne donc même si l'imprimante n'est pas accessible depuis le serveur Dolibarr.

1. Sur une expédition validée, en cours ou clôturée, l'utilisateur clique sur « Imprimer l'étiquette ».
2. Il choisit l'étiqueteuse et le modèle dans une fenêtre, puis clique sur « Imprimer ».
3. Dolibarr fournit le nom et l'adresse du destinataire, ainsi que le numéro d'expédition.
4. La page les transmet à l'extension de navigateur Brother b-PAC, qui remplit un modèle d'étiquette `.lbx` et l'imprime.

## Prérequis

| Où | Quoi |
|---|---|
| Serveur | Dolibarr 24.0 ou supérieur, en HTTPS, avec PHP 8.1 ou supérieur et ses extensions `zip` et `dom` |
| Poste d'impression | Windows, pilote de la QL-700, [composant client b-PAC 32 bits](https://support.brother.com/g/s/es/dev/en/bpac/download/index.html) |
| Navigateur | Extension Brother b-PAC (Edge, Chrome ou Firefox) |

## Installation

1. Téléchargez `module_shippinglabel-X.Y.Z.zip` depuis la [dernière release](https://github.com/Dites-Telecom/dolibarr-shipping-label/releases/latest). Ne le renommez pas : Dolibarr contrôle son nom.
2. Dans Dolibarr, ouvrez **Configuration > Modules/Applications**, puis l'onglet « Déployer/Installer un module externe », et déposez-y le ZIP.
3. Dans la liste des modules, cherchez « Étiquettes d'expédition » et activez le module. Il active aussi le module Expéditions si besoin.
4. Cliquez sur l'icône de réglage du module pour ouvrir son panneau d'administration.

Si l'onglet indique que l'installation est impossible, il en donne la raison : dossier `htdocs/custom` non accessible en écriture, ou fichier `installmodules.lock` présent dans le répertoire de documents de Dolibarr. Vous pouvez aussi décompresser le ZIP dans `htdocs/custom` sur le serveur. Le fichier `htdocs/custom/shippinglabel/core/modules/modShippingLabel.class.php` doit alors exister.

### Mise à jour

Déposez le ZIP de la nouvelle version au même endroit, puis désactivez et réactivez le module. Les réglages et les modèles déposés ou modifiés sont conservés.

Pour savoir si une nouvelle version existe, cliquez sur l'icône « Vérifier les mises à jour des modules externes » dans la liste des modules. Dolibarr ne le fait pas de lui-même, et ne contrôle que les modules actifs. Son serveur lit alors le numéro de la dernière version sur GitHub, qui voit son adresse IP ; aucune autre donnée n'est transmise. Sans accès à Internet, Dolibarr peut répondre qu'aucune mise à jour n'a été trouvée.

La version 1.0.1 et les précédentes ne signalent pas les mises à jour : installez une première fois la nouvelle version à la main.

### Accès aux modèles

b-PAC télécharge les modèles à une adresse comme `…/custom/shippinglabel/public/template.php/1/DK-22205.lbx`, sans connexion à Dolibarr. Ces fichiers ne contiennent aucune donnée de client. Apache accepte cette forme d'adresse par défaut. Avec nginx, le bloc PHP doit gérer `PATH_INFO`, avec `fastcgi_split_path_info`. Pour le vérifier, ouvrez cette adresse dans un navigateur : le fichier doit se télécharger.

## Préparer un poste d'impression

1. Branchez la QL-700, installez son pilote, et vérifiez qu'elle apparaît dans les imprimantes de Windows. Si le voyant « Editor Lite » est allumé, éteignez-le en maintenant son bouton appuyé.
2. Installez le composant client b-PAC **32 bits**, même sur un Windows 64 bits.
3. Installez l'extension Brother b-PAC dans le navigateur, puis rechargez Dolibarr.
4. Un administrateur peut ouvrir le panneau du module sur ce poste et cliquer sur « Vérifier sans imprimer ». Chaque étape doit être cochée.

Donnez le même nom Windows à l'étiqueteuse sur tous les postes : elle sera ainsi présélectionnée partout.

## Panneau d'administration

| Réglage | Effet |
|---|---|
| Étiqueteuse par défaut | Nom Windows de l'étiqueteuse présélectionnée. Les étiqueteuses détectées sont proposées ; un autre nom peut être saisi. |
| État | Un modèle actif est proposé dans la fenêtre d'impression. |
| Défaut | Modèle présélectionné. Le choisir l'active. |
| Déposer un modèle (.lbx) | Ajoute un modèle, ou remplace celui du même nom après confirmation. |
| Nombre d'exemplaires (1 à 10) | Nombre d'étiquettes par impression. L'impression de test n'en sort qu'une. |
| Coupe automatique | Coupe le rouleau après chaque étiquette. |

L'icône « Aperçu » affiche l'étiquette sans l'imprimer. L'icône « Test » **imprime** une étiquette avec une adresse d'exemple. La colonne « Fichier » permet de télécharger un modèle, de supprimer un modèle déposé ou de rétablir un modèle livré.

La détection, l'aperçu, le test et la vérification demandent b-PAC sur le poste. Les réglages s'enregistrent sans lui.

## Modèles d'étiquette

| Modèle livré | Étiquette | État initial |
|---|---|---|
| `DK-22205` | Rouleau continu de 62 mm, étiquette de 100 × 62 mm en paysage | Actif, par défaut |
| `DK-11208` | Étiquettes prédécoupées de 38 × 90 mm | Inactif |

**Modifier un modèle livré :** téléchargez-le depuis le panneau, modifiez-le dans P-touch Editor, enregistrez-le au format `.lbx` sous le même nom, puis redéposez-le et confirmez le remplacement. « Rétablir le modèle d'origine » annule vos modifications. Un modèle livré que vous avez modifié garde son format lors d'une mise à jour du module : rétablissez l'original pour obtenir le nouveau, par exemple `DK-22205` passé de 62 × 29 mm à 100 × 62 mm.

**Créer un modèle :**

1. Dans P-touch Editor, choisissez l'étiqueteuse et le rouleau.
2. Ajoutez deux objets texte. Dans leurs propriétés, nommez-les exactement `destinataire` et `reference`.
3. Donnez à `destinataire` un cadre assez grand pour sept lignes, avec réduction automatique du texte.
4. Enregistrez au format `.lbx`. Le nom du fichier, de 50 caractères au plus et sans accent, devient celui du modèle.
5. Déposez le fichier dans le panneau, contrôlez l'aperçu, puis activez le modèle.

## Écriture de l'adresse

L'adresse est imprimée selon les [règles de La Poste](https://aide.laposte.fr/kb/guide/fr/comment-saisir-correctement-une-destination-CqmMXgvqbs). Les fiches de Dolibarr ne sont pas modifiées.

| Élément | France et outre-mer | Autres pays |
|---|---|---|
| Société et contact | Inchangés | Inchangés |
| Adresse | Majuscules, sans accents ni ponctuation | Inchangée |
| Ville | Majuscules, sans accents ni ponctuation | Majuscules |
| Pays, s'il diffère de celui de votre société | Majuscules | Majuscules |

Les apostrophes, les tirets, les barres obliques et le signe « & » sont conservés. La Poste admet 6 lignes en France, 7 à l'étranger, et 38 caractères par ligne : au-delà, l'adresse est imprimée en entier, sans avertissement.

## Messages d'erreur

`%s` est remplacé par un nom ou une valeur.

Sur le poste d'impression :

| Message | Que faire |
|---|---|
| L'extension Brother b-PAC n'est pas détectée. Installez-la dans ce navigateur, puis rechargez la page. | Installez l'extension b-PAC et rechargez. |
| L'extension ne peut pas joindre b-PAC. Installez le composant client b-PAC 32 bits sur ce poste. | Installez le composant client 32 bits. |
| b-PAC n'a pas répondu dans les 15 secondes. Vérifiez l'étiqueteuse avant de recommencer. | Regardez si l'étiquette est sortie avant de recommencer. |
| L'étiqueteuse « %s » n'est pas installée sur ce poste. Choisissez-en une autre. | Choisissez une étiqueteuse installée. |
| L'étiqueteuse « %s » est hors ligne. Vérifiez son alimentation et son câble. | Vérifiez l'alimentation et le câble. |
| b-PAC ne peut pas ouvrir le modèle « %s ». Vérifiez que ce poste accède à Dolibarr. | Vérifiez l'adresse du modèle, voir « Installation ». |
| L'étiqueteuse ne reconnaît pas le rouleau du modèle « %s » (%s). Choisissez un autre modèle. | Choisissez un modèle prévu pour cette étiqueteuse. |
| Le modèle « %s » n'a pas de champ « %s ». Prévenez votre administrateur. | Corrigez le modèle dans P-touch Editor. |
| Le modèle « %s » n'accepte pas le texte du champ « %s ». Prévenez votre administrateur. | L'objet nommé doit être un texte. |
| L'étiqueteuse a refusé l'impression. Vérifiez le rouleau et le capot, puis recommencez. | Vérifiez le rouleau et le capot. |
| L'aperçu du modèle « %s » a échoué. | Contrôlez le modèle dans P-touch Editor. |
| Une erreur inattendue est survenue. Rechargez la page et recommencez. | Rechargez la page. |
| Dolibarr n'a pas renvoyé l'adresse. Rechargez la page et recommencez. | Rechargez la page ; la session a pu expirer. |
| Aucune étiqueteuse Brother compatible n'est installée sur ce poste. | Installez le pilote de l'étiqueteuse. |
| L'étiqueteuse attendue, « %s », n'est pas installée sur ce poste. Choisissez-en une. | Choisissez-en une dans la liste. |

Dans Dolibarr :

| Message | Que faire |
|---|---|
| Vous n'avez pas accès à cette expédition. | Demandez le droit de lire les expéditions. |
| L'étiquette ne peut être imprimée que pour une expédition validée, en cours ou clôturée. Rechargez la page. | Validez l'expédition. |
| Ce modèle d'étiquette n'est plus actif. Rechargez la page pour en choisir un autre. | Rechargez la page. |
| L'adresse de livraison n'a ni rue ni ville. Complétez-la avant d'imprimer. | Corrigez le contact de livraison ou le tiers. |
| Le module nécessite les extensions PHP zip et dom. | Installez-les sur le serveur. |
| L'enregistrement a échoué. Consultez les journaux de Dolibarr. | Lisez les journaux de Dolibarr. |
| Indiquez le nom de l'étiqueteuse. | Saisissez un nom. |
| Le nombre d'exemplaires doit être compris entre 1 et 10. | Corrigez la valeur. |
| Aucun fichier reçu, ou fichier trop volumineux pour le serveur. | Choisissez un fichier, ou augmentez la limite d'envoi de PHP. |
| Le modèle est trop volumineux (%s Mo au maximum). | Allégez les images du modèle. |
| Ce fichier n'est pas un modèle P-touch (.lbx) lisible. | Enregistrez-le au format `.lbx` dans P-touch Editor. |
| Le champ « %s » manque dans le modèle. | Nommez l'objet texte dans P-touch Editor. |
| Le nom du fichier dépasse %s caractères, sans compter l'extension. | Renommez le fichier. |
| Le nom du fichier ne peut contenir que des lettres sans accent, des chiffres, des espaces, des points, des tirets et des soulignés. | Renommez le fichier. |
| Le modèle %s existe déjà. Confirmez son remplacement. | Confirmez, ou renommez le fichier. |
| Ce modèle n'existe pas. | Rechargez la page. |
| Ce modèle est celui par défaut. Choisissez-en d'abord un autre par défaut. | Changez d'abord le modèle par défaut. |
| Un modèle livré avec le module ne peut pas être supprimé. | Désactivez-le. |
| Ce modèle est déjà dans sa version d'origine. | Rien à faire. |

## Développement

Il faut Docker et Node.js 24. Lancez ces commandes depuis Git Bash ou un terminal Linux. Le Dolibarr de test n'est accessible que depuis ce poste, et ses données disparaissent à l'arrêt.

```shell
docker run --rm -v "/$PWD:/app" composer:2 install --ignore-platform-reqs
docker compose -f dev/docker-compose.yml up -d
sh dev/phpunit.sh
node --test test/js/*.test.js
docker compose -f dev/docker-compose.yml down
```

Le premier démarrage prend une à deux minutes. Les tests PHP activent et désactivent le module : ne les lancez pas pendant un essai à la main. `python dev/build_templates.py` régénère les deux modèles livrés.

### Publier une version

Seul le workflow GitHub « Release » modifie la version du module : ne la changez pas à la main.

1. Sur GitHub, ouvrez **Actions > Release > Run workflow**.
2. Gardez la branche `main` et saisissez la version, au format `X.Y.Z` de [SemVer](https://semver.org/lang/fr/), par exemple `1.1.0`. Elle doit être supérieure à la précédente. Les préversions comme `1.1.0-rc.1` ne sont pas acceptées, car Dolibarr refuse leur ZIP.

| Étape | En cas d'échec |
|---|---|
| Check the version | Rien n'est publié. Corrigez la version ou la branche, puis relancez le workflow. |
| Run the tests | Rien n'est publié. Corrigez `main`, puis relancez le workflow. |
| Build the ZIP and push the tag | Rien n'est publié. Si `main` a changé entre-temps, relancez le workflow. |
| Publish the release | Le tag est déjà publié. Ouvrez l'exécution et cliquez sur **Re-run failed jobs**, sans relancer tout le workflow. |

Une version publiée ne se modifie pas : pour corriger une erreur, publiez une version supérieure.

Pour essayer la fabrication du ZIP sans rien publier, lancez `node dev/release.js build 1.1.0 dist` dans une copie du dépôt : la commande y crée un commit et un tag.

## Spécifications

Le projet utilise [OpenSpec](https://github.com/Fission-AI/OpenSpec) :

```shell
openspec show add-shipping-label-printing
openspec validate add-shipping-label-printing --strict
```

## Licence

Copyright 2026 Dites Telecom.

Distribué sous [licence Apache 2.0](LICENSE). Brother, b-PAC et P-touch sont des marques de Brother Industries, Ltd. Ce projet n'est pas affilié à Brother.
