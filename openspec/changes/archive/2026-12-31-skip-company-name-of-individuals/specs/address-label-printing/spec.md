# Spec Delta

## MODIFIED Requirements

### Requirement: Contenu de l'étiquette d'adresse
L'étiquette MUST contenir uniquement le nom et l'adresse du destinataire. Le nom d'un tiers de type Particulier ne MUST PAS être imprimé au-dessus de celui de son contact. L'emplacement de la référence MUST rester vide.

#### Scenario: Tiers
- **WHEN** l'utilisateur imprime l'étiquette d'un tiers
- **THEN** l'étiquette porte le nom du tiers, puis son adresse

#### Scenario: Contact rattaché à un tiers
- **WHEN** l'utilisateur imprime l'étiquette d'un contact rattaché à un tiers qui n'est pas un particulier, ou dont le type n'est pas renseigné
- **THEN** l'étiquette porte le nom du tiers, le nom du contact, puis l'adresse du contact

#### Scenario: Contact d'un particulier
- **GIVEN** le tiers `MARTIN`, de type Particulier, et son contact `Monsieur Paul Martin`
- **WHEN** l'utilisateur imprime l'étiquette du contact
- **THEN** l'étiquette porte `Monsieur Paul Martin`, puis l'adresse du contact, sans la ligne `MARTIN`

#### Scenario: Tiers particulier sans contact choisi
- **WHEN** l'utilisateur imprime l'étiquette du tiers particulier lui-même
- **THEN** l'étiquette porte le nom du tiers, puis son adresse

#### Scenario: Contact sans tiers
- **WHEN** le contact n'est rattaché à aucun tiers
- **THEN** l'étiquette porte le nom du contact, puis son adresse, sans ligne vide

#### Scenario: Données exclues
- **WHEN** la fiche contient un téléphone, un e-mail et un numéro de TVA
- **THEN** l'étiquette ne contient aucune de ces données, ni texte d'exemple du modèle
