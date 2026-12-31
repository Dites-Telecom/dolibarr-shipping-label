# Design

## Context

Motivation et périmètre : voir `proposal.md`.

Les deux modèles livrés sont produits par `dev/build_templates.py`, où `text()` écrit la police Arial en dur pour les deux champs, `destinataire` et `reference`. La taille indiquée est un maximum : b-PAC réduit le texte jusqu'à ce que l'adresse tienne dans son cadre.

C'est Windows qui fournit la police à b-PAC, pas l'imprimante. Une police absente du poste est remplacée par Arial, sans erreur : constaté avec `Helvetica`, `OCR B` et un nom inventé. Un poste d'impression n'a besoin que du pilote, du composant client b-PAC et de l'extension, pas de P-touch Editor.

Des modèles d'essai ont été générés hors du projet, puis rendus en image par b-PAC à 300 points par pouce, sans impression. Relevé pour DK-11208 avec une adresse de six lignes, dont `IMMEUBLE COMMANDANT MOUCHOTTE HAMEAU M` et `1234 AVENUE DU GENERAL MARECHAL MOMMAN` (38 caractères chacune) :

| Police, taille maximale | Majuscules | Entre les lignes | Écarts entre lettres sous 0,3 mm | Fournie avec Windows |
|---|---|---|---|---|
| Arial 14 (actuelle) | 2,46 mm | 1,27 mm | 34 sur 119 | oui |
| Verdana 12 | 2,46 mm | 1,52 mm | 16 sur 116 | oui |
| Lucida Console 12 | 2,29 mm | 0,93 mm | 28 sur 118 | oui |
| Courier New 12 | 2,12 mm | 1,52 mm | 33 sur 115 | oui |
| Letter Gothic 12 | 2,88 mm | 1,78 mm | 25 sur 120 | non |
| OCR A Extended 12 | 2,46 mm | 1,35 mm | 0 sur 120 | non |

Effet du changement sur les deux modèles, avec la hauteur des majuscules, puis l'espace entre les lignes :

| Adresse | DK-11208, Arial 14 | DK-11208, Verdana 12 | DK-22205, Arial 14 | DK-22205, Verdana 12 |
|---|---|---|---|---|
| 3 lignes courtes | 3,6 / 1,86 mm | 3,1 / 1,95 mm | 3,6 / 1,86 mm | 3,1 / 1,95 mm |
| 6 lignes, dont deux de 38 caractères | 2,46 / 1,27 mm | 2,46 / 1,52 mm | 2,71 / 1,44 mm | 2,79 / 1,61 mm |
| 7 lignes, dont deux de 38 caractères | 2,46 / 1,27 mm | 2,46 / 1,52 mm | 2,71 / 1,44 mm | 2,79 / 1,61 mm |
| 3 lignes, dont une de 51 caractères | 2,03 / 1,02 mm | 1,95 / 1,19 mm | 2,29 / 1,27 mm | 2,12 / 1,35 mm |

## Goals / Non-Goals

**Goals:**

- Une même police d'adresse pour les deux modèles, présente sur tout poste d'impression sans installation.
- Aucune baisse de hauteur pour les adresses aux limites de La Poste.

**Non-Goals:**

- Tenir partout l'écart de 0,3 mm entre les lettres demandé par La Poste : Verdana réduit de moitié les écarts trop faibles, sans les supprimer.
- Garantir 9 points au-delà de 38 caractères par ligne : la largeur de l'étiquette ne le permet pas.
- Garantir la lecture par les machines de La Poste ou l'accès au tarif mécanisable, qui dépendent aussi de l'enveloppe et du reste du pli.

## Decisions

### 1. Verdana pour `destinataire`

Verdana est citée par La Poste, fournie avec Windows, et la seule police de Windows essayée qui garde la hauteur d'Arial, augmente l'espace entre les lignes et réduit le nombre de lettres trop serrées.

*Alternatives écartées* :

- Letter Gothic : lettres plus hautes, et presque plus d'écart trop faible avec un espacement élargi. Mais elle demande d'installer la police de Brother sur chaque poste ; si elle manque, l'étiquette sort en Arial sans avertissement.
- OCR A Extended : le meilleur espacement, mais elle n'est pas fournie avec Windows et se lit moins bien à l'œil.
- Lucida Console : sous les 2,3 mm exigés pour DK-11208 et sous 1 mm entre les lignes.
- Courier New : lettres plus basses encore, au trait très fin.
- Lucida Sans Unicode : admise par La Poste en 12 points seulement, alors que le texte doit pouvoir être réduit.

### 2. 12 points au plus

C'est le haut de la plage indiquée par La Poste. Un essai de Verdana en 14 points donne la même image pour les adresses longues, déjà réduites par b-PAC : seules les adresses courtes perdent en hauteur, et elles restent bien au-dessus de 2,5 mm.

### 3. Espacement normal des lettres

`charSpace` reste à 0. À 5, DK-11208 garde 12 écarts trop faibles au lieu de 16 et ses majuscules descendent à 2,37 mm ; à 10, il en garde 7 mais descend à 2,29 mm, sous le minimum exigé. Le gain ne compense pas la perte de hauteur.

### 4. Police choisie champ par champ

`text()` reçoit le nom de la police au lieu de l'écrire en dur : Verdana pour `destinataire`, Arial pour `reference`. Le numéro d'expédition garde ainsi exactement son aspect actuel. `pitchAndFamily="34"` convient aux deux, qui sont des polices sans empattement à largeur variable.

### 5. Contrôle par le fichier et par b-PAC

Un test PHPUnit lit la police, la taille et le style de `destinataire` dans les deux modèles livrés, aux deux endroits où le fichier les répète. Le rendu est contrôlé sur l'image produite par b-PAC, considérée comme conforme à l'étiquette imprimée : aucun essai sur papier n'est demandé.

## Risks / Trade-offs

- [Les adresses courtes sont plus petites] → Accepté : environ 3,1 mm au lieu de 3,6 mm, dans la plage de La Poste.
- [Au-delà de 38 caractères, le texte est un peu plus petit qu'en Arial] → L'adresse reste entière et au-dessus de 1,8 mm jusqu'à 51 caractères ; la page « Imprimer des étiquettes » avertit déjà de la longueur.
- [Verdana supprimée d'un poste] → L'étiquette sort en Arial, comme aujourd'hui. L'aperçu fait depuis ce poste le montre.
- [Un modèle livré modifié par un administrateur garde Arial] → Comportement voulu ; le README indique « Rétablir le modèle d'origine ».

## Migration Plan

La mise à jour du module suffit : un modèle non modifié est lu dans le module. Pour revenir en arrière, réinstaller la version précédente.
