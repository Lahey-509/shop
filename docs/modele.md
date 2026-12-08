# Modèle de données
```mermaid
erDiagram
 categorie ||--o{ produit : regroupe
 client ||--o{ commande : passe
 utilisateur ||--o{ commande : saisit
 commande ||--o{ ligne_commande : contient
 produit ||--o{ ligne_commande : concerne
```
Types et contraintes : `database/schema.sql`.
