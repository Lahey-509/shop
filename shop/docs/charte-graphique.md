# Charte graphique (1 page)

**Logo** : `public/img/logo.svg` (sac + mot « Shop », vert profond).

| Rôle | Couleur | Usage |
|---|---|---|
| Principale | `#0B5D57` | barre de navigation, bouton principal, liens |
| Accent | `#9A4A00` | mises en avant, avertissements |
| Danger | `#B02A37` | suppression, erreurs |
| Texte / fond | `#1F2933` / `#F4F6F5` | contenu / page |
| Texte discret | `#52606D` | aides, légendes |

**Contrastes mesurés** (formule WCAG, seuil 4,5:1 pour le texte) : texte/fond 13,59 · discret/fond 5,95 · blanc sur principale 7,73 · blanc sur danger 6,50 · accent sur blanc 6,26. Tous ≥ 4,5:1.

**Polices** : police système (`system-ui`), pas de téléchargement externe.

**Composants** : 3 niveaux de boutons maximum — principal (plein vert), secondaire (contour), danger (rouge, réservé aux suppressions). Hauteur ≥ 44 px, contour de focus visible, tableaux et champs identiques sur tous les écrans.

**Ton des messages** : phrase courte, vouvoiement, dit quoi faire (« Le nom doit contenir au moins 2 caractères. »). Succès = bandeau vert avec ✔ ; erreur = bandeau rouge avec ⚠ ; jamais la couleur seule. Aucune trace technique affichée.

**Mobile** : tableaux dans un conteneur défilant, menu repliable, vérifié en 390 px.
