# Stack technique

**Statut : Validée** par l'utilisateur le 2026-12-21 : architecture A (Laravel 13, PHP 8.4, MySQL, pages Blade, Tailwind CSS, composant Vue 3 pour la frise). Reste ouvert : l'offre OVH (Perso ou Pro). Frise : composant Vue 3 développé pour le projet, sans bibliothèque spécialisée (ADR 0009, 2026-12-21).

Dernière mise à jour : 2026-12-21 (session 001). Décision associée : `decisions/0003-stack-technique.md`.

## 1. Données d'entrée

- Hébergement : mutualisé OVHcloud, offre Perso, sans SSH, sans processus persistant (`HOSTING_OVH.md`).
- Développement local sous WampServer : le backend est donc en PHP.
- Base MySQL imposée.
- Besoin (`specifications/000-apercu-du-besoin.md`) : frise de planification avec glisser-déposer d'opérations sur des OF et affectation de personnes et de machines ; plusieurs utilisateurs ; écran d'affichage qui se met à jour.
- Projet maintenu par une personne, développé avec Claude Code, sur plusieurs années.

## 2. Faits vérifiés le 2026-12-21

| Fait | Source |
|---|---|
| OVH propose PHP 8.3, 8.4 et 8.5 sur l'environnement Stable64 ; fin de vie chez OVH : 30/06/2029 pour 8.4, 30/06/2030 pour 8.5 | docs.ovhcloud.com, « Versions disponibles des langages » |
| Offre Perso : 5 bases de 1 Go, renouvellement 86,26 € TTC/an. Offre Pro : SSH, 1 vCore et 2 Go de RAM, 10 bases de 2 Go, 143,86 € TTC/an | ovhcloud.com, comparatif des hébergements |
| Laravel 13 : sorti le 17/03/2026, PHP 8.3 minimum, correctifs de sécurité jusqu'au 17/03/2028 | laravel.com, notes de version 13.x |
| Symfony 7.4 LTS : PHP 8.2 minimum, correctifs jusqu'en novembre 2028, sécurité jusqu'en novembre 2029. Symfony 8 exige PHP 8.4 | symfony.com, pages des versions |
| CodeIgniter 4.7.0 : sorti le 01/02/2026, PHP 8.2 minimum | Journal des modifications de CodeIgniter 4.7.0 |
| WampServer 3.3.5 : PHP jusqu'à 8.3.6, MySQL 8.3.0 ; autres versions par addon | Annonce de l'éditeur |

Non vérifié à ce jour : version de MySQL des bases mutualisées OVH, nombre de connexions simultanées autorisées par base, limites exactes des tâches planifiées.

## 3. Les trois architectures comparées

- **A — Laravel, application monolithique.** Pages rendues par le serveur (Blade). L'écran de planification est un composant JavaScript autonome (Vue 3) intégré dans la page et alimenté par des points d'entrée JSON.
- **B — Symfony en API + application Vue séparée.** Le serveur n'expose que des données JSON ; toute l'interface est une application JavaScript distincte (SPA).
- **C — CodeIgniter 4, application monolithique légère.** Même principe que A, avec un framework plus petit.

Écartées sans comparaison détaillée : PHP sans framework (il faudrait réécrire soi-même l'authentification, la protection CSRF, la validation et les migrations, donc un risque de sécurité inutile) ; Node.js ou Python côté serveur (incompatibles avec WampServer et avec un mutualisé sans processus persistant).

| Critère | A — Laravel monolithe | B — Symfony API + SPA Vue | C — CodeIgniter 4 monolithe |
|---|---|---|---|
| Langage backend | PHP 8.4 | PHP 8.4 | PHP 8.4 |
| Framework backend | Laravel 13 | Symfony 7.4 LTS | CodeIgniter 4.7 |
| Technologie frontend | Blade (pages) + Vue 3 pour la frise | Vue 3 pour toute l'interface | Vues PHP + Vue 3 pour la frise |
| Framework CSS | Tailwind CSS | Tailwind CSS | Tailwind CSS ou Bootstrap |
| Bibliothèques JavaScript | Vue 3, Vite, bibliothèque de frise à choisir par prototype | Vue 3, Vue Router, Pinia, Vite, bibliothèque de frise | Vue 3, Vite, bibliothèque de frise |
| Gestion de MySQL | Eloquent (ORM) et migrations intégrées | Doctrine ORM et Doctrine Migrations | Query Builder, modèles simples, migrations intégrées |
| Authentification | Intégrée (sessions, hachage, politiques d'autorisation) | Composant Security, à configurer ; jetons ou sessions à arbitrer pour la SPA | Bibliothèque officielle Shield |
| Compatibilité OVH mutualisé | Bonne : PHP pur. Dossier racine du site à pointer sur `public/`. Migrations délicates sans SSH | Bonne côté PHP. Deux livrables à déployer (API et SPA) | Très bonne : conçu pour les hébergements simples |
| Performances | Correctes avec cache d'opcodes et de configuration ; démarrage du framework plus lourd | Correctes ; interface très fluide une fois chargée | Les meilleures des trois côté serveur (framework léger) |
| Sécurité | Protections actives par défaut (CSRF, échappement, requêtes préparées, hachage) | Protections solides mais à assembler ; surface plus large avec une API ouverte | Protections présentes, certaines à activer explicitement |
| Facilité de maintenance | Conventions fortes, donc code homogène d'une session à l'autre. Une version majeure par an | Très stable (LTS 4 ans) mais deux bases de code à maintenir | Peu de changements cassants ; moins de conventions, donc plus de discipline à tenir |
| Complexité de développement | Moyenne | Élevée | Faible à moyenne |
| Facilité de déploiement | Moyenne sans SSH, simple avec SSH | La plus lourde (deux builds, configuration CORS ou proxy) | La plus simple |
| Évolutivité | Élevée : files d'attente, notifications, API, tout existe déjà | La plus élevée (API réutilisable par d'autres applications) | Moyenne : écosystème plus restreint |
| Coûts | Aucune licence | Aucune licence | Aucune licence |
| Avantages | Écosystème et documentation les plus riches ; tests intégrés ; très bien maîtrisé par Claude Code | Séparation nette ; support long ; socle des grands projets PHP | Léger, rapide, simple à héberger et à comprendre |
| Inconvénients | Plus lourd ; montée de version annuelle ; inconfortable sans SSH | Sur-dimensionné pour une personne ; courbe d'apprentissage ; tout écran passe par du JavaScript | Moins de fonctions prêtes à l'emploi ; communauté plus petite ; plus de code à écrire soi-même |
| Risques à long terme | Dette si les montées de version annuelles sont négligées | Complexité qui décourage la reprise par un tiers non spécialiste | Dynamique du projet plus faible ; recrutement d'un repreneur plus difficile |

## 4. Notes

| Architecture | Note | Justification |
|---|---|---|
| A — Laravel monolithe | **8,5 / 10** | Meilleur équilibre entre sécurité par défaut, productivité et maintenabilité pour un développement assisté. Perd des points sur le poids du framework et sur le déploiement sans SSH. |
| C — CodeIgniter 4 | 7,5 / 10 | Le mieux adapté au mutualisé tel qu'il est, et le plus simple. Perd des points sur ce qu'il faut écrire soi-même et sur l'écosystème. |
| B — Symfony API + SPA | 6,5 / 10 | Techniquement excellent, mais la séparation complète n'apporte rien au besoin exprimé et double le travail de maintenance. |

## 5. Recommandation

**Architecture A : Laravel 13, pages Blade, composant Vue 3 pour la frise de planification, MySQL, PHP 8.4.**

Raisons :

1. La difficulté du projet est l'écran de planification, pas le serveur. Il faut donc un serveur qui fournit sans effort tout le reste (comptes, droits, validation, migrations, tests) pour concentrer le travail sur la frise.
2. Les conventions de Laravel limitent la dérive d'architecture entre des sessions de développement espacées, ce qui compte pour un projet mené sur des mois avec Claude Code.
3. Seule la frise a besoin d'une interface riche. Les autres écrans (listes, formulaires de personnes, de machines, d'OF) restent de simples pages serveur, plus rapides à écrire et plus sûres.

Points à accepter avec ce choix :

- Une montée de version majeure à prévoir chaque année (la sécurité de Laravel 13 est assurée jusqu'en mars 2028).
- Node.js nécessaire **sur le poste de développement uniquement**, pour compiler le JavaScript. Rien de plus à installer chez OVH.

### Ce qui tourne où

| | Développement (poste Windows) | Production (OVH) |
|---|---|---|
| PHP 8.4 | Oui (addon WampServer) | Oui (réglage de l'espace client) |
| MySQL | Oui (WampServer, version alignée sur OVH) | Oui (base incluse) |
| Apache | Oui (WampServer) | Oui (fourni) |
| Composer | Oui | Non : le dossier `vendor/` est transféré déjà prêt |
| Node.js, Vite | Oui | Non : seuls les fichiers compilés sont transférés |
| Git | Oui | Selon l'offre |

## 6. Décisions liées, à trancher par l'utilisateur

1. **Stack** : tranché, architecture A validée le 2026-12-21.
2. **Version de PHP** : cible 8.4 en production. Le développement local démarre en 8.3.6 (décision du 2026-12-21, voir `DEV_ENVIRONMENT.md`). Initialement prévue en 8.4 des deux côtés (maintenue par OVH jusqu'au 30/06/2029). Elle impose d'ajouter PHP 8.4 à WampServer et de relever l'hébergement, aujourd'hui en 8.0.
3. **Offre OVH** : rester en Perso ou passer en Pro. Écart d'environ 58 € TTC par an au renouvellement. La Pro apporte le SSH (migrations et déploiement fiables), des ressources garanties et des bases de 2 Go. Recommandation : passer en Pro au plus tard avant la première mise en production ; le développement local peut commencer sans.
4. **Bibliothèque de frise** : tranché le 2026-12-21, frise maison en Vue 3 sans bibliothèque spécialisée (ADR 0009). Outil de test JavaScript : Vitest (ADR 0010).

## 7. Principes techniques déjà retenus, quelle que soit la stack

- Mise à jour de l'écran d'affichage et détection des changements des autres utilisateurs par interrogation périodique du serveur, sans connexion permanente.
- Modifications simultanées gérées par verrouillage optimiste : chaque enregistrement porte un numéro de version ; une modification fondée sur une version périmée est refusée et l'utilisateur est averti. Le détail sera fixé par ADR.

## 8. Dépendances applicatives ajoutées

| Paquet | Contrainte | Date | Justification | Remarques |
|---|---|---|---|---|
| `laravel/fortify` | `^1.45` | 2026-12-21 | Authentification et TOTP (ADR 0004) ; 1.45 corrige deux avis de sécurité (GHSA-72pr-vgpx-x986, GHSA-j2hx-42rj-gx4f) | Entraîne 22 paquets transitifs, dont `laravel/passkeys` et des bibliothèques WebAuthn non utilisées (passkeys désactivées). Tout en PHP pur, compatible OVH. Extensions requises : json, openssl, mbstring, iconv (à confirmer côté OVH). Accepté par l'utilisateur (R11). |
| `innoge/laravel-msgraph-mail` | `^3.0` | 2026-12-23 | Envoi des e-mails par Microsoft Graph (ADR 0013) | Entraîne `spatie/laravel-package-tools` ; compatible OVH : PHP 8.3+, HTTPS sortant |

### Dépendances npm ajoutées au lot C (2026-12-21, session 006)

Rien n'est installé sur OVH : seuls les fichiers compilés par `npm run build` sont déployés. Node.js en local : v24.22.1.

| Paquet | Contrainte (`package.json`) | Section | Justification |
|---|---|---|---|
| `vue` | `^3.5.48` | `dependencies` (embarqué dans le build) | Frise (ADR 0003, ADR 0009) |
| `@vitejs/plugin-vue` | `^6.1.2` | `devDependencies` | Compilation des composants `.vue` par Vite 7 |
| `vitest` | `^5.1.2` | `devDependencies` | Tests JavaScript (ADR 0010) |
| `jsdom` | `^31.3.0` | `devDependencies` | Environnement DOM des tests de composants (ADR 0010) |

`@vue/test-utils` 2.6.0, prévu par l'ADR 0010, a été **installé puis retiré** : il apportait 5 vulnérabilités modérées (`glob`, `minimatch` via `js-beautify` / `editorconfig`), contraires à la condition de l'utilisateur (« `npm audit` sans alerte »). Résultat au commit `39eb8a3` : `npm audit` et `composer audit` sans vulnérabilité.
