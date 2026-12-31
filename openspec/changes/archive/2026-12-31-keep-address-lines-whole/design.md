# Design

## Context

Motivation et périmètre : voir `proposal.md`.

Les deux modèles livrés sont produits par `dev/build_templates.py`, dont l'option `wrap` règle le champ `destinataire` :

| Modèle | `wrap` | Cadre | Retour à la ligne |
|---|---|---|---|
| DK-22205 | `False` | `FIXEDFRAME` | non |
| DK-11208 | `True` | `LONGTEXTFIXED` | oui |

DK-22205 est passé au cadre fixe lors de son agrandissement, justement parce que `LONGTEXTFIXED` coupe une ligne longue au lieu de la réduire. DK-11208 n'avait pas été modifié.

Un essai a été fait hors du projet : DK-11208 généré avec `wrap=False`, puis rendu en image par b-PAC à 300 points par pouce, sans impression. Hauteur des majuscules relevée :

| Adresse | Modèle actuel | Cadre fixe |
|---|---|---|
| 4 lignes, voie de 32 caractères | 3,7 mm, voie coupée | 3,3 mm, voie entière |
| 6 lignes, dont `1234 AVENUE DU GENERAL MARECHAL MOMMAN` (38 caractères) | 2,5 mm, voie coupée | 2,5 mm, voie entière |
| 7 lignes, avec la même voie | 2,5 mm, voie entière | 2,5 mm, voie entière |
| 6 lignes, dont `IMMEUBLE COMMANDANT MOUCHOTTE HAMEAU M` (38 caractères larges) | non relevé | 2,46 mm, ligne entière |
| 7 lignes, dont une de 51 caractères | 2,3 mm, voie coupée | 2,0 mm, voie entière |
| 12 lignes courtes | 1,5 mm | 1,5 mm |

## Goals / Non-Goals

**Goals:**

- Un même comportement pour les deux modèles livrés, sans code propre à l'un d'eux.

**Non-Goals:**

- Garantir 2,5 mm pour toute ligne de 38 caractères : la largeur de l'étiquette ne le permet pas avec les lettres les plus larges.

## Decisions

### 1. Cadre fixe sans retour à la ligne

Le champ `destinataire` de DK-11208 utilise `FIXEDFRAME` avec `autoLF="false"`, déjà en service dans DK-22205. Position, police et taille maximale de 14 points restent identiques.

L'option `wrap` n'a alors plus qu'une valeur par champ : elle disparaît de la description des modèles et `destinataire` est toujours sans retour à la ligne. Le champ `reference` garde son réglage. `DK-22205.lbx` doit rester identique à l'octet près.

*Alternatives écartées* :

- Réduire la taille maximale de la police : toutes les adresses rapetisseraient, et une ligne plus large serait encore coupée.
- Mesurer et couper le texte dans le module : le serveur ne connaît pas la largeur réelle des lettres dans b-PAC.
- Une police étroite : elle changerait l'aspect de toutes les étiquettes pour un gain inutile ici.

### 2. Minimum de 2,3 mm pour DK-11208

Le repère de 2,5 mm vient de la spécification SP8855 de La Poste, écrite pour la presse, dont un autre passage admet 1,8 mm. La valeur la plus basse relevée à 38 caractères est 2,46 mm ; 2,3 mm laisse une marge pour des lettres un peu plus larges. DK-22205 garde son minimum de 2,5 mm et reste le modèle conseillé pour les adresses longues.

### 3. Contrôle par le fichier et par b-PAC

Un test PHPUnit lit `label.xml` dans les deux modèles livrés et vérifie que `destinataire` a un cadre fixe, réduit son texte et ne revient pas à la ligne. Il empêche une régression du modèle, mais ne montre pas le rendu : celui-ci est contrôlé en image avec b-PAC sur un poste équipé. L'étiquette imprimée est considérée comme conforme à cette image : aucun essai sur papier n'est demandé.

## Risks / Trade-offs

- [Le texte rapetisse pour les adresses dont une ligne est longue] → Accepté : 3,3 mm au lieu de 3,7 mm dans le cas signalé, et rien sous 2,3 mm dans les limites de La Poste.
- [Au-delà de 38 caractères, les lettres descendent sous 2,3 mm] → L'adresse reste entière, comme avec DK-22205 ; la page « Imprimer des étiquettes » avertit déjà de la longueur.
- [Un DK-11208 modifié par un administrateur garde l'ancien réglage] → Comportement voulu ; le README indique « Rétablir le modèle d'origine ».
- [Le rendu imprimé pourrait différer de l'image] → Accepté : l'image produite par b-PAC fait référence.

## Migration Plan

La mise à jour du module suffit : un DK-11208 non modifié est lu dans le module. Pour revenir en arrière, réinstaller la version précédente.
