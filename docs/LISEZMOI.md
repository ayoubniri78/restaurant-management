# LISEZMOI – Restaurant Management (PFE EMC Sujet 2)

- **Outil / IA** : OpenCode (modèle Flint 40B, provider `opencode`) comme assistant de développement,
  sur un projet Symfony 7.4 / PHP 8.3 / Doctrine / MySQL 8 / Twig / Bootstrap 5 / Docker.
- **Contenu livré** : back-office CRUD (catégories, plats + recettes, menus, ingrédients, préparations,
  fournisseurs, tables), workflow de commandes (serveur → cuisine → service), dashboard gérant,
  gestion des stocks, achats, inventaires, pertes, allergènes Open Food Facts (code-barres + agrégation),
  livraison Docker, tests PHPUnit, documentation (PRD, MODELE, PLAN, DECISIONS, INSTALL, AI_NOTES).
- **Bonus** : ZIP des traces IA + cette note.

## Les 3 leçons

1. **Distinguer les valeurs sémantiques proches** (ex. `null` vs liste vide) pour des déclarations
   métier booléennes : sans cela, un état "aucun allergène connu" est ambigu et fausse les règles (BR-20).
2. **Tester les flux dépendant du JavaScript côté navigateur** : un token CSRF stateless vérifié via `curl`
   aboutit à de faux échecs ; le navigateur doit être utilisé pour les flows de sécurité.
3. **Tester l'image Docker, pas seulement l'hôte** : une extension PHP (ex. `bcmath`) peut manquer côté
   container alors qu'elle est présente localement ; le Dockerfile doit l'installer explicitement.

## Outils utilisés

- Symfony (Maker, Console, Validator, Doctrine, Security, HttpClient, Twig, Mailer via Stimulus CSRF),
- PHPUnit (KernelTestCase / WebTestCase), DoctrineFixturesBundle, Docker Compose, MySQL 8, Bootstrap 5,
- Navigateur (Chromium via outil navigateur) pour les vérifs UI temps réel.

## Contenu du ZIP des traces IA

- `docs/AI_NOTES.md` : erreurs et corrections enregistrées pendant le développement.
- `docs/DECISIONS.md` : choix d'architecture et arbitrages (dated entries).

Aucune clé, mot de passe ou donnée personnelle n'est inclus.
