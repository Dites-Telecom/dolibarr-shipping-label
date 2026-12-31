# Design

## Context

Motivation : voir `proposal.md`. Le module contrôle déjà que le pilote *connaît* le support du modèle (`GetSupportedMediaNames`), mais pas que l'étiqueteuse le *contient*.

### Relevés avec b-PAC 3.4

Relevés faits le 31 décembre 2026 par l'interface COM, depuis un poste relié aux deux étiqueteuses, sans imprimer :

| Étiqueteuse | Format par défaut de Windows | `IPrinter::GetMediaId` | `IPrinter::GetMediaName` |
|---|---|---|---|
| QL-700 (USB) | 271, 29 × 90 mm | 272 | `38mm x 90mm` |
| QL-720NW (réseau) | 271, 29 × 90 mm | 259 | `62mm` |

- La valeur vient de l'étiqueteuse et non du pilote Windows, puisqu'elle en diffère. La documentation du SDK le confirme : `IPrinter::GetMediaName` donne le support chargé, `IDocument::GetMediaName` celui du modèle.
- La lecture prend moins de 50 ms et fonctionne sans modèle ouvert, après `IDocument::SetPrinter`.
- `IPrinter` désigne l'imprimante courante du document : il faut appeler `SetPrinter`, puis redemander `GetPrinter`, avant de lire le rouleau.
- L'attribut `format` de `style:paper` dans `label.xml` est le même numéro : 259 pour DK-22205, 272 pour DK-11208.
- Les deux pilotes listent les mêmes 38 formats. Le pilote a des formats pour une étiquette plus large que le ruban, imprimée en plusieurs bandes à assembler, avec leur propre numéro : `62mm x 2` vaut 279 et mesure 121 mm de large.

### Relevés par l'extension du navigateur

Relevés le même jour dans Edge, avec l'extension b-PAC 3.4.3.2, sans modèle ouvert et sans imprimer. `IPrinter::GetMediaId` répond dans `id`, `IPrinter::GetMediaName` dans `name` :

| Cas | Étiqueteuse | En ligne | `id` | `name` | Code d'erreur | Durée de `GetMediaId` |
|---|---|---|---|---|---|---|
| Rouleau en place | QL-700 | oui | 272 | `38mm x 90mm` | 0 | 5 à 40 ms |
| Rouleau en place | QL-720NW | oui | 259 | `62mm` | 0 | 17 à 21 ms |
| Étiqueteuse éteinte | QL-700 | non | 0 | vide | 50593793 | 4 ms |
| Allumée, sans rouleau | QL-700 | oui | 0 | vide | 50593793 | 6 à 11 ms |
| Rouleau changé | QL-700 | oui | 258 | `29mm` | 0 | 8 à 13 ms |
| Étiqueteuse réseau éteinte | QL-720NW | **oui** | 0 | vide | 50593793 | **environ 4 s** |

Le premier appel d'une page prend environ 1,4 seconde, le temps de démarrer b-PAC. `SetPrinter` est accepté sans modèle ouvert. Étiqueteuse éteinte ou vide, `GetMediaId` répond avec `ret` vrai : c'est le numéro 0 qui signale l'absence de rouleau, pas `ret`. Le code d'erreur est le même dans les deux cas. `IsPrinterOnline` ne les distingue que pour l'étiqueteuse USB : une étiqueteuse réseau éteinte est annoncée en ligne.

Essai avec impression réelle, option active : depuis une expédition, un contact et la page d'adresse libre, le modèle a suivi l'étiqueteuse et les quatre étiquettes étaient conformes. Le rouleau de la QL-700 a ensuite été changé pendant que la fenêtre était ouverte : l'impression a été refusée avant `StartPrint`, et la fenêtre a affiché le nouveau rouleau.

`GetMediaName` attend aussi 4 secondes si l'étiqueteuse réseau est éteinte : le module ne l'appelle donc pas, et n'interroge que `GetMediaId`.

## Goals / Non-Goals

**Goals:**

- Une seule règle de compatibilité et de présélection, partagée par la fenêtre, la page et le panneau, et testable sans navigateur.
- Ne bloquer que si l'étiqueteuse ne peut pas imprimer : discordance certaine, ou aucun rouleau détecté.
- Garder le panneau entièrement utilisable sans b-PAC.

**Non-Goals:**

- Surveiller l'étiqueteuse en continu.
- Prendre en charge d'autres familles que les QL. Un format inconnu reste utilisable, sans contrôle du rouleau.

## Decisions

### 1. Rouleau identifié par le numéro de format

Une table PHP associe les numéros de format QL à un rouleau : numéro de base, largeur, hauteur (0 si continu) et forme (ruban, prédécoupé, rond). Les formats en plusieurs bandes renvoient au numéro du ruban simple : 279, 285 et 291 renvoient à 259. `LbxFile` lit le numéro dans `format` et expose le rouleau du modèle.

Le nom affiché est composé par le module, dans la langue de l'utilisateur : « 62 mm continu », « 38 × 90 mm ». La table et ces noms sont transmis aux scripts dans la configuration existante.

*Alternatives écartées* :

- Comparer les noms donnés par b-PAC : ils ne sont pas disponibles côté serveur et peuvent dépendre du pilote.
- Comparer les dimensions du modèle : DK-22205 mesure 100 × 62 mm sur un ruban de 62 mm, ce qui ne le distingue pas d'une étiquette prédécoupée.
- Demander le rouleau à l'administrateur : une saisie de plus, qui peut contredire le fichier.

### 2. Compatibilité à quatre états

| Situation | Résultat |
|---|---|
| Même numéro, ou même numéro de base dans la table | Compatible |
| Deux numéros connus de numéros de base différents | Incompatible : modèle non sélectionnable, impression refusée |
| L'un des numéros inconnu de la table | Indéterminé : rien n'est bloqué |
| Aucun rouleau détecté (numéro 0) | Absent : modèles sélectionnables, impression refusée |

L'état indéterminé évite de refuser un rouleau valable que la table ne connaît pas, par exemple le ruban bicolore des QL-800. Pour la présélection, seul l'état compatible compte.

### 3. Règles dans un module JavaScript sans interface

Un nouveau fichier `js/rolls.js` contient deux fonctions pures : la compatibilité et le choix du modèle à présélectionner. Il est chargé par la fenêtre, la page et le panneau, et testé avec Node.js comme `bpac_client.js`.

Ordre de présélection, option active : modèle par défaut du rouleau, puis seul modèle compatible, sinon aucun. Option inactive : modèle par défaut général. Le modèle général ne sert jamais de repli lorsque l'option est active : l'étiqueteuse refuserait de l'imprimer.

*Alternative écartée* : demander le choix au serveur à chaque lecture, soit une requête de plus pour des données déjà dans la page.

### 4. Lecture du rouleau

`bpac_client.js` reçoit une fonction qui rend le numéro du rouleau : `SetPrinter`, `GetPrinter`, puis `GetMediaId`. `IsPrinterOnline` n'est pas appelé : le numéro est nul aussi quand l'étiqueteuse est éteinte. Une étiqueteuse absente, un numéro nul ou une réponse négative donnent « aucun rouleau », sans erreur. Une étiqueteuse réseau éteinte étant annoncée en ligne, le message est le même qu'elle soit éteinte ou vide. Refuser l'impression dans ce cas évite aussi qu'une étiquette attende dans la file de Windows et sorte au rallumage. La fonction passe par la file d'attente existante, car l'extension ne numérote pas ses réponses.

Lectures faites : à l'ouverture, au changement d'étiqueteuse, au clic sur l'icône de relecture, et dans la fonction d'impression, juste après `SetPrinter` et avant de remplir les champs. Cette dernière couvre aussi l'impression de test et la vérification du poste. En cas de discordance, elle échoue avec un code propre, qui porte le modèle et les deux rouleaux, jamais le texte de l'étiquette.

Une réponse arrivée après un nouveau changement d'étiqueteuse ou la fermeture de la fenêtre est ignorée, par le compteur de session déjà présent dans `print_form.js`.

*Alternative écartée* : relire toutes les quelques secondes. Cela occuperait la file d'attente de b-PAC et changerait le modèle sous les yeux de l'utilisateur.

### 5. Rouleau sous l'étiqueteuse, modèles incompatibles grisés

Le rouleau est une propriété de l'étiqueteuse : il est affiché sous sa liste, avec l'icône de relecture. La liste des modèles porte le rouleau *attendu* : « DK-22205 – 62 mm continu ». Les deux informations se lisent ainsi l'une sous l'autre.

Les modèles incompatibles restent dans la liste, avec l'attribut `disabled`, que select2 respecte. L'utilisateur voit qu'ils existent et quel rouleau il leur faut.

*Alternatives écartées* :

- Marquer le rouleau chargé dans la liste des modèles : invisible tant qu'elle est fermée, et répété à chaque ligne.
- Masquer les modèles incompatibles : l'utilisateur croirait qu'ils ont été désactivés.

### 6. Aperçu dans une section pliable

La section est un élément HTML `details`, fermé à l'ouverture, placé sous les choix. Elle appartient au bloc partagé de `print_form.js`. La fonction qui fournit le texte de l'étiquette, aujourd'hui passée à l'impression, est donnée au bloc à sa création et sert aux deux usages. Les points d'accès et leurs contrôles de droits ne changent pas.

L'aperçu est redessiné lorsque la section s'ouvre, lorsque le modèle change et, dans la page d'adresse libre, lorsqu'un champ modifié est quitté ou que la fiche reprise change. Une réponse dépassée est ignorée. L'image est effacée avant chaque demande et à la fermeture de la fenêtre, pour ne jamais montrer l'adresse d'un autre destinataire. Elle est dessinée sur un `canvas`, comme dans le panneau, car la politique de sécurité de Dolibarr peut interdire les images `blob:`. Ce code de dessin est mis en commun avec le panneau.

*Alternatives écartées* :

- Un bouton ouvrant une seconde fenêtre : elle masquerait les choix et serait à refermer à chaque changement de modèle.
- Un aperçu toujours visible : il demanderait l'adresse et ouvrirait le modèle à chaque impression, même sans besoin.

### 7. Réglages

- `SHIPPINGLABEL_BY_ROLL` : `0` ou `1`, absent signifiant `0`.
- `SHIPPINGLABEL_ROLL_DEFAULTS` : objet JSON associant un numéro de base à un nom de modèle, par exemple `{"272":"DK-11208"}`.

Les deux sont propres à l'entité. `ShippingLabelTemplates` ne rend que les associations encore valables : modèle actif et prévu pour ce rouleau. Un fichier remplacé ou un modèle désactivé n'exige donc aucun nettoyage. L'enregistrement contrôle toutes les lignes avant d'écrire.

La protection contre la désactivation ne s'applique que si l'option est active : sinon, le message renverrait à un réglage masqué.

Le panneau reçoit une section placée après la liste des modèles, avec l'interrupteur, puis une ligne par rouleau. Les actions suivent les règles existantes : administrateur et jeton anti-CSRF.

L'option s'appelle « Choisir le modèle selon le rouleau chargé » et non « Utiliser le modèle de l'imprimante par défaut », qui peut se lire « le modèle de l'imprimante par défaut ».

*Alternatives écartées* :

- Transformer la colonne « Défaut » de la liste en un choix par rouleau : elle porterait deux sens selon l'option.
- Une constante par rouleau : un nombre variable de réglages, sans écriture en une fois.

## Risks / Trade-offs

- [Une étiqueteuse au capot ouvert annonce encore l'ancien rouleau] → Non relevé ; vide et capot fermé, la QL-700 n'annonce plus rien. Au pire, l'impression échoue comme aujourd'hui.
- [La lecture prend environ 4 secondes avec une étiqueteuse réseau éteinte] → La fenêtre indique la lecture en cours et l'utilisateur peut déjà choisir une autre étiqueteuse, dont le rouleau est lu à la suite.
- [Les formats en plusieurs bandes n'utilisent pas le même rouleau que le ruban simple] → Vérifié pour `62mm x 2` : le fichier créé par b-PAC porte le numéro 279, et l'étiquette est sortie en deux bandes sur le ruban de 62 mm ordinaire, l'adresse sur l'une et la référence sur l'autre. Les autres largeurs et les formats en 3 ou 4 bandes en sont déduits, sans essai.
- [Un numéro de format a un autre sens sur une autre gamme] → La table est limitée aux QL. Un modèle d'une autre gamme pourrait être mal identifié ; la lecture de `printerID` permettrait de l'écarter si le cas se présente.
- [Une impression acceptée hier est désormais refusée] → Seulement si les deux rouleaux sont connus et différents, ou si aucun rouleau n'est détecté, cas où l'étiqueteuse n'imprime pas.
- [Un modèle d'étiqueteuse n'annonce jamais son rouleau] → Il ne pourrait plus imprimer. Ni la QL-700 ni la QL-720NW ne sont dans ce cas ; à revoir si une autre gamme est utilisée.
- [L'aperçu prend environ 4 secondes, dont 2,5 pour ouvrir le modèle et 1,8 pour le fermer dans b-PAC, mesurées avec la vraie extension] → Il n'est demandé que si la section est ouverte, un texte l'annonce et « Imprimer » reste disponible.
- [L'aperçu affiche une adresse à l'écran] → Même donnée et mêmes droits que l'impression, sur demande, effacée à la fermeture.

## Migration Plan

Mise à jour du module sans réactivation ni migration. L'option est inactive tant qu'un administrateur ne l'active pas. Pour revenir à la version précédente, il suffit de la réinstaller : elle ignore les deux nouveaux réglages.
