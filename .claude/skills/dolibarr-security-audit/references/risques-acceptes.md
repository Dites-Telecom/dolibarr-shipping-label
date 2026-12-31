# Risques acceptés

Décisions du mainteneur. **Seul le mainteneur accepte un risque** : l'audit peut proposer une entrée, jamais l'ajouter ni la modifier.

Une entrée ne vaut que si le code correspond toujours à sa description. Sinon, le point redevient un constat.

## Modèle d'entrée

```markdown
### Titre du risque

- **Code concerné :** fichier et fonction
- **Risque :** qui peut faire quoi
- **Raison de l'accepter :**
- **Décidé par, le :**
- **À revoir si :** ce qui remettrait la décision en cause
```

## Entrées

### Destinataire lu depuis une expédition

- **Code concerné :** `ajax/label.php`, `build()` et `getDeliveryContact()` dans `class/shippinglabelcontent.class.php`
- **Risque :** un utilisateur interne qui peut lire une expédition obtient le nom et l'adresse de son tiers et de son contact de livraison, même s'il ne peut lire ni les tiers ni ce contact. Si le contact dépend d'un autre tiers, l'étiquette peut porter le nom et l'adresse de ce dernier.
- **Raison de l'accepter :** le bordereau standard de Dolibarr donne les mêmes informations au même utilisateur.
- **Décidé par, le :** le mainteneur, 2026-12-30
- **À revoir si :** l'étiquette contient d'autres données que le nom et l'adresse, le contrôle de l'expédition change, ou Dolibarr contrôle ces droits dans ses bordereaux.

### Nom du tiers sur l'étiquette d'un contact

- **Code concerné :** `shippinglabel_fetch_record()` dans `lib/shippinglabel.lib.php` et la lecture du tiers dans `class/shippinglabelcontent.class.php`
- **Risque :** un utilisateur interne qui peut lire les contacts, mais pas les tiers, obtient le nom du tiers du contact, et son pays si le contact n'en a pas.
- **Raison de l'accepter :** la fiche standard du contact montre déjà ce nom au même utilisateur.
- **Décidé par, le :** le mainteneur, 2026-12-30
- **À revoir si :** l'étiquette d'un contact reprend d'autres données du tiers, ou la fiche du contact ne montre plus son nom.

### Modèles lisibles sans connexion

- **Code concerné :** `public/template.php` et `getPath()` dans `class/shippinglabeltemplates.class.php`
- **Risque :** n'importe qui peut lire un modèle, même inactif, s'il connaît ou devine son nom. Il peut aussi savoir quelles entités ont activé le module.
- **Raison de l'accepter :** b-PAC télécharge les modèles sans session, et l'aperçu a besoin des modèles inactifs. L'aide au dépôt et le README demandent de n'y laisser aucune donnée confidentielle.
- **Décidé par, le :** le mainteneur, 2026-12-30
- **À revoir si :** la page renvoie autre chose qu'un modèle de la liste, l'avertissement disparaît, ou un modèle livré contient une donnée personnelle.

### Fichiers de développement servis après une copie du dépôt

- **Code concerné :** `.gitattributes` et la section d'installation du `README.md`
- **Risque :** après une installation par `git clone` ou par copie du dépôt, n'importe qui peut lire par URL `.git/`, `dev/`, `test/` ou `composer.lock`.
- **Raison de l'accepter :** le README demande d'installer l'archive ZIP, qui ne contient aucun de ces fichiers.
- **Décidé par, le :** le mainteneur, 2026-12-30
- **À revoir si :** l'archive contient un de ces fichiers, le README propose une autre installation, ou le dépôt contient un secret.

### Dernière ligne de l'adresse transmise à La Poste

- **Code concerné :** `findStreet()` dans `class/shippinglabeladdress.class.php` et `search()` dans `class/shippinglabellaposte.class.php`
- **Risque :** si aucune ligne de l'adresse ne commence par un numéro, la dernière est prise pour la rue et envoyée à La Poste, même si elle nomme une personne, comme « chez M. Dupont ».
- **Raison de l'accepter :** cette règle permet de vérifier les lieux-dits, l'envoi n'a lieu qu'après un clic, et le README le signale.
- **Décidé par, le :** le mainteneur, 2026-12-31
- **À revoir si :** d'autres lignes ou le nom de la fiche sont envoyés, la vérification devient automatique, ou le README ne le signale plus.

### Vérifications d'adresse sans limite par utilisateur

- **Code concerné :** `ajax/verify.php`
- **Risque :** un utilisateur interne qui peut créer des tiers ou des contacts peut épuiser le quota de La Poste, faire facturer des appels sur une offre payante, ou occuper des processus PHP jusqu'à 10 secondes chacun.
- **Raison de l'accepter :** seuls des utilisateurs internes, qui peuvent déjà modifier les fiches, y ont accès, et aucune donnée n'est exposée.
- **Décidé par, le :** le mainteneur, 2026-12-31
- **À revoir si :** la vérification s'ouvre à d'autres utilisateurs, ou devient automatique.
