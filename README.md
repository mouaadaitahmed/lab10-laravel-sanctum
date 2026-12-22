# Lab 10 - Sécurisation d'une API REST avec Laravel Sanctum, authentification et gestion des autorisations

API REST e-commerce développée avec Laravel, sécurisée avec Laravel Sanctum. Elle reprend les entités du Lab 9 (catégories, produits, clients, commandes) et ajoute l'authentification par token, les rôles `USER` et `ADMIN`, les Gates, les Policies et les abilities des tokens.

## Contenu

- Authentification par token avec Laravel Sanctum : inscription, connexion, profil et déconnexion
- Rôles `USER` et `ADMIN` stockés en base, relation Many-to-Many entre utilisateurs et rôles
- Inscription forcée au rôle `USER`, même si un rôle est envoyé dans la requête
- Gates `manage-products` et `manage-users` réservées aux administrateurs
- Policies `ProductPolicy` et `CategoryPolicy` : lecture publique, création authentifiée, modification et suppression réservées aux administrateurs
- Abilities des tokens Sanctum : `product:create`, `order:create` et `order:view` pour les utilisateurs, `*` pour les administrateurs
- Commandes rattachées à leur propriétaire (`user_id`) : un utilisateur ne voit que ses commandes, un administrateur voit tout
- Clients protégés par authentification, modification et suppression réservées aux administrateurs
- Limitation du nombre de tentatives sur l'inscription et la connexion (10 par minute)
- Expiration des tokens après 24 heures et révocation du token courant à la déconnexion
- CORS restreint aux origines configurées dans `.env`
- Erreurs d'authentification et d'autorisation en JSON français : `401 Non authentifié`, `403 Accès interdit`
- Validation avec les Form Requests et messages en français
- Création de commande transactionnelle avec vérification et diminution du stock
- Migrations, factories et seeders, tests fonctionnels PHPUnit et collection Postman

## Prérequis

- PHP 8.3 ou supérieur avec les extensions mbstring, xml, curl, zip, mysql, bcmath et intl
- Composer 2
- MySQL 8
- Postman ou cURL pour les tests

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

## Configuration MySQL

Créer la base de données :

```sql
CREATE DATABASE ecommerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Vérifier ensuite les valeurs dans le fichier `.env` :

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce
DB_USERNAME=root
DB_PASSWORD=
```

Renseigner `DB_PASSWORD` avec le mot de passe MySQL local si nécessaire. Les origines CORS autorisées se configurent avec `CORS_ALLOWED_ORIGINS` dans `.env`.

## Migrations et seeders

```bash
php artisan migrate --seed
```

Les seeders créent les rôles, les comptes de démonstration, 5 catégories, 20 produits, 10 clients et 5 commandes.

Comptes créés par les seeders, pour le développement local uniquement :

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| ADMIN | admin@example.com | Admin123! |
| USER | user@example.com | User123! |

## Lancer le serveur

```bash
php artisan serve
```

L'API est disponible sur `http://127.0.0.1:8000`.

## Authentification

Les routes protégées attendent le token dans l'en-tête `Authorization: Bearer <token>` avec `Accept: application/json`.

| Méthode | Endpoint | Accès | Description |
| --- | --- | --- | --- |
| POST | `/api/auth/register` | Public | Inscription, rôle `USER` forcé, retourne un token (201) |
| POST | `/api/auth/login` | Public | Connexion, retourne un token |
| GET | `/api/auth/me` | Token | Profil de l'utilisateur connecté avec ses rôles |
| POST | `/api/auth/logout` | Token | Révoque le token courant |

Exemple d'inscription :

```bash
curl -X POST http://127.0.0.1:8000/api/auth/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Sara","email":"sara@example.com","password":"Secret123!","password_confirmation":"Secret123!"}'
```

Réponse :

```json
{
  "success": true,
  "data": {
    "user": { "id": 3, "name": "Sara", "email": "sara@example.com", "roles": ["USER"] },
    "token": "3|..."
  },
  "message": "Inscription réussie"
}
```

Une connexion avec des identifiants incorrects retourne `401` avec le message générique `Identifiants incorrects`, sans indiquer si l'e-mail ou le mot de passe est faux.

## Rôles, Gates et Policies

| Action | Public | USER | ADMIN |
| --- | --- | --- | --- |
| Lire les produits et catégories | Oui | Oui | Oui |
| Créer un produit ou une catégorie | Non | Oui | Oui |
| Modifier ou supprimer un produit ou une catégorie | Non | Non | Oui |
| Lire et créer des clients | Non | Oui | Oui |
| Modifier ou supprimer un client | Non | Non | Oui |
| Créer et lire ses commandes | Non | Oui | Oui |
| Lire les commandes des autres | Non | Non | Oui |

Les Gates `manage-products` et `manage-users` ainsi que les méthodes `update` et `delete` des Policies vérifient le rôle `ADMIN` via la méthode `isAdmin()` du modèle `User`.

## Abilities des tokens

Chaque token est créé avec des abilities selon le rôle :

- `USER` : `product:create`, `order:create`, `order:view`
- `ADMIN` : `*` (toutes les abilities)

Les routes de création de produit et de commande ainsi que la lecture des commandes sont protégées par le middleware `abilities`. Un token sans l'ability requise reçoit une réponse `403 Accès interdit`, même si l'utilisateur est authentifié.

## Endpoints

### Produits et catégories

| Méthode | Endpoint | Accès |
| --- | --- | --- |
| GET | `/api/products` | Public |
| GET | `/api/products/{id}` | Public |
| POST | `/api/products` | Token avec `product:create` |
| PUT/PATCH | `/api/products/{id}` | ADMIN |
| DELETE | `/api/products/{id}` | ADMIN |
| GET | `/api/categories` | Public |
| GET | `/api/categories/{id}` | Public |
| POST | `/api/categories` | Token |
| PUT/PATCH | `/api/categories/{id}` | ADMIN |
| DELETE | `/api/categories/{id}` | ADMIN |

Filtres produits : `search`, `category_id`, `min_price`, `max_price`, `in_stock`, `active`, `sort_by`, `sort_order`, `per_page`.

### Clients

| Méthode | Endpoint | Accès |
| --- | --- | --- |
| GET | `/api/customers` | Token |
| POST | `/api/customers` | Token |
| GET | `/api/customers/{id}` | Token |
| PUT/PATCH | `/api/customers/{id}` | ADMIN |
| DELETE | `/api/customers/{id}` | ADMIN |

### Commandes

| Méthode | Endpoint | Accès |
| --- | --- | --- |
| GET | `/api/orders` | Token avec `order:view`, ses commandes uniquement sauf ADMIN |
| POST | `/api/orders` | Token avec `order:create` |
| GET | `/api/orders/{id}` | Token avec `order:view`, propriétaire ou ADMIN |

Exemple de création de commande :

```bash
curl -X POST http://127.0.0.1:8000/api/orders \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"customer_id":1,"items":[{"product_id":1,"quantity":2}]}'
```

La commande est créée dans une transaction : le stock est vérifié et diminué, le total est calculé et `user_id` est renseigné avec l'utilisateur connecté. Un stock insuffisant annule toute la commande avec une erreur `422`.

## Codes de réponse

| Code | Signification |
| --- | --- |
| 200 | Succès |
| 201 | Ressource créée ou inscription réussie |
| 401 | Non authentifié ou identifiants incorrects |
| 403 | Accès interdit : rôle ou ability insuffisant |
| 404 | Ressource introuvable |
| 422 | Erreurs de validation, messages en français |

## Sécurité

- Mots de passe hachés avec bcrypt, jamais retournés dans les réponses
- Tokens Sanctum stockés hachés en base, expiration après 24 heures (`config/sanctum.php`)
- Déconnexion : seul le token courant est révoqué, les autres sessions restent valides
- Inscription et connexion limitées à 10 requêtes par minute et par adresse IP
- CORS restreint aux origines de `CORS_ALLOWED_ORIGINS`
- En production : servir l'API en HTTPS, utiliser des mots de passe forts, garder les secrets dans `.env` et ne jamais versionner ce fichier

## Tests

```bash
php artisan test
```

Les tests couvrent l'inscription avec rôle forcé, la connexion, le profil, la déconnexion et la réutilisation d'un token révoqué, les accès publics et protégés, les Policies et Gates, l'isolation des commandes par propriétaire et les abilities manquantes.

## Postman

Importer la collection `postman/LAB10 - Laravel Sanctum.postman_collection.json`. La variable `baseUrl` vaut `http://127.0.0.1:8000`. Les requêtes de connexion enregistrent automatiquement les tokens dans les variables `token` (utilisateur) et `adminToken` (administrateur), réutilisées par les requêtes protégées.

## Structure

```text
app/
  Http/Controllers/Api/   AuthController, ProductController, CategoryController, CustomerController, OrderController
  Http/Requests/          RegisterRequest, LoginRequest et les requêtes du Lab 9
  Http/Resources/         UserResource et les ressources du Lab 9
  Models/                 User, Role, Category, Product, Customer, Order, OrderItem
  Policies/               ProductPolicy, CategoryPolicy
  Providers/              Gates manage-products et manage-users
config/
  sanctum.php             Expiration des tokens : 24 heures
  cors.php                Origines autorisées depuis .env
database/
  migrations/             Tables métier, personal_access_tokens, roles, role_user, orders.user_id
  factories/              Factories de toutes les entités
  seeders/                RoleSeeder, UserSeeder, CategorySeeder, ProductSeeder, CustomerSeeder, OrderSeeder
postman/                  Collection Postman
routes/api.php            Routes publiques et protégées par auth:sanctum et abilities
tests/Feature/            AuthTest, ProductAuthorizationTest, OrderAuthorizationTest et les tests du Lab 9
```
