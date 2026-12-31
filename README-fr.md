# Étiquettes d'expédition pour Dolibarr

[English](README.md) | **Français**

Module Dolibarr édité par **Dites Telecom**. Il imprime des étiquettes d'expédition et d'adresse sur une imprimante Brother QL-700 branchée en USB au poste de l'utilisateur : depuis une expédition, un tiers, un contact, ou avec une adresse libre.

> **État : validé sur des imprimantes réelles.** Le module est testé sur un Dolibarr 24.0.4 avec une extension b-PAC simulée. Il a aussi été essayé sur un Dolibarr 24.0.0 avec b-PAC 3.4 : `DK-22205` imprimé sur une QL-720NW, `DK-11208` sur une QL-700.

## Fonctionnement

L'impression part du navigateur, pas du serveur : elle fonctionne donc même si l'imprimante n'est pas accessible depuis le serveur Dolibarr.

1. Sur une expédition validée, en cours ou clôturée, l'utilisateur clique sur « Imprimer l'étiquette ».
2. Il choisit l'étiqueteuse, le modèle et le nombre d'exemplaires dans une fenêtre, puis clique sur « Imprimer ». « Aperçu de l'étiquette » montre d'abord le résultat, sans imprimer.
3. Dolibarr fournit le nom et l'adresse du destinataire, ainsi que le numéro d'expédition. Si le tiers est un particulier et que l'expédition a un contact de livraison, seul le contact est imprimé, alors que le bordereau porte les deux noms.
4. La page les transmet à l'extension de navigateur Brother b-PAC, qui remplit un modèle d'étiquette `.lbx` et l'imprime.

### Rouleau chargé

L'étiqueteuse ne peut pas imprimer un modèle prévu pour un autre rouleau que le sien. La fenêtre lit donc son rouleau à l'ouverture et à chaque changement d'étiqueteuse, puis l'affiche.

- Les modèles prévus pour un autre rouleau sont grisés, et « Imprimer » est désactivé si le modèle choisi en fait partie.
- Sans rouleau détecté, l'impression est aussi désactivée. Allumez l'étiqueteuse ou chargez un rouleau, puis cliquez sur l'icône à côté du rouleau pour le relire. Avec une étiqueteuse réseau éteinte, la lecture prend environ 4 secondes.
- Un rouleau que le module ne connaît pas, par exemple le ruban bicolore des QL-800, ne bloque rien.

### Imprimer l'adresse d'un tiers ou d'un contact

Une icône d'imprimante précède l'adresse, sur ordinateur, à trois endroits : la fiche d'un tiers, la fiche d'un contact et chaque ligne de la liste des contacts d'un tiers (colonne « Adresse »). Elle ouvre la même fenêtre que l'expédition.

- L'étiquette porte le nom et l'adresse enregistrés sur la fiche, sans référence. Pour un contact, le nom de son tiers est imprimé au-dessus, sauf si ce tiers est de type « Particulier » : renseignez ce type sur sa fiche pour éviter un nom en double. Pour corriger l'adresse avant d'imprimer, utilisez la page ci-dessous.
- L'icône n'apparaît que si la fiche contient une rue ou une ville.
- Il faut être un utilisateur interne et pouvoir consulter la fiche : droit de lire les tiers pour un tiers, droit de lire les contacts pour un contact. Un utilisateur limité à ses propres tiers n'imprime que ceux-là. Le droit de lire les expéditions n'est pas nécessaire.

### Imprimer une adresse libre

**Outils > Imprimer des étiquettes** ouvre un formulaire, accessible à tous les utilisateurs internes. Le module n'enregistre pas l'adresse saisie et ne l'écrit dans aucun journal. En revanche, les suggestions de Dolibarr envoient le code postal ou la ville dans une URL pendant la saisie : le serveur web peut en garder la trace dans son journal d'accès.

| Particulier | Professionnel |
|---|---|
| Titre de civilité, prénom, nom | Raison sociale |
| Appartement, étage | Destinataire ou service |
| Bâtiment, résidence | Bâtiment, résidence |
| Numéro et voie | Numéro et voie |
| Lieu-dit, boîte postale | Lieu-dit, boîte postale |
| Code postal, ville | Code postal, ville |
| Pays | Pays |

- **Champs obligatoires :** le nom ou la raison sociale, la voie (ou le lieu-dit ou la boîte postale), la ville, et le code postal en France et outre-mer.
- **Département ou État :** demandé seulement pour les pays dont l'adresse le comporte, comme les États-Unis ou l'Italie.
- **Partir d'un tiers :** le choix d'un tiers, puis d'un de ses contacts, remplit le formulaire. Tout reste modifiable et la fiche n'est pas changée. Un nouveau choix remplace toute la saisie. Seuls les tiers et les contacts que l'utilisateur peut consulter sont proposés.
- **Lignes de l'adresse reprise :** la première ligne commençant par un numéro devient la voie, sauf « 2e étage » et les autres rangs ; sans chiffre, c'est la dernière. Contrôlez la répartition avant d'imprimer.
- **Longueur :** un avertissement signale les lignes de plus de 38 caractères, sans empêcher l'impression.

### Vérifier une adresse avec La Poste

Dans les formulaires de création et de modification d'un tiers ou d'un contact, le lien « Vérifier l'adresse » se trouve sous le champ Adresse. Il apparaît si le pays choisi est la France et si un administrateur a [activé le contrôle d'adresse](#contrôle-dadresse).

1. L'utilisateur clique sur le lien. Dolibarr affiche les adresses proches connues de La Poste, avec leur bâtiment ou leur résidence s'il est connu.
2. Il choisit une adresse, qui remplit l'adresse, le code postal et la ville, en majuscules et sans accents comme l'écrit La Poste.
3. Il relit l'adresse, puis enregistre la fiche comme d'habitude. Avant cela, rien n'est enregistré.

- **Lignes conservées :** l'étage et les autres lignes que La Poste ne connaît pas restent en place. « Bât. A » est remplacé si La Poste écrit le même bâtiment plus complètement. Un bâtiment différent est conservé : retirez celui qui est faux.
- **Nom :** il n'est jamais modifié.
- **CEDEX :** le code et le libellé CEDEX remplacent le code postal et la ville.
- **Choix :** la première adresse proposée n'est pas toujours la bonne, contrôlez surtout le numéro. La Poste corrige mal les fautes dans le nom de la rue ou de la ville.
- **Outre-mer et étranger :** la vérification n'est pas proposée.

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

Déposez le ZIP de la nouvelle version au même endroit, puis désactivez et réactivez le module. Les réglages et les modèles déposés ou modifiés sont conservés. Sans cette réactivation, l'icône des adresses et l'entrée du menu Outils n'apparaissent pas après le passage à la version 1.1.

Pour savoir si une nouvelle version existe, cliquez sur l'icône « Vérifier les mises à jour des modules externes » dans la liste des modules. Dolibarr ne le fait pas de lui-même, et ne contrôle que les modules actifs. Son serveur lit alors le numéro de la dernière version sur GitHub, qui voit son adresse IP ; aucune autre donnée n'est transmise. Sans accès à Internet, Dolibarr peut répondre qu'aucune mise à jour n'a été trouvée.

Les versions 1.1.0 et antérieures ne signalent pas les mises à jour : installez une première fois la nouvelle version à la main.

### Accès aux modèles

b-PAC télécharge les modèles à une adresse comme `…/custom/shippinglabel/public/template.php/1/DK-22205.lbx`, sans connexion à Dolibarr. Toute personne qui connaît ou devine cette adresse peut donc lire un modèle, même inactif. Les modèles livrés ne contiennent aucune donnée de client. Dans les vôtres, ne laissez ni vraie adresse ni information confidentielle, y compris dans les textes d'exemple. Apache accepte cette forme d'adresse par défaut. Avec nginx, le bloc PHP doit gérer `PATH_INFO`, avec `fastcgi_split_path_info`.

Pour le vérifier, lancez cette commande depuis un poste d'impression, avec l'adresse de votre Dolibarr. Elle doit afficher `200` :

```shell
curl.exe -s -o NUL -w "%{http_code}" https://dolibarr.example.com/custom/shippinglabel/public/template.php/1/DK-22205.lbx
```

Un essai dans le navigateur ne suffit pas : il peut répondre lui-même à une authentification SSO, même en navigation privée, alors que b-PAC ne le peut pas.

**Avec une authentification SSO devant Dolibarr**, sur le serveur web ou sur un proxy, excluez-en le chemin `/custom/shippinglabel/public/template.php` et tout ce qui le suit. b-PAC télécharge les modèles lui-même, sans passer par le navigateur : il n'a ni sa session ni son authentification. Avec Apache et un SSO Kerberos ou OpenID Connect, ajoutez ce bloc après celui qui active le SSO :

```apache
<Location "/custom/shippinglabel/public/template.php">
    AuthType None
    Require all granted
</Location>
```

Adaptez le chemin si Dolibarr est dans un sous-dossier. N'excluez rien d'autre : le reste du module doit garder le SSO. Pour limiter l'accès à vos postes, remplacez `Require all granted` par `Require ip` suivi de leurs adresses.

## Préparer un poste d'impression

1. Branchez la QL-700, installez son pilote, et vérifiez qu'elle apparaît dans les imprimantes de Windows. Si le voyant « Editor Lite » est allumé, éteignez-le en maintenant son bouton appuyé.
2. Installez le composant client b-PAC **32 bits**, même sur un Windows 64 bits.
3. Installez l'extension Brother b-PAC dans le navigateur, puis rechargez Dolibarr.
4. Un administrateur peut ouvrir le panneau du module sur ce poste et cliquer sur « Vérifier sans imprimer ». Chaque étape doit être cochée. Le modèle contrôlé est celui que la fenêtre d'impression proposerait, et son rouleau doit être dans l'étiqueteuse.

Donnez le même nom Windows à l'étiqueteuse sur tous les postes : elle sera ainsi présélectionnée partout.

## Panneau d'administration

Le panneau a deux onglets : « Étiquettes » et « Contrôle d'adresse ».

### Étiquettes

| Réglage | Effet |
|---|---|
| Étiqueteuse par défaut | Nom Windows de l'étiqueteuse présélectionnée. Les étiqueteuses détectées sont proposées ; un autre nom peut être saisi. |
| État | Un modèle actif est proposé au moment d'imprimer. |
| Défaut | Modèle présélectionné. Le choisir l'active. |
| Choisir le modèle selon le rouleau chargé | Désactivé au départ. Le modèle présélectionné devient celui du rouleau que contient l'étiqueteuse choisie, et non plus le modèle « Défaut ». Chaque rouleau reçoit son modèle par défaut. Si un seul modèle actif convient, il est pris automatiquement ; si plusieurs conviennent sans défaut choisi, l'utilisateur choisit. |
| Déposer un modèle (.lbx) | Ajoute un modèle, ou remplace celui du même nom après confirmation. |
| Nombre d'exemplaires (1 à 10) | Nombre d'étiquettes proposé à chaque impression, modifiable au moment d'imprimer. L'impression de test n'en sort qu'une. |
| Coupe automatique | Coupe le rouleau après chaque étiquette. |

L'icône « Aperçu » affiche l'étiquette sans l'imprimer. L'icône « Test » **imprime** une étiquette avec une adresse d'exemple. La colonne « Fichier » permet de télécharger un modèle, de supprimer un modèle déposé ou de rétablir un modèle livré.

La détection, l'aperçu, le test et la vérification demandent b-PAC sur le poste. Les réglages s'enregistrent sans lui.

### Contrôle d'adresse

| Réglage | Effet |
|---|---|
| Activer le contrôle d'adresse | Désactivé au départ. Affiche « Vérifier l'adresse » dans les formulaires des tiers et des contacts, si une clé est enregistrée. Le désactiver conserve la clé. |
| Clé de l'API La Poste | Clé qui identifie votre société auprès de La Poste. Dolibarr la chiffre dans sa base, et le panneau ne l'affiche plus ensuite. |

Pour obtenir une clé, créez un Compte Pro La Poste, puis souscrivez à une offre de [ControlAdresse](https://developer.laposte.fr/catalog-apis/controladresse@latest). Fin 2026, l'offre « Freemium » est gratuite jusqu'à 2 000 appels par an. Une vérification en utilise un pour la recherche et un pour l'adresse choisie : comptez environ 1 000 vérifications par an.

Le serveur Dolibarr appelle lui-même `https://api.laposte.fr` : autorisez cette sortie dans son pare-feu. Le proxy réglé dans Dolibarr est utilisé.

**Données transmises :** la rue, le bâtiment, le code postal et la ville, à chaque clic. Le nom de la fiche n'est jamais envoyé, ni les autres lignes, comme « chez M. Dupont ». Si aucune ligne ne commence par un numéro, la dernière est prise pour la rue et envoyée. L'adresse d'un particulier reste une donnée personnelle : mentionnez cet envoi à La Poste dans votre registre des traitements. Le module n'écrit ni l'adresse ni la clé dans les journaux.

## Modèles d'étiquette

| Modèle livré | Étiquette | État initial |
|---|---|---|
| `DK-22205` | Rouleau continu de 62 mm, étiquette de 100 × 62 mm en paysage | Actif, par défaut |
| `DK-11208` | Étiquettes prédécoupées de 38 × 90 mm | Inactif |

**Modifier un modèle livré :** téléchargez-le depuis le panneau, modifiez-le dans P-touch Editor, enregistrez-le au format `.lbx` sous le même nom, puis redéposez-le et confirmez le remplacement. « Rétablir le modèle d'origine » annule vos modifications. Un modèle livré que vous avez modifié garde son format et ses réglages lors d'une mise à jour du module : rétablissez l'original pour obtenir le nouveau, par exemple `DK-22205`, passé de 62 × 29 mm à 100 × 62 mm, ou `DK-11208`, qui ne coupe plus en deux une ligne d'adresse trop longue. De même, un modèle livré que vous avez modifié garde l'adresse en Arial, alors que les originaux l'impriment désormais en Verdana.

**Créer un modèle :** le plus simple est de partir d'une copie de `DK-22205`, dont le champ `destinataire` est déjà réglé, et de l'enregistrer sous un autre nom. Sinon :

1. Dans P-touch Editor, choisissez l'étiqueteuse et le rouleau.
2. Ajoutez deux objets texte. Dans leurs propriétés, nommez-les exactement `destinataire` et `reference`.
3. Dans les propriétés de texte de `destinataire`, choisissez « Taille de cadre fixe » et la réduction automatique du texte, puis agrandissez le cadre pour sept lignes, sur toute la largeur de l'étiquette. Avec « Taille libre », les lignes longues sont coupées à l'impression, sans message. Choisissez la police Verdana, en 12 points au plus : La Poste la cite parmi les polices reconnues, de 9 à 12 points, et Windows la fournit. Une police absente du poste d'impression est remplacée par Arial, sans message.
4. Enregistrez au format `.lbx`. Le nom du fichier, de 50 caractères au plus et sans accent, devient celui du modèle.
5. Déposez le fichier dans le panneau, contrôlez l'aperçu, puis activez le modèle.
6. Imprimez une adresse de sept lignes, dont une de 38 caractères, et vérifiez qu'elle est entière : l'adresse d'exemple de l'aperçu est trop courte pour le montrer.

## Écriture de l'adresse

L'adresse est imprimée selon les [règles de La Poste](https://aide.laposte.fr/kb/guide/fr/comment-saisir-correctement-une-destination-CqmMXgvqbs). Les fiches de Dolibarr ne sont pas modifiées.

| Élément | France et outre-mer | Autres pays |
|---|---|---|
| Noms (société, contact, service) | Inchangés | Inchangés |
| Adresse | Majuscules, sans accents ni ponctuation | Inchangée |
| Ville | Majuscules, sans accents ni ponctuation | Majuscules |
| Pays, s'il diffère de celui de votre société | Majuscules | Majuscules |

Chaque signe de ponctuation devient une espace, apostrophes et tirets compris, comme le demande le [guide du courrier de La Poste](https://www.laposte.fr/entreprise-collectivites/sites/default/files/tools-services/Guide_Courrier_2025_0.pdf) : `59650 Villeneuve-d'Ascq` devient `59650 VILLENEUVE D ASCQ`. La Poste admet 6 lignes en France, 7 à l'étranger, et 38 caractères par ligne : au-delà, l'adresse est imprimée en entier. Seule la page « Imprimer des étiquettes » avertit d'une ligne trop longue.

## Messages d'erreur

`%s` est remplacé par un nom ou une valeur.

Sur le poste d'impression :

| Message | Que faire |
|---|---|
| L'extension Brother b-PAC n'est pas détectée. Installez-la dans ce navigateur, puis rechargez la page. | Installez l'extension b-PAC et rechargez. |
| L'extension ne peut pas joindre b-PAC. Fermez complètement le navigateur, rouvrez-le et recommencez. Si l'erreur persiste, installez le composant client b-PAC 32 bits sur ce poste. | b-PAC est absent ou s'arrête au démarrage. Dans Edge, `edge://restart` ferme tout et rouvre les onglets ; fermer la fenêtre ne suffit pas toujours. |
| b-PAC n'a pas répondu dans les 15 secondes. Vérifiez l'étiqueteuse avant de recommencer. | Regardez si l'étiquette est sortie avant de recommencer. |
| L'étiqueteuse « %s » n'est pas installée sur ce poste. Choisissez-en une autre. | Choisissez une étiqueteuse installée. |
| L'étiqueteuse « %s » est hors ligne. Vérifiez son alimentation et son câble. | Vérifiez l'alimentation et le câble. |
| b-PAC ne peut pas ouvrir le modèle « %s ». Vérifiez que ce poste accède à Dolibarr. | Vérifiez l'adresse du modèle et son exclusion d'un éventuel SSO, voir « Accès aux modèles ». |
| L'étiqueteuse ne reconnaît pas le rouleau du modèle « %s » (%s). Choisissez un autre modèle. | Choisissez un modèle prévu pour cette étiqueteuse. |
| Le modèle « %s » n'a pas de champ « %s ». Prévenez votre administrateur. | Corrigez le modèle dans P-touch Editor. |
| Le modèle « %s » n'accepte pas le texte du champ « %s ». Prévenez votre administrateur. | L'objet nommé doit être un texte. |
| L'étiqueteuse a refusé l'impression. Vérifiez le rouleau et le capot, puis recommencez. | Vérifiez le rouleau et le capot. |
| L'aperçu du modèle « %s » a échoué. | Contrôlez le modèle dans P-touch Editor. |
| Aucun rouleau détecté dans « %s ». Vérifiez qu'elle est allumée, qu'elle contient un rouleau et que le capot est fermé, puis relisez le rouleau. | Corrigez, puis cliquez sur l'icône à côté du rouleau. |
| Le modèle « %s » demande le rouleau %s, mais l'étiqueteuse contient le rouleau %s. Choisissez un autre modèle ou changez le rouleau. | Choisissez un modèle non grisé, une autre étiqueteuse, ou changez le rouleau puis relisez-le. |
| Aucun modèle actif n'est prévu pour le rouleau %s. Changez le rouleau ou prévenez votre administrateur. | Changez le rouleau, ou activez un modèle prévu pour lui. |
| Une erreur inattendue est survenue. Rechargez la page et recommencez. | Rechargez la page. |
| Dolibarr n'a pas renvoyé l'adresse. Rechargez la page et recommencez. | Rechargez la page ; la session a pu expirer. |
| Aucune étiqueteuse Brother compatible n'est installée sur ce poste. | Installez le pilote de l'étiqueteuse. |
| L'étiqueteuse attendue, « %s », n'est pas installée sur ce poste. Choisissez-en une. | Choisissez-en une dans la liste. |
| La ligne « %s » dépasse les 38 caractères admis par La Poste. | Abrégez la ligne si possible ; l'impression reste permise. |
| Dolibarr n'a pas renvoyé les données de cette fiche. Recommencez ou saisissez l'adresse. | Choisissez de nouveau le tiers ; la session a pu expirer. |

Dans Dolibarr :

| Message | Que faire |
|---|---|
| Vous n'avez pas accès à cette expédition. | Demandez le droit de lire les expéditions. |
| Vous n'avez pas accès à cette fiche. | Demandez le droit de lire ce tiers ou ses contacts. |
| Vous n'avez pas le droit de vérifier une adresse, ou le contrôle d'adresse est désactivé. | Demandez le droit de créer ou de modifier les tiers ou les contacts. Si vous l'avez, le contrôle d'adresse a été désactivé : rechargez la page. |
| Remplissez l'adresse, et le code postal ou la ville, avant de vérifier. | La recherche a besoin d'une rue ou d'un lieu-dit, et d'un code postal ou d'une ville. |
| La Poste refuse la clé du contrôle d'adresse. Prévenez votre administrateur. | Enregistrez une clé valable dans l'onglet « Contrôle d'adresse » du panneau. |
| La Poste refuse la demande : le nombre d'appels autorisés est dépassé, ou la clé ne donne pas accès à ControlAdresse. Prévenez votre administrateur. | Consultez votre consommation et votre offre sur developer.laposte.fr. |
| Le service d'adresses de La Poste est indisponible. Réessayez plus tard, ou enregistrez la fiche sans vérifier. | Si l'erreur persiste, vérifiez que le serveur accède à `https://api.laposte.fr`. Les journaux de Dolibarr donnent le code de l'erreur. |
| Cette proposition n'est plus valable. Relancez la vérification. | La Poste ne garde ses propositions qu'un temps limité. |
| La clé ne doit contenir ni espace, ni accent, et 255 caractères au plus. | Copiez de nouveau la clé depuis developer.laposte.fr, sans texte autour. |
| L'adresse de cette fiche n'a ni rue ni ville. Complétez-la avant d'imprimer. | Complétez l'adresse du tiers ou du contact. |
| Complétez le champ « %s ». | Remplissez le champ cité de l'adresse libre. |
| La demande n'est pas valide. Rechargez la page et recommencez. | Rechargez la page. |
| L'étiquette ne peut être imprimée que pour une expédition validée, en cours ou clôturée. Rechargez la page. | Validez l'expédition. |
| Ce modèle d'étiquette n'est plus actif. Rechargez la page pour en choisir un autre. | Rechargez la page. |
| L'adresse de livraison n'a ni rue ni ville. Complétez-la avant d'imprimer. | Corrigez le contact de livraison ou le tiers. |
| Le module nécessite les extensions PHP zip et dom. | Installez-les sur le serveur. |
| L'enregistrement a échoué. Consultez les journaux de Dolibarr. | Lisez les journaux de Dolibarr. |
| Indiquez le nom de l'étiqueteuse. | Saisissez un nom. |
| Le nombre d'exemplaires doit être compris entre 1 et 10. | Corrigez la valeur. |
| Aucun fichier reçu, ou fichier trop volumineux pour le serveur. | Choisissez un fichier, ou augmentez la limite d'envoi de PHP. |
| L'antivirus de Dolibarr a refusé ce fichier, ou n'a pas pu l'analyser. Consultez les journaux de Dolibarr. | Vérifiez le fichier, puis la configuration de l'antivirus dans les réglages de sécurité de Dolibarr. |
| Le modèle est trop volumineux (%s Mo au maximum). | Allégez les images du modèle. |
| Ce fichier n'est pas un modèle P-touch (.lbx) lisible. | Enregistrez-le au format `.lbx` dans P-touch Editor. |
| Le champ « %s » manque dans le modèle. | Nommez l'objet texte dans P-touch Editor. |
| Le nom du fichier dépasse %s caractères, sans compter l'extension. | Renommez le fichier. |
| Le nom du fichier ne peut contenir que des lettres sans accent, des chiffres, des espaces, des points, des tirets et des soulignés. | Renommez le fichier. |
| Le modèle %s existe déjà. Confirmez son remplacement. | Confirmez, ou renommez le fichier. |
| Ce modèle n'existe pas. | Rechargez la page. |
| Ce modèle est celui par défaut. Choisissez-en d'abord un autre par défaut. | Changez d'abord le modèle par défaut. |
| Ce modèle est celui par défaut du rouleau %s. Choisissez-en d'abord un autre pour ce rouleau. | Changez d'abord le modèle par défaut de ce rouleau. |
| Un des modèles choisis n'est plus actif ou n'est pas prévu pour ce rouleau. Rechargez la page et recommencez. | Rechargez la page. |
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

Le premier démarrage prend une à deux minutes. Les tests PHP activent et désactivent le module : ne les lancez pas pendant un essai à la main. La variable `DOLIBARR_VERSION` choisit une autre version de Dolibarr, si son image contient PHP 8.3 ou supérieur. `python dev/build_templates.py` régénère les deux modèles livrés.

Le README existe en anglais (`README.md`) et en français (`README-fr.md`), que Dolibarr affiche à ses utilisateurs francophones. Modifiez les deux ensemble : un test vérifie que chacun explique tous les messages d'erreur dans sa langue.

### Publier une version

Seul le workflow GitHub « Release » modifie la version du module : ne la changez pas à la main.

1. Sur GitHub, ouvrez **Actions > Release > Run workflow**.
2. Gardez la branche `main` et saisissez la version, au format `X.Y.Z` de [SemVer](https://semver.org/lang/fr/), par exemple `1.2.0`. Elle doit être supérieure à la précédente. Les préversions comme `1.2.0-rc.1` ne sont pas acceptées, car Dolibarr refuse leur ZIP.

| Étape | En cas d'échec |
|---|---|
| Check the version | Rien n'est publié. Corrigez la version ou la branche, puis relancez le workflow. |
| Run the tests | Rien n'est publié. Corrigez `main`, puis relancez le workflow. |
| Build the ZIP and push the tag | Rien n'est publié. Si `main` a changé entre-temps, relancez le workflow. |
| Publish the release | Le tag est déjà publié. Ouvrez l'exécution et cliquez sur **Re-run failed jobs**, sans relancer tout le workflow. |

Une version publiée ne se modifie pas : pour corriger une erreur, publiez une version supérieure.

Pour essayer la fabrication du ZIP sans rien publier, lancez `node dev/release.js build 1.2.0 dist` dans une copie du dépôt : la commande y crée un commit et un tag.

## Audit de sécurité

Dans Claude Code, le skill `dolibarr-security-audit` vérifie que le module respecte les règles de sécurité de Dolibarr et de PHP :

```text
/dolibarr-security-audit
/dolibarr-security-audit ajax/label.php
```

La première commande audite tout le module, la seconde un fichier ou un dossier. L'audit lit le code sans rien modifier ni lancer : il ne demande ni Docker ni Dolibarr. Le rapport s'affiche dans la conversation.

Il ne remplace pas un test d'intrusion. Les constats « à confirmer » et la configuration du serveur se vérifient à la main. Les risques que vous acceptez se notent dans [risques-acceptes.md](.claude/skills/dolibarr-security-audit/references/risques-acceptes.md).

## Spécifications

Le projet utilise [OpenSpec](https://github.com/Fission-AI/OpenSpec) :

```shell
openspec list --specs
openspec show label-printing --type spec
openspec validate --specs --strict
```

## Licence

Copyright 2026 Dites Telecom.

Distribué sous [licence Apache 2.0](LICENSE). Brother, b-PAC et P-touch sont des marques de Brother Industries, Ltd. Ce projet n'est pas affilié à Brother.
