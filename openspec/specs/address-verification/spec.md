# address-verification Specification

## Purpose
Permet de vérifier une adresse française auprès de La Poste pendant la saisie d'un tiers ou d'un contact, et de la remplacer par l'adresse reconnue la plus proche, au choix de l'utilisateur.

## Requirements

### Requirement: Lien de vérification dans le formulaire
Le système SHALL afficher un lien « Vérifier l'adresse » sous le champ Adresse des formulaires de création et de modification d'un tiers et d'un contact. Il ne MUST ajouter aucun bouton à la barre d'actions des fiches.

#### Scenario: Modification d'un tiers
- **GIVEN** le contrôle d'adresse activé, une clé enregistrée et un tiers en France
- **WHEN** un utilisateur autorisé ouvre le formulaire de modification du tiers
- **THEN** le lien est affiché sous le champ Adresse

#### Scenario: Création et modification d'un contact
- **GIVEN** le contrôle d'adresse activé et une clé enregistrée
- **WHEN** un utilisateur autorisé crée ou modifie un contact dont le pays est la France
- **THEN** le lien est affiché sous le champ Adresse

#### Scenario: Fiche en lecture
- **WHEN** un utilisateur consulte la fiche d'un tiers ou d'un contact
- **THEN** le lien n'est pas affiché et la barre d'actions est inchangée

#### Scenario: Contrôle désactivé ou clé absente
- **WHEN** le contrôle d'adresse est désactivé, ou qu'aucune clé n'est enregistrée
- **THEN** le lien n'est affiché dans aucun formulaire

### Requirement: Vérification réservée à la France
Le lien MUST être affiché seulement lorsque le pays choisi dans le formulaire est la France. Les pays et territoires d'outre-mer que Dolibarr distingue de la France ne MUST PAS être proposés à la vérification.

#### Scenario: Autre pays
- **WHEN** le pays choisi est la Belgique ou la Guadeloupe
- **THEN** le lien n'est pas affiché

#### Scenario: Pays non renseigné
- **WHEN** aucun pays n'est choisi, même si le tiers du contact est en France
- **THEN** le lien n'est pas affiché

#### Scenario: Changement de pays
- **GIVEN** un formulaire dont le pays est la Belgique
- **WHEN** l'utilisateur choisit la France
- **THEN** le lien apparaît sans que la fiche soit enregistrée

### Requirement: Recherche à la demande
Le système MUST interroger La Poste seulement après un clic sur le lien, avec les valeurs présentes dans le formulaire à cet instant. Il ne MUST PAS l'interroger pendant la saisie, ni si l'adresse, ou à la fois le code postal et la ville, sont vides.

#### Scenario: Valeurs non enregistrées
- **GIVEN** une rue modifiée dans le formulaire mais pas encore enregistrée
- **WHEN** l'utilisateur clique sur le lien
- **THEN** la recherche porte sur la rue modifiée

#### Scenario: Saisie incomplète
- **WHEN** l'utilisateur clique sur le lien alors que l'adresse est vide, ou que ni le code postal ni la ville ne sont remplis
- **THEN** un message demande de compléter l'adresse et La Poste n'est pas interrogée

#### Scenario: Abréviation inconnue de La Poste
- **WHEN** l'utilisateur vérifie `8 bd du Port`, `95000 Cergy`
- **THEN** la recherche porte sur `boulevard` et le champ Adresse reste inchangé jusqu'au choix

#### Scenario: Clics répétés
- **WHEN** l'utilisateur clique de nouveau pendant une recherche
- **THEN** aucune seconde recherche n'est lancée

### Requirement: Choix d'une proposition
Le système SHALL afficher les adresses renvoyées par La Poste, dans son ordre, sous le champ Adresse. Il ne MUST PAS modifier le formulaire avant que l'utilisateur en choisisse une, même s'il n'y en a qu'une.

#### Scenario: Plusieurs adresses
- **WHEN** La Poste renvoie trois adresses
- **THEN** les trois sont affichées et les champs du formulaire sont inchangés

#### Scenario: Une seule adresse
- **WHEN** La Poste renvoie une seule adresse
- **THEN** elle est affichée et l'utilisateur doit la choisir pour l'appliquer

#### Scenario: Adresse avec et sans bâtiment
- **WHEN** l'utilisateur vérifie `17 boulevard du Port`, `95000 Cergy`
- **THEN** l'adresse avec `BATIMENT A LOTISSEMENT CROIX PETIT` et celle sans bâtiment sont toutes deux proposées

#### Scenario: Adresse mal reconnue
- **WHEN** La Poste renvoie son nombre maximal d'adresses
- **THEN** elles sont affichées avec un message qui invite à contrôler la rue, le code postal et la ville

#### Scenario: Aucune adresse
- **WHEN** La Poste ne reconnaît pas l'adresse
- **THEN** un message l'indique, les champs sont inchangés et la fiche reste enregistrable

#### Scenario: Usage au clavier
- **WHEN** l'utilisateur se sert uniquement du clavier
- **THEN** il peut lancer la vérification et choisir une proposition

### Requirement: Remplissage du formulaire
Le choix d'une proposition SHALL remplacer la ligne de la rue, le code postal et la ville par l'écriture de La Poste, reprise telle quelle, puis afficher un message invitant à relire l'adresse. La fiche ne MUST être enregistrée que par l'action habituelle de l'utilisateur.

#### Scenario: Adresse corrigée
- **GIVEN** l'adresse `12, rue de la république`, `69002`, `Lyon`
- **WHEN** l'utilisateur choisit `12 RUE DE LA REPUBLIQUE 69002 LYON`
- **THEN** le formulaire contient `12 RUE DE LA REPUBLIQUE`, `69002` et `LYON`

#### Scenario: Numéro bis
- **WHEN** l'utilisateur choisit `12 BIS RUE SALA 69002 LYON`
- **THEN** le champ Adresse contient `12 BIS RUE SALA`

#### Scenario: Abandon
- **GIVEN** une proposition choisie
- **WHEN** l'utilisateur annule le formulaire
- **THEN** la fiche enregistrée est inchangée

### Requirement: Adresse CEDEX
Lorsque La Poste renvoie un code CEDEX, le système MUST remplir le code postal avec ce code et la ville avec le libellé CEDEX, et non avec le code postal géographique.

#### Scenario: Entreprise avec CEDEX
- **WHEN** l'adresse choisie a le code postal `75016`, le code CEDEX `75220` et la commune `PARIS CEDEX 16`
- **THEN** le formulaire contient `75220` et `PARIS CEDEX 16`

### Requirement: Bâtiment repris de La Poste
Lorsque la proposition choisie comporte un bâtiment, une résidence, une entrée, un lieu-dit ou une boîte postale, le remplissage SHALL l'ajouter à l'adresse, à la place que lui donne La Poste. Une ligne saisie dont tous les mots y figurent déjà, abréviations et accents mis à part, MUST être remplacée et non doublée.

#### Scenario: Bâtiment non saisi
- **GIVEN** l'adresse `17 boulevard du Port`
- **WHEN** l'utilisateur choisit la proposition avec `BATIMENT A LOTISSEMENT CROIX PETIT`
- **THEN** le champ Adresse contient `BATIMENT A LOTISSEMENT CROIX PETIT`, puis `17 BOULEVARD DU PORT`

#### Scenario: Bâtiment complété
- **GIVEN** l'adresse `Bât. A`, `17 boulevard du Port`
- **WHEN** l'utilisateur choisit la même proposition
- **THEN** `Bât. A` est remplacé par `BATIMENT A LOTISSEMENT CROIX PETIT`

#### Scenario: Boîte postale
- **WHEN** l'adresse choisie comporte `BP 90205`
- **THEN** le champ Adresse contient `BP 90205` sous la rue

### Requirement: Autres lignes conservées
Le remplissage MUST conserver, à leur place, les lignes saisies que la proposition ne contient pas.

#### Scenario: Étage
- **GIVEN** l'adresse `2e étage`, `Bât. A`, `17 boulevard du Port`
- **WHEN** l'utilisateur choisit la proposition avec `BATIMENT A LOTISSEMENT CROIX PETIT`
- **THEN** le champ Adresse contient `2e étage`, `BATIMENT A LOTISSEMENT CROIX PETIT`, `17 BOULEVARD DU PORT`

#### Scenario: Proposition sans bâtiment
- **GIVEN** l'adresse `Bâtiment B`, `12 rue de la republique`
- **WHEN** l'utilisateur choisit `12 RUE DE LA REPUBLIQUE 69002 LYON`
- **THEN** le champ Adresse contient `Bâtiment B`, puis `12 RUE DE LA REPUBLIQUE`

#### Scenario: Bâtiment différent
- **GIVEN** l'adresse `Bâtiment Z`, `17 boulevard du Port`
- **WHEN** l'utilisateur choisit la proposition du bâtiment A
- **THEN** `Bâtiment Z` est conservé, et le message invite à relire l'adresse

### Requirement: Nom inchangé
La vérification ne MUST PAS modifier le nom du tiers ou du contact, même lorsque La Poste renvoie un destinataire.

#### Scenario: Destinataire renvoyé
- **WHEN** l'adresse choisie porte un destinataire différent du nom de la fiche
- **THEN** seuls l'adresse, le code postal et la ville sont remplis

### Requirement: Droit de vérifier une adresse
Le système MUST réserver la vérification aux utilisateurs internes autorisés à créer ou modifier des tiers ou des contacts, et MUST le contrôler côté serveur à chaque demande.

#### Scenario: Utilisateur en lecture seule
- **WHEN** un utilisateur sans droit de création des tiers ni des contacts envoie directement une demande
- **THEN** elle est refusée et La Poste n'est pas interrogée

#### Scenario: Utilisateur externe
- **WHEN** un utilisateur externe envoie directement une demande
- **THEN** elle est refusée et La Poste n'est pas interrogée

#### Scenario: Contrôle désactivé
- **WHEN** un utilisateur autorisé envoie directement une demande alors que le contrôle d'adresse est désactivé
- **THEN** elle est refusée et La Poste n'est pas interrogée

#### Scenario: Demande sans jeton
- **WHEN** une demande arrive sans jeton anti-CSRF valide
- **THEN** elle est refusée et La Poste n'est pas interrogée

### Requirement: Données transmises et journalisées
Le système MUST transmettre à La Poste uniquement la rue, les lignes décrivant un bâtiment, le code postal et la ville. L'adresse vérifiée et la clé ne MUST PAS figurer dans l'URL demandée à Dolibarr, ni dans les journaux écrits par le module ou par Dolibarr pour cet appel.

#### Scenario: Nom et complément
- **GIVEN** le contact `Paul Martin`, à l'adresse `Bâtiment B`, `chez M. Dupont`, `12 rue de la République`
- **WHEN** l'adresse est vérifiée
- **THEN** `Bâtiment B` est transmis, mais ni le nom ni `chez M. Dupont` ne le sont

#### Scenario: Journaux de Dolibarr
- **GIVEN** les journaux de Dolibarr actifs, à leur niveau le plus détaillé
- **WHEN** une adresse est vérifiée
- **THEN** ils ne contiennent ni l'adresse, ni la clé

#### Scenario: Clé invisible
- **WHEN** un utilisateur examine le formulaire et les réponses du serveur
- **THEN** il n'y trouve pas la clé

### Requirement: Échec sans blocage
Lorsqu'une vérification échoue, le système SHALL afficher un message qui en donne la cause connue, et MUST laisser le formulaire inchangé et enregistrable. L'attente MUST être limitée à 10 secondes.

#### Scenario: Clé refusée
- **WHEN** La Poste refuse la clé
- **THEN** un message invite à prévenir l'administrateur

#### Scenario: Quota atteint
- **WHEN** La Poste signale que le nombre d'appels autorisés est dépassé
- **THEN** un message l'indique

#### Scenario: Service injoignable
- **WHEN** La Poste ne répond pas dans le délai, ou renvoie une réponse inattendue
- **THEN** un message indique que le service est indisponible et la fiche reste enregistrable

#### Scenario: Proposition expirée
- **WHEN** La Poste ne reconnaît plus la proposition choisie
- **THEN** un message invite à relancer la vérification et les champs sont inchangés
