# Hébergement OVHcloud

Référence des contraintes d'hébergement. Toute proposition technique doit être vérifiée contre ce fichier.

Dernière mise à jour : 2026-12-22 (cible de production et mode d'emploi du déploiement). Audit **presque complet** (voir « Inconnu »).

## Confirmé

| Élément | Valeur | Source |
|---|---|---|
| Type | Hébergement web mutualisé | Utilisateur |
| Service | damsteel.fr | Capture « Informations générales » |
| Offre | **PERSO** | Capture |
| Création / renouvellement | 14 juin 2024 / janvier 2027, automatique | Capture |
| Datacentre, cluster, filer | eu-west-gra, cluster129, filer 1570 | Capture |
| PHP | 8.0 global, signalé obsolète, lors de l'audit du 2026-12-21 ; **8.4 annoncé en place le 2026-12-22**, portée (globale ou site seul) à vérifier | Capture, puis utilisateur |
| Espace disque | 13 Mo utilisés sur 100 Go | Capture |
| Bases incluses | 1 créée sur 5 : `damsteiplanif`, **MySQL 8.4**, hôte `damsteiplanif.mysql.db`, port 3306 | Utilisateur (2026-12-22) |
| Site de l'application | `planification.damsteel.fr`, dossier racine `planification/public`, certificat Let's Encrypt automatique | Utilisateur (2026-12-22) |
| Web Cloud Databases | Aucune | Capture |
| CDN | Non | Capture |
| Boost | Indisponible sur cette offre | Capture |
| E-mails | Service actif sur cet hébergement | Capture |
| Utilisateurs FTP | Un seul | Capture « FTP-SSH » |
| SFTP | Disponible mais désactivé | Capture « FTP-SSH » |
| Restauration de fichiers | Proposée par l'espace client | Capture « FTP-SSH » |

## Vérifié dans la documentation OVHcloud (2026-12-21)

- PHP 8.3, 8.4 et 8.5 disponibles sur l'environnement Stable64 ; fin de vie chez OVH le 30/06/2029 pour 8.4 et le 30/06/2030 pour 8.5.
- Renouvellement : Perso 86,26 € TTC/an, Pro 143,86 € TTC/an. La Pro inclut SSH, 1 vCore et 2 Go de RAM, 10 bases de 2 Go.
- Sauvegardes automatiques annoncées pour toutes les offres, conservation jusqu'à 30 jours.

- **SSH à partir de l'offre Pro** ; absent de l'offre Perso (2026-12-22).
- Tâches planifiées : une exécution par heure au mieux, minute ignorée, 60 minutes et 5 Mo de sortie au plus, désactivation après 10 échecs (2026-12-22).
- Sauvegardes : base quotidienne conservée 30 jours, fichiers jusqu'à deux semaines environ ; service non contractuel (2026-12-22).
- PHP-FPM : 165 s d'exécution et 512 Mo de mémoire par défaut ; 30 connexions simultanées par base ; base inaccessible depuis l'extérieur d'OVH (2026-12-22).

## Probable, à confirmer

- Taille maximale de 1 Go par base incluse (grille tarifaire de l'offre Perso).

## Inconnu

- Autres sites déclarés dans « Mes sites » et leurs dossiers racines
- Extensions PHP `zip` et `xmlreader`, `upload_max_filesize` et `post_max_size` : nécessaires à l'import Altior (ADR 0012, 2 Mo au moins), à relever avant la mise en production
- Connexion HTTPS sortante vers `login.microsoftonline.com` et `graph.microsoft.com` depuis PHP (ADR 0013), à constater par l'e-mail de test (étape 9)
- Adresse IP et protocole HTTPS vus par PHP derrière la passerelle (`TECHNICAL_DEBT.md` DT-002)

## Conséquences

- PHP 8.0 ne reçoit plus de correctifs de sécurité : vérifier qu'aucun site n'y reste. Cible : PHP 8.4, à reproduire sous WampServer avant la mise en production.
- Sans SSH, aucune commande ne peut être exécutée sur le serveur : dépendances et build préparés en local, puis transférés ; migrations de base à déclencher autrement qu'en ligne de commande serveur.
- Aucun processus persistant : pas de serveur applicatif permanent, de worker ni de WebSocket.
- Tâches planifiées uniquement via le planificateur de l'espace client.
- Ressources partagées, sans option Boost : la charge attendue (nombre d'utilisateurs simultanés) doit être estimée en phase 1.
- Le service porte aussi la messagerie du domaine : ne rien modifier côté e-mails ni DNS dans le cadre de ce projet.

## Décision ouverte

Rester sur l'offre Perso ou passer à l'offre Pro pour obtenir le SSH : à trancher par l'utilisateur au déploiement (coût supplémentaire). **Recommandation : Pro.** Les deux chemins sont décrits ci-dessous.

## Déploiement en production

**Statut : procédure rédigée le 2026-12-22. L'application est en production depuis le 2026-12-23 (`PROJECT_STATUS.md`), mais la méthode réellement suivie n'est pas consignée : cette procédure n'est donc pas confirmée.** Essayés sur le poste, dans une copie jetable : la préparation (étape 1), le script de migration (étape 4, sur une base SQLite vide) et le refus de `MAIL_SCHEME=tls`. Tout le reste vient de la documentation OVHcloud ou du code et reste à constater sur place.

Aucun déploiement sans accord explicite de l'utilisateur (`DEPLOYMENT.md`). **Aucun secret dans ce fichier** : `<…>` signale une valeur à remplir sur le serveur uniquement.

### Valeurs de référence

| Élément | Valeur |
|---|---|
| Adresse | `https://planification.damsteel.fr` |
| Dossier de l'application | `/home/damstei/planification/` (vu en SFTP : `planification/`) |
| Dossier racine du site (« Mes sites ») | `planification/public` |
| Base MySQL 8.4 | hôte `damsteiplanif.mysql.db`, port `3306`, base `damsteiplanif`, utilisateur `damsteiplanif` |
| PHP | 8.4, environnement `stable64` |
| Certificat | Let's Encrypt, automatique |
| Secrets (coffre) | mot de passe MySQL, `APP_KEY`, secret Microsoft Graph et sa date d'expiration, jeton d'installation, accès SFTP/SSH |

### Points à régler avant de commencer

1. **E-mails par Microsoft Graph** (ADR 0013) : inscrire l'application dans Entra ID et limiter son droit d'envoi à la boîte expéditrice (étape 2). À faire la veille : la prise en compte peut demander 2 heures. Sans e-mail, ni activation de compte ni mot de passe oublié.
2. **HTTPS sortant.** PHP doit pouvoir joindre `login.microsoftonline.com` et `graph.microsoft.com` (port 443). Non confirmé sur OVH : l'e-mail de test (étape 9) le prouvera.
3. **Offre : la Pro est recommandée** (143,86 € au lieu de 86,26 € TTC/an, soit 57,60 € de plus ; tarifs relevés le 2026-12-21). SSH permet de migrer au bon moment avec un retour immédiat, et de lancer `app:reset-two-factor` si un super administrateur perd son téléphone et ses codes. Décision de l'utilisateur.
4. **Code.** Fusionner `feat/import-altior` dans `main` après les recettes, relancer toute la suite sous PHP 8.4, puis poser un tag (`v0.1.0`). On déploie un tag, jamais une branche de travail.
5. **Redirection HTTPS** : ajoutée au dépôt le 2026-12-23, à contrôler sur OVH (étape 8).
6. **Isolation.** Dans « Mes sites », vérifier qu'aucun autre site n'a pour dossier racine un parent de `planification/` : il exposerait `.env` par un autre nom de domaine.
7. **PHP global.** Il était en 8.0 lors de l'audit : vérifier qu'il est bien en 8.4 et que les autres sites le supportent. À défaut, un `.ovhconfig` dans le dossier racine d'un site change la version de PHP de ce seul site, pas l'environnement d'exécution.
8. **SFTP** : l'activer dans l'onglet « FTP-SSH ». Ne jamais envoyer `.env` en FTP simple, non chiffré.

### Étape 1 : préparer la version en local

Dans une **copie propre**, jamais dans le dossier de travail : `--no-dev` y retirerait les outils de test, et le `.env` de développement risquerait de partir avec l'envoi. En Git Bash :

```bash
cd /c/Projets/planification-production
mkdir -p /c/Livraisons/v0.1.0
git archive v0.1.0 | tar -x -C /c/Livraisons/v0.1.0
cd /c/Livraisons/v0.1.0

composer install --no-dev --optimize-autoloader
npm ci
npm run build
rm -rf node_modules tests docs .claude
```

Contrôles : `public/build/manifest.json` et `vendor/autoload.php` existent ; **ni `.env`, ni `public/hot`**. Ne pas lancer `config:cache` ici : le cache contiendrait les chemins Windows et les valeurs du poste. Compter environ 8 200 fichiers et 52 Mo pour `vendor/`.

### Étape 2 : écrire le `.env` de production

Il se place dans `planification/.env`, **à côté de `public/`, jamais dedans**, et n'est jamais commité (`.gitignore` l'exclut). Générer les secrets sur le poste et les ranger aussitôt dans le coffre :

```bash
php artisan key:generate --show                       # APP_KEY neuve, n'écrit aucun fichier
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"     # INSTALLATION_TOKEN (sans SSH seulement)
```

```dotenv
APP_NAME="Planification de production"
APP_ENV=production
APP_KEY=<clé neuve, distincte de celle de développement>
APP_DEBUG=false
APP_URL=https://planification.damsteel.fr

APP_LOCALE=fr
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=UTC
APP_DISPLAY_TIMEZONE=Europe/Paris
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning
LOG_DEPRECATIONS_CHANNEL=null

DB_CONNECTION=mysql
DB_HOST=damsteiplanif.mysql.db
DB_PORT=3306
DB_DATABASE=damsteiplanif
DB_USERNAME=damsteiplanif
DB_PASSWORD='<mot de passe MySQL>'

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
AUTH_PASSWORD_TIMEOUT=2592000

# Vide avec SSH ; sinon 32 caractères au moins, à vider après usage.
INSTALLATION_TOKEN=<jeton, sans SSH uniquement>

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=database

MAIL_MAILER=microsoft-graph
MS_GRAPH_TENANT_ID=<ID de l'annuaire>
MS_GRAPH_CLIENT_ID=<ID de l'application>
MS_GRAPH_CLIENT_SECRET='<valeur du secret>'
MAIL_FROM_ADDRESS="contact@damsteel.fr"
MAIL_FROM_NAME="${APP_NAME}"
```

- Garder les guillemets simples autour des mots de passe (`#`, `$`, espace). Un mot de passe contenant une apostrophe est à régénérer.
- **Ne plus changer `APP_KEY` ensuite** : elle chiffre les secrets TOTP. Perdue, elle oblige à réinitialiser la double authentification de tous les comptes.

**E-mails, côté Microsoft 365** (ADR 0013 ; jamais exécuté, écrit d'après la documentation Microsoft) :

1. Entra ID > Inscriptions d'applications : créer « Planification production - e-mails », un seul locataire, sans URI de redirection. Relever l'ID de l'annuaire et l'ID de l'application.
2. Certificats et secrets : créer un secret. Copier sa **valeur** (affichée une seule fois, à ne pas confondre avec son ID) dans le coffre et dans le `.env` du serveur. Mettre un rappel un mois avant l'expiration.
3. **Ne pas accorder `Mail.Send` dans « API autorisées »** : ce droit vaudrait pour toutes les boîtes de l'organisation, et s'ajouterait à la limite ci-dessous.
4. Entra ID > Applications d'entreprise : relever l'**ID d'objet** de l'application. Celui de la page « Inscriptions d'applications » est différent et ne convient pas.
5. Accorder l'envoi sur la seule boîte expéditrice, dans Exchange Online PowerShell (membre du groupe de rôles « Organization Management ») :

```powershell
Connect-ExchangeOnline
New-ServicePrincipal -AppId <ID de l'application> -ObjectId <ID d'objet> -DisplayName "Planification production"

# Doit renvoyer une seule boîte avant de continuer.
Get-Recipient -Filter "EmailAddresses -eq 'contact@damsteel.fr'"

New-ManagementScope -Name "Planification - boite expeditrice" -RecipientRestrictionFilter "EmailAddresses -eq 'contact@damsteel.fr'"
New-ManagementRoleAssignment -Name "Planification - envoi" -Role "Application Mail.Send" -App <ID de l'application> -CustomResourceScope "Planification - boite expeditrice"

# InScope : True attendu pour la première, False pour la seconde.
Test-ServicePrincipalAuthorization -Identity <ID de l'application> -Resource contact@damsteel.fr
Test-ServicePrincipalAuthorization -Identity <ID de l'application> -Resource <une autre boîte>
```

La commande de test ne voit pas les droits accordés dans Entra ID : contrôler aussi que « API autorisées » ne contient pas `Mail.Send`. Prise en compte par l'API : de 30 minutes à 2 heures.

**Renouveler le secret** : en créer un second, remplacer `MS_GRAPH_CLIENT_SECRET` dans le `.env` du serveur, vérifier un envoi, puis supprimer l'ancien. Si `config:cache` est utilisé, le relancer.

### Étape 3 : déposer le code

**Méthode retenue pour les deux offres : préparer en local, envoyer dans un dossier voisin, puis basculer par renommage.** Le site ne sert jamais une version à moitié copiée et l'ancienne reste disponible.

1. Envoyer `C:\Livraisons\v0.1.0` vers `planification_new/`, en SFTP (port 22). Avec SSH, envoyer une archive `tar.gz` par `scp` et l'extraire sur place : bien plus rapide que 8 000 fichiers.
2. Y placer le `.env` : nouveau la première fois, copie de celui en service ensuite.
3. Mettre l'application en maintenance si une version est en service (étape 4), puis renommer `planification` en `planification_old` et `planification_new` en `planification`. La première fois, regarder ce que contient le dossier créé par OVH avant de l'écarter.
4. Lancer les migrations (étape 4), contrôler (étape 9), puis supprimer `planification_old` après quelques jours : il contient un `.env`.

Les sessions et le cache sont en base. Seuls les journaux (`storage/logs/`) restent dans l'ancien dossier : les copier s'ils sont utiles.

| Autre méthode | Avis |
|---|---|
| **Avec SSH (Pro)** : `git clone`/`git pull`, `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build` sur le serveur | Possible seulement après essai. OVHcloud indique que le trafic sortant est bloqué en SSH, et Node.js ne figure pas dans l'environnement `stable64` : téléchargements et build risquent d'échouer. Le dépôt privé demanderait aussi une clé de déploiement en lecture seule |
| **Intégration Git d'OVHcloud** (disponible sans SSH, GitHub uniquement) | **À écarter.** Elle déploie dans le dossier racine du site, qui doit être vide : le dépôt entier arriverait dans `planification/public`, donc exposé sur le web, sans `vendor/` ni `public/build/` (non versionnés) |

### Étape 4 : migrer la base

> **À chaque déploiement, sans exception, les migrations se lancent juste après le dépôt du code.** Un code plus récent que la base provoque des erreurs 500 : c'est arrivé en développement le 2026-12-22.

Ordre d'une mise à jour : maintenance → **sauvegarde de la base** (étape 10) → bascule du code → migrations → contrôle → fin de maintenance.

**Avec SSH** (`php` peut désigner une autre version : donner le chemin complet, à vérifier sur place) :

```bash
cd ~/planification
/usr/local/php8.4/bin/php artisan down
# sauvegarde, puis bascule du code (étape 3), puis :
/usr/local/php8.4/bin/php artisan migrate --force
/usr/local/php8.4/bin/php artisan migrate:status
/usr/local/php8.4/bin/php artisan up
```

`artisan down` pose ses fichiers dans le dossier en service : après la bascule, le relancer dans le nouveau dossier avant de migrer.

**Sans SSH.** La base n'accepte aucune connexion extérieure à OVH : impossible de migrer depuis le poste.

| Méthode | Risques | Avis |
|---|---|---|
| **Tâche planifiée OVH à usage unique**, script hors de `public/` | Aucun accès web. Attente jusqu'à une heure ; script à retirer ensuite | **Recommandée** |
| Import SQL (phpMyAdmin ou espace client) | Aucun code exécuté, mais écarts possibles entre le schéma importé et la table `migrations` ; à chaque mise à jour, écrire le SQL à la main. La case « Vider la base » efface tout | Repli, pour la base vide du premier déploiement seulement |
| Page web protégée, puis supprimée | Commande d'administration exposée sur Internet, jeton pouvant finir dans les journaux, interruption par le délai web (165 s), oubli de suppression | **Déconseillée** ; non développée |

Méthode recommandée : créer sur le serveur `planification/cron/migrer-une-fois.php` (ne pas le commiter) :

```php
<?php

use Illuminate\Foundation\Application;
use Symfony\Component\Console\Input\ArgvInput;

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

exit($app->handleCommand(new ArgvInput(['artisan', 'migrate', '--force'])));
```

1. Onglet « Cron » : commande `planification/cron/migrer-une-fois.php`, langage PHP 8.4, fréquence horaire.
2. Après l'heure suivante, lire le journal « CRON » de l'hébergement : chaque migration en `DONE`, code de sortie 0. Une seconde exécution est sans effet (« Nothing to migrate »).
3. **Supprimer la tâche, puis le fichier.**

Maintenance sans SSH : lancer `php artisan down` dans la copie locale, envoyer les deux fichiers créés, `storage/framework/down` et `storage/framework/maintenance.php`, avec la nouvelle version ; les supprimer du serveur pour rouvrir. Les déposer aussi dans la version en service avant la sauvegarde.

Import SQL, en repli : partir d'une base locale **neuve et vide**, migrée puis exportée, table `migrations` comprise. **Jamais un export de `planification_dev`**, qui contient des comptes et des données.

Interdits en production : `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`, et `APP_ENV=local`, qui autoriserait les jeux de données de démonstration.

### Étape 5 : créer le premier super administrateur

- **Avec SSH** : `php artisan app:create-super-admin`. Saisie interactive, mot de passe masqué. Laisser `INSTALLATION_TOKEN` vide.
- **Sans SSH** : ouvrir `https://planification.damsteel.fr/installation` et saisir le jeton **dans le formulaire**, jamais dans l'adresse. La page répond 404 si le jeton est vide ou trop court, ou dès qu'un super administrateur existe. **Vider ensuite `INSTALLATION_TOKEN`** et vérifier la 404.

Dans les deux cas : activer le TOTP, ranger les codes de secours dans le coffre, puis créer aussitôt un **second super administrateur**. Sans SSH, c'est le recours normal en cas de téléphone perdu.

### Étape 6 : caches et permissions

- `storage/` (avec ses sous-dossiers) et `bootstrap/cache/` doivent être accessibles en écriture par PHP. PHP s'exécutant normalement avec l'utilisateur de l'hébergement, les droits par défaut devraient suffire. **Jamais de 777.** Restreindre `.env` au propriétaire (600) et vérifier que l'application répond toujours.
- **Avec SSH**, à chaque déploiement et après **toute** modification de `.env` :

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

- **Attention** : une fois `config:cache` lancé, `.env` n'est plus relu. Vider `INSTALLATION_TOKEN` sans relancer la commande resterait sans effet. `bootstrap/cache/config.php` contient alors les secrets en clair : ne pas le copier.
- **Sans SSH** : aucun de ces caches. L'application fonctionne sans, un peu plus lentement ; les vues se compilent à la demande.

### Étape 7 : tâche planifiée

Onglet « Cron » : commande `planification/cron/daily.php`, langage **PHP 8.4**, fréquence avancée `0 3 * * *`, e-mail de rapport renseigné.

- **Ne pas utiliser `schedule:run`** : aucune tâche n'est déclarée dans le planificateur Laravel, il ne ferait rien, et OVH limite les tâches à une exécution par heure à une minute non garantie (ADR 0006).
- `cron/daily.php` purge le journal d'audit (12 mois), anonymise les comptes désactivés (et supprime leurs entrées RH) et supprime les jetons expirés.
- **Purge des entrées RH, non activée** (LK12) : `app:purge-hr-entries` ne tourne pas tant que la durée n'est pas validée. Pour l'activer : régler `HR_ENTRIES_RETENTION_MONTHS` dans le `.env` du serveur (18 par défaut), sauvegarder la base, contrôler la durée affichée et la liste avec `php artisan app:purge-hr-entries --dry-run` (une durée trop courte mais valide, 1 au lieu de 18, est appliquée sans confirmation), puis ajouter `['app:purge-hr-entries', []]` à `DailyMaintenanceCommand::tasks()` et adapter le test qui vérifie son absence. Suppression définitive : seule une sauvegarde permet de revenir en arrière.
- Limites OVH : 60 minutes, 5 Mo de sortie, désactivation automatique **après 10 échecs**, et rapport envoyé seulement à ce moment. Contrôler le journal « CRON » le lendemain, puis chaque mois.

### Étape 8 : HTTPS

1. « Mes sites » : SSL actif pour `planification.damsteel.fr`. Contrôler dans le navigateur le nom, l'émetteur et l'échéance.
2. Redirection HTTP vers HTTPS : **en place** en tête de `public/.htaccess` depuis le 2026-12-23. Test du port 80 (documentation OVHcloud), limité à `planification.damsteel.fr` ; aucune redirection si la connexion est déjà annoncée en HTTPS, pour éviter une boucle. Essayée sous Apache 2.4 en local, **pas sur OVH**. Une 301 reste en cache dans les navigateurs : contrôler d'abord avec `curl -I http://planification.damsteel.fr/login` (301) puis `curl -I https://planification.damsteel.fr/login` (200). En cas de boucle, retirer le premier bloc du fichier. Elle ne traite pas les autres noms d'hôte (constat I5).
3. Détection du HTTPS par Laravel : proxys de confiance configurés dans `bootstrap/app.php`, pour le protocole seulement. `X-Forwarded-Proto` a été signalé faux sur OVHcloud (forum, 2017-2018) : `NormalizeForwardedProto` le corrige d'après la variable `HTTPS` ou `X-Forwarded-Port`. Contrôle : l'en-tête `Strict-Transport-Security` est présent sur la réponse HTTPS.
4. **Adresse IP** : `X-Forwarded-For` n'est volontairement pas cru, un client pourrait le forger. Contrôler dans le journal d'audit que l'adresse d'une connexion est celle du visiteur. Si c'est celle de la passerelle, les limites de tentatives sont communes à tous : à corriger avant l'ouverture (`TECHNICAL_DEBT.md` DT-002).

### Étape 9 : recette de production

| # | Contrôle | Attendu |
|---|---|---|
| 1 | `https://planification.damsteel.fr/login` | Page de connexion, avec ses styles |
| 2 | `http://planification.damsteel.fr` | Redirection vers HTTPS |
| 3 | Super administrateur créé, puis `/installation` | 404 |
| 4 | Connexion avec mot de passe et TOTP | Arrivée sur la frise |
| 5 | **E-mail réel** : créer le second super administrateur, ou « Mot de passe oublié » | Message **reçu**, hors indésirables, lien en `https://planification.damsteel.fr`. Sinon, lire `storage/logs/` : 401 = identifiant ou secret, 403 = droit sur la boîte (ou délai de prise en compte), délai dépassé = sortie HTTPS bloquée |
| 6 | `/.env`, `/.git/config`, `/composer.json`, `/storage/logs/laravel.log`, `/vendor/autoload.php` | Jamais le contenu du fichier : 404 ou 403 |
| 7 | `https://damsteel.fr/planification/.env` et `https://www.damsteel.fr/planification/.env` | 404 ou 403. **Si le fichier s'affiche : couper le site et renouveler tous les secrets** |
| 8 | Une adresse inexistante | 404 sobre, sans trace ni détail de debug |
| 9 | En-têtes de `/login` | CSP, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS ; pas de `X-Powered-By` ; cookie de session `Secure` et `HttpOnly` |
| 10 | Extensions et limites PHP | `zip`, `xmlreader`, `pdo_mysql`, `mbstring`, `openssl`, `iconv` ; envoi de 2 Mo au moins |
| 11 | Adresse IP dans le journal d'audit, depuis deux connexions Internet | Deux adresses différentes ; sinon la limite par IP bloquerait tout le monde |
| 12 | Import d'un export Altior réel : aperçu, import, réimport | Nombres exacts, puis tout « inchangé » (`specifications/003-recette.md`) |
| 13 | Mesure C-43 en HTTP réel, connecté | Ouverture 2 s, navigation et actualisation 1 s, recherche 0,2 s par caractère |
| 14 | Tâche planifiée, le lendemain | Journal « CRON », code de sortie 0 |
| 15 | Restauration d'une sauvegarde | Réussie (étape 10) |

```bash
curl -sI https://planification.damsteel.fr/login
for u in .env .git/config composer.json storage/logs/laravel.log vendor/autoload.php; do
  curl -s -o /dev/null -w "%{http_code}  $u\n" "https://planification.damsteel.fr/$u"
done
curl -s -o /dev/null -w "%{http_code}\n" https://damsteel.fr/planification/.env
```

- **Contrôle 10** : consulter la page OVHcloud des informations techniques, ou un script `phpinfo()` au nom imprévisible, supprimé dans la foulée.
- **Contrôle 13** : relever les temps dans les outils de développement du navigateur, cache vidé puis non, dix répétitions, médiane et maximum, et les reporter dans `TESTING.md`. Le jeu de volume est bloqué en production, à raison : la mesure portera sur les OF réels, pas sur les 80 OF ouverts du volume maximal. L'écrire dans le résultat.
- Mesurer aussi le temps de « Mot de passe oublié » pour une adresse connue et une inconnue (DT-002).

### Étape 10 : sauvegardes et retour arrière

**Sauvegardes OVHcloud**, non contractuelles selon l'hébergeur, donc à compléter :

- base : tous les jours, conservée 30 jours, restaurable depuis l'espace client ;
- fichiers : cinq points de restauration, le plus ancien à deux semaines environ. La restauration depuis l'espace client **remplace tout l'hébergement, donc aussi les autres sites** : pour récupérer quelques fichiers, passer par l'accès en lecture seule à la sauvegarde.

**Sauvegardes à faire** : « Créer une sauvegarde » de la base avant chaque déploiement, et un export téléchargé chaque mois. L'export contient des données personnelles : le conserver chiffré, jamais dans le dépôt.

**Test de restauration**, avant l'ouverture puis chaque année : importer une sauvegarde dans une **seconde base OVH** (jamais dans `damsteiplanif`), comparer le nombre de comptes, d'OF et d'opérations, puis supprimer cette base. Noter la date et le résultat.

**Coffre** : `APP_KEY`, mots de passe MySQL et SFTP/SSH, secret Microsoft Graph, codes de secours TOTP. Une sauvegarde de la base sans l'`APP_KEY` correspondante ne permet pas de relire les secrets TOTP.

**Retour arrière** :

1. Mettre en maintenance.
2. Sans migration dans la version fautive : échanger les dossiers `planification` et `planification_old`.
3. Avec migration : restaurer **aussi** la base sauvegardée avant le déploiement. Les saisies faites depuis sont perdues : décision de l'utilisateur. Ne pas compter sur `migrate:rollback`, qui peut supprimer des colonnes et leurs données.
4. Contrôler la connexion et la frise, rouvrir, consigner l'incident dans `KNOWN_ISSUES.md`.

### Sources (consultées le 2026-12-22)

- OVHcloud : [tâches CRON](https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/cron-tasks), [SSH](https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/ssh-on-webhosting), [Git](https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/git-integration-webhosting), [`.ovhconfig` et PHP](https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/configure-your-web-hosting), [spécificités techniques](https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/hosting-technical-specificities), [HTTPS](https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/ssl-activate-https-website), [restauration des fichiers](https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/ftp-save-and-backup), [sauvegarde de la base](https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/sql-database-export)
- Microsoft : [rappel SMTP AUTH du 16/12/2026](https://techcommunity.microsoft.com/blog/exchange/reminder-smtp-auth-basic-authentication-will-be-disabled-by-default-soon/4583078) ; pour Microsoft Graph, voir les sources de l'ADR 0013
