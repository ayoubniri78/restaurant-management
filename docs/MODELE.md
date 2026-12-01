# Modèle de données : Gestion de restaurant

> Sujet 2 : carte, cuisine et stocks. Stack : Symfony 7.4, Doctrine ORM, MySQL 8.
> Ce document présente le schéma et justifie les choix. Les décisions datées sont dans `DECISIONS.md`.
> Les règles métier `BR-xx` renvoient au `PRD.md`.

## 1. Diagramme entité-relation

```mermaid
erDiagram
    USER {
        int id PK
        string email UK
        string password
        string role "GERANT, SERVEUR, CUISINE"
        boolean active
    }

    DINING_TABLE {
        int id PK
        int number UK
        int seats
        boolean active
    }

    CATEGORY {
        int id PK
        string name UK
        int position
    }

    DISH {
        int id PK
        int category_id FK
        string name
        text description
        decimal price "MAD, figé a la confirmation"
        int preparation_minutes
        text instructions
        boolean active
    }

    MENU {
        int id PK
        string name
        decimal price
        boolean active
    }

    MENU_SECTION {
        int id PK
        int menu_id FK
        string name "Entree, Plat, Dessert"
        int position
    }

    MENU_SECTION_OPTION {
        int id PK
        int menu_section_id FK
        int dish_id FK
    }

    INGREDIENT {
        int id PK
        string name UK
        text description
        string base_unit "G, ML, PIECE"
        decimal current_stock "unite de base, jamais negatif"
        decimal min_stock
        decimal avg_unit_cost "CMUP par unite de base"
        json manual_allergens "surcharge du gerant, nullable"
        int external_product_id FK "nullable"
        boolean active
    }

    EXTERNAL_PRODUCT {
        int id PK
        string barcode UK
        string name
        json allergens "tags Open Food Facts bruts"
        string allergen_status "KNOWN, UNKNOWN"
        datetime fetched_at
    }

    PREPARATION {
        int id PK
        string name UK
        decimal yield_quantity
        string yield_unit "KG, G, L, ML, PIECE"
        text instructions
    }

    RECIPE_ITEM {
        int id PK
        int dish_id FK "proprietaire: plat OU preparation"
        int preparation_id FK "proprietaire, nullable"
        int ingredient_id FK "composant: ingredient OU sous-preparation"
        int sub_preparation_id FK "composant, nullable"
        decimal quantity "strictement positive"
        string unit "KG, G, L, ML, PIECE"
    }

    SUPPLIER {
        int id PK
        string name
        string contact_name
        string email
        string phone
        text address
    }

    SUPPLIER_INGREDIENT {
        int id PK
        int supplier_id FK
        int ingredient_id FK
        string purchase_unit
        decimal last_price
    }

    PURCHASE {
        int id PK
        int supplier_id FK
        int created_by_id FK
        string status "DRAFT, ORDERED, RECEIVED, CANCELLED"
        datetime ordered_at
        datetime received_at
    }

    PURCHASE_ITEM {
        int id PK
        int purchase_id FK
        int ingredient_id FK
        decimal quantity
        string unit
        decimal unit_price
    }

    CUSTOMER_ORDER {
        int id PK
        int dining_table_id FK
        int waiter_id FK
        string status "DRAFT, CONFIRMED, IN_PREPARATION, READY, SERVED, CANCELLED"
        datetime created_at
        datetime confirmed_at
    }

    ORDER_ITEM {
        int id PK
        int order_id FK
        int parent_item_id FK "ligne menu parente, nullable"
        int dish_id FK "nullable"
        int menu_id FK "nullable"
        int quantity
        string status "PENDING, IN_PREPARATION, READY, SERVED, CANCELLED"
        decimal price_snapshot "fige a la confirmation"
        decimal cost_snapshot "fige au service"
        datetime served_at
        datetime consumed_at "anti double consommation"
    }

    STOCK_MOVEMENT {
        int id PK
        int ingredient_id FK
        int user_id FK
        int purchase_item_id FK "nullable"
        int order_item_id FK "nullable"
        int inventory_item_id FK "nullable"
        string type "PURCHASE, CONSUMPTION, LOSS, ADJUSTMENT"
        decimal quantity "signee, unite de base"
        string unit
        decimal unit_cost
        string reason "EXPIRED, DAMAGED, KITCHEN_ERROR, WASTE"
        text comment
        datetime created_at
    }

    INVENTORY {
        int id PK
        int created_by_id FK
        string status "OPEN, VALIDATED"
        datetime started_at
        datetime validated_at
    }

    INVENTORY_ITEM {
        int id PK
        int inventory_id FK
        int ingredient_id FK
        decimal theoretical_qty "figee a l'ouverture"
        decimal counted_qty
        decimal variance "compte moins theorique"
    }

    CATEGORY ||--o{ DISH : "classe"
    MENU ||--o{ MENU_SECTION : "contient"
    MENU_SECTION ||--o{ MENU_SECTION_OPTION : "propose"
    DISH ||--o{ MENU_SECTION_OPTION : "choisi dans"

    DISH ||--o{ RECIPE_ITEM : "recette du plat"
    PREPARATION ||--o{ RECIPE_ITEM : "recette de la preparation"
    INGREDIENT ||--o{ RECIPE_ITEM : "composant"
    PREPARATION ||--o{ RECIPE_ITEM : "sous-preparation"

    EXTERNAL_PRODUCT ||--o{ INGREDIENT : "fiche OFF"
    SUPPLIER ||--o{ SUPPLIER_INGREDIENT : "propose"
    INGREDIENT ||--o{ SUPPLIER_INGREDIENT : "fourni par"

    SUPPLIER ||--o{ PURCHASE : "recoit"
    PURCHASE ||--o{ PURCHASE_ITEM : "contient"
    INGREDIENT ||--o{ PURCHASE_ITEM : "achete"
    USER ||--o{ PURCHASE : "cree"

    DINING_TABLE ||--o{ CUSTOMER_ORDER : "accueille"
    USER ||--o{ CUSTOMER_ORDER : "prend"
    CUSTOMER_ORDER ||--o{ ORDER_ITEM : "contient"
    ORDER_ITEM ||--o{ ORDER_ITEM : "choix d'un menu"
    DISH ||--o{ ORDER_ITEM : "commande"
    MENU ||--o{ ORDER_ITEM : "commande"

    INGREDIENT ||--o{ STOCK_MOVEMENT : "mouvements"
    USER ||--o{ STOCK_MOVEMENT : "responsable"
    PURCHASE_ITEM ||--o{ STOCK_MOVEMENT : "reception"
    ORDER_ITEM ||--o{ STOCK_MOVEMENT : "consommation"
    INVENTORY_ITEM ||--o{ STOCK_MOVEMENT : "ajustement"

    USER ||--o{ INVENTORY : "realise"
    INVENTORY ||--o{ INVENTORY_ITEM : "contient"
    INGREDIENT ||--o{ INVENTORY_ITEM : "compte"
```

## 2. Choix de conception

### 2.1 Unités et quantités
- Les unités sont un **enum PHP** `UnitOfMeasure` : `KG`, `G`, `L`, `ML`, `PIECE`. Chaque valeur porte sa dimension (masse, volume, comptage) et son facteur vers l'unité de base (`G`, `ML`, `PIECE`).
- Un ingrédient a une **unité de base** et son stock, son coût moyen et ses mouvements sont toujours dans cette unité. La conversion se fait uniquement à la saisie et à l'affichage.
- Une conversion n'est possible qu'au sein d'une même dimension : kg et g, ou L et ml. Toute autre paire est refusée (BR-03).
- Quantités en `DECIMAL(14,4)`, montants en `DECIMAL(12,4)`. Aucun `float`.
- Une seule classe de service (`UnitConverter`) porte la conversion, jamais les contrôleurs.

### 2.2 Recettes et préparations
- Un seul type de ligne, `RecipeItem`, sert aux recettes de plats **et** de préparations.
  - **Propriétaire** : un plat (`dish_id`) ou une préparation (`preparation_id`).
  - **Composant** : un ingrédient (`ingredient_id`) ou une sous-préparation (`sub_preparation_id`).
  - « Exactement un propriétaire et exactement un composant » est validé par le service et, en option, par une contrainte `CHECK` ajoutée dans la migration (MySQL 8.0.16 et plus).
- Une préparation a un **rendement** (ex. 2 L de fond). Servir un plat consomme directement les ingrédients, via un développement récursif proportionnel (`quantité utilisée / rendement`).
- Les préparations ne sont **pas stockées** : elles sont produites à la demande. On évite ainsi de gérer des lots de production.
- Les **cycles** sont détectés et refusés à l'enregistrement par un parcours en profondeur (BR-15).
- Les quantités sont strictement positives (BR-02). Un plat sans recette ne peut pas être vendu (BR-01).

### 2.3 Stock : journal de mouvements et cache
- `StockMovement` est un **journal** immuable : chaque variation est une ligne signée avec son type, son utilisateur, son coût unitaire et son lien vers l'origine (réception, ligne de commande, inventaire). Il explique chaque écart (BR-09, BR-10).
- `Ingredient.current_stock` est un **cache** dérivé du journal. Seul `StockService` le modifie, dans une transaction, avec un verrou pessimiste sur l'ingrédient (BR-08).
- Une erreur se corrige par un mouvement inverse, jamais par une modification ni une suppression.

### 2.4 Pas de double consommation (BR-06)
Trois garde-fous cumulés :
1. `order_item.consumed_at` n'est renseigné qu'une fois, dans la transaction de service.
2. La ligne `OrderItem` est lue avec un verrou pessimiste avant consommation.
3. Index unique `(order_item_id, ingredient_id)` sur `stock_movement`. Comme `order_item_id` n'est renseigné que pour les consommations, MySQL (qui n'a pas d'index unique partiel) accepte plusieurs `NULL` pour les autres types.

Les quantités d'un même ingrédient atteint par plusieurs chemins (en direct et via une préparation) sont **agrégées avant insertion**, pour produire un seul mouvement par ingrédient et par ligne.

### 2.5 Coûts et marge
- Le coût d'un ingrédient est un **coût moyen pondéré** (CMUP) recalculé à chaque réception :
  `nouveau_cmup = (stock x cmup + qté reçue x prix) / (stock + qté reçue)`.
- Le coût théorique actuel d'un plat est calculé à la volée à partir de la recette et des CMUP.
- Le **prix** est figé dans `price_snapshot` à la confirmation de la commande (BR-12). Le **coût** est figé dans `cost_snapshot` au service, à partir des coûts unitaires des mouvements de consommation (BR-18).
- Un changement de prix d'achat ne modifie donc jamais les marges passées (BR-11).
- Marge brute = prix - coût. Marge % = marge / prix x 100.

### 2.6 Menus composés
- Un `Menu` est une entité distincte d'un plat (BR-14). Il a des `MenuSection` (entrée, plat, dessert), chacune avec ses plats autorisés (`MenuSectionOption`).
- À la commande, la ligne parente porte `menu_id` et le prix du menu. Chaque plat choisi est une **ligne enfant** (`parent_item_id`) avec `dish_id` et un prix de 0.
- Le serveur ne peut choisir que parmi les options autorisées de chaque section.
- La cuisine ne voit que les plats. Le stock est consommé par les plats réellement choisis, et la composition reste figée dans l'historique.

### 2.7 Tables et commandes
- `DiningTable` a un numéro unique. Une table a **au plus une commande active** (`DRAFT`, `CONFIRMED`, `IN_PREPARATION`, `READY`) (BR-16). MySQL n'a pas d'index unique partiel : la règle est tenue par le service, avec un verrou pessimiste sur la table pendant la création.
- Chaque ligne a son statut : `PENDING > IN_PREPARATION > READY > SERVED`, avec `CANCELLED` avant `SERVED`.
- Le statut de la commande est **dérivé de ses lignes** (BR-22) et recalculé par un service de workflow. Il est stocké pour faciliter les requêtes de l'écran cuisine.
- « Servi » est une action du serveur, distincte du statut cuisine. Elle déclenche la consommation de stock.
- La table s'appelle `customer_order` car `order` est un mot réservé en SQL.

### 2.8 Achats et inventaire
- Achat : `DRAFT > ORDERED > RECEIVED` (+ `CANCELLED`). Le stock n'augmente qu'à la réception (BR-13), via des mouvements `PURCHASE` et la mise à jour du CMUP.
- Inventaire : `OPEN > VALIDATED`. Les quantités théoriques sont figées à l'ouverture. La validation crée un mouvement `ADJUSTMENT` pour chaque écart non nul. Un achat reçu et un inventaire validé sont immuables (BR-21).

### 2.9 Pertes
Une perte est un mouvement `LOSS` avec un motif obligatoire (`EXPIRED`, `DAMAGED`, `KITCHEN_ERROR`, `WASTE`), l'utilisateur responsable et un commentaire optionnel (BR-19). La cuisine ne peut saisir que `KITCHEN_ERROR`.

### 2.10 Allergènes (niveau 4)
- `ExternalProduct` stocke la fiche Open Food Facts (code-barres unique, tags d'allergènes bruts, date de récupération). Un ingrédient y est rattaché de façon facultative.
- `allergen_status` vaut `KNOWN` ou `UNKNOWN`. Une donnée absente ou une API en erreur donne `UNKNOWN`, **jamais** « aucun allergène » (BR-20).
- Allergènes effectifs d'un ingrédient = tags Open Food Facts **union** `manual_allergens` (surcharge du gérant). Les allergènes d'un plat sont l'union de ceux de ses composants, y compris à travers les préparations.
- Si au moins un composant est `UNKNOWN` sans surcharge manuelle, le plat affiche « allergènes incomplets ».

## 3. Contraintes, index et suppressions

| Élément | Contrainte |
|---|---|
| `user.email`, `dining_table.number`, `category.name`, `ingredient.name`, `preparation.name`, `external_product.barcode` | Unique |
| `supplier_ingredient` | Unique `(supplier_id, ingredient_id)` |
| `menu_section_option` | Unique `(menu_section_id, dish_id)` |
| `stock_movement` | Unique `(order_item_id, ingredient_id)`, index `(ingredient_id, created_at)` et `(type)` |
| `customer_order` | Index `(status, created_at)` pour l'écran cuisine, index `(dining_table_id, status)` |
| `order_item` | Index `(order_id)`, `(status)`, `(parent_item_id)` |
| `recipe_item` | Index `(dish_id)`, `(preparation_id)`, `(ingredient_id)`, `(sub_preparation_id)` |
| `ingredient.current_stock` | `>= 0` (service, et `CHECK` optionnel) |
| Clés étrangères | `ON DELETE RESTRICT` partout |

Suppressions :
- Un plat, un ingrédient ou un fournisseur déjà référencé est **désactivé** (`active = false`), pas supprimé.
- Un plat jamais commandé peut être supprimé.
- Les mouvements de stock, commandes, achats et inventaires ne sont jamais supprimés.

## 4. Hypothèses du modèle

- Un seul restaurant, une seule devise (MAD), pas de TVA gérée.
- Pas de lots, de péremption ni de stock de préparations intermédiaires.
- Pas de réservation de stock au-delà des lignes confirmées non servies. La disponibilité est calculée ainsi : stock courant moins quantités engagées par les lignes confirmées non servies, développées récursivement.
- Le total d'une commande est calculé à partir de ses lignes (`price_snapshot x quantity`), il n'est pas stocké.