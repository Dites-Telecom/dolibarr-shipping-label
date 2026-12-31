# Proposal

## Why

Une étiqueteuse ne peut pas imprimer un modèle prévu pour un autre rouleau que celui qu'elle contient. Aujourd'hui, la fenêtre d'impression ne montre ni le rouleau chargé, ni celui qu'attend chaque modèle, et présélectionne toujours le même modèle. L'utilisateur découvre l'erreur devant l'étiqueteuse, sans avoir pu contrôler l'étiquette à l'écran.

b-PAC sait lire le rouleau chargé : relevé sur ce projet avec une QL-700 (38 × 90 mm) et une QL-720NW (62 mm), alors que Windows indiquait 29 × 90 mm pour les deux.

## What Changes

- Fenêtre d'impression :
  - affichage, sous l'étiqueteuse, du rouleau chargé, avec une icône pour le relire ;
  - rouleau attendu indiqué à côté du nom de chaque modèle, et modèles incompatibles visibles mais non sélectionnables ;
  - impression refusée si le rouleau lu ne correspond pas au modèle, ou si aucun rouleau n'est détecté ;
  - section pliable « Aperçu de l'étiquette », fermée à l'ouverture, avec le contenu réel de l'étiquette.
- Panneau d'administration :
  - nouvelle option « Choisir le modèle selon le rouleau chargé », inactive par défaut ;
  - lorsqu'elle est active, choix d'un modèle par défaut pour chaque rouleau ;
  - rouleau attendu affiché dans la liste des modèles, en plus de la taille de l'étiquette.
- Avec l'option active, le modèle présélectionné dépend du rouleau de l'étiqueteuse choisie. Il est réévalué à chaque changement d'étiqueteuse. Sans modèle adapté, aucun n'est présélectionné : le modèle par défaut général ne sert pas de repli.
- La page Outils > « Imprimer des étiquettes » reçoit les mêmes améliorations.

Hors périmètre : mémoriser une étiqueteuse ou un modèle par utilisateur ou par poste, choisir automatiquement l'étiqueteuse selon le modèle, adapter un modèle à un autre rouleau, aperçu sans b-PAC.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `label-printing` : rouleau chargé, présélection selon ce rouleau, blocage en cas de discordance et aperçu dans la fenêtre d'impression.
- `label-templates` : rouleau attendu par chaque modèle, modèle par défaut par rouleau et contrôle du rouleau chargé.
- `module-settings` : option de choix du modèle selon le rouleau ; impression de test et vérification du poste tenant compte du rouleau chargé.
- `free-label-printing` : mêmes choix et même aperçu dans la page d'adresse libre.

`address-label-printing` ne change pas : ses exigences renvoient déjà à la fenêtre d'impression commune.

## Impact

- **Code** : client b-PAC, bloc d'impression partagé, scripts de la fenêtre, de la page et du panneau, lecture des modèles, gestion des modèles par défaut, traductions, README et tests. Les modèles livrés et les points d'accès JSON ne changent pas.
- **Comportement existant** : même avec l'option inactive, une impression dont le rouleau ne correspond pas est désormais refusée avant l'envoi. Il en va de même si aucun rouleau n'est détecté. Un rouleau détecté mais inconnu du module ne bloque rien.
- **Installation** : aucune réactivation du module. Deux réglages s'ajoutent, sans migration.
- **Dépendances** : aucune nouvelle.
- **Données personnelles** : l'aperçu demande l'adresse au serveur avec les mêmes contrôles d'accès que l'impression et la transmet à b-PAC sur le poste. Elle n'est ni enregistrée ni journalisée.
