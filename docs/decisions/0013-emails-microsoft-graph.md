# 0013 — Envoi des e-mails par Microsoft Graph

- Date : 2026-12-23
- Statut : Acceptée par l'utilisateur le 2026-12-23

## Contexte

L'application envoie trois e-mails : activation de compte, réinitialisation du mot de passe, réinitialisation de la double authentification. Sans eux, aucun compte ne peut être activé. L'expéditeur est `contact@damsteel.fr`, boîte Microsoft 365. Hébergement mutualisé OVHcloud, envoi après la réponse HTTP, sans file de travaux (ADR 0006).

## Problème

Le SMTP Microsoft 365 avec mot de passe d'application, prévu jusqu'ici, n'est pas durable :

- Microsoft désactive par défaut l'authentification basique de SMTP AUTH à partir de fin janvier 2027 ;
- les paramètres de sécurité par défaut d'Entra ID bloquent SMTP AUTH, et il n'est pas question de les désactiver ;
- rien ne confirme que l'hébergement mutualisé peut joindre `smtp.office365.com:587`.

## Solutions envisagées

1. **SMTP avec mot de passe d'application** : aucun code, mais provisoire et peut-être bloqué.
2. **SMTP avec OAuth 2.0** : durable, mais à développer, et toujours dépendant du port 587.
3. **Microsoft Graph, paquet `innoge/laravel-msgraph-mail`** : HTTPS (port 443), jeton d'application.
4. **Microsoft Graph, transport interne** : même principe, code à maintenir par le projet.

## Solution retenue

La solution 3 : paquet `innoge/laravel-msgraph-mail` 3.x, authentification « client credentials », envoi par `POST /users/{MAIL_FROM_ADDRESS}/sendMail`. Mailer `microsoft-graph` dans `config/mail.php`, identifiants dans `config/services.php`, valeurs dans `.env`.

## Raisons du choix

- Ni authentification basique, ni port 587 ; la sécurité par défaut d'Entra ID reste active.
- Paquet compatible Laravel 13 et PHP 8.3+, version 3.0.1 du 2026-12-03, licence MIT, aucun avis de sécurité signalé par Composer. Une seule dépendance ajoutée : `spatie/laravel-package-tools`.
- Code relu avant installation (environ 830 lignes) : il n'appelle que `login.microsoftonline.com` et `graph.microsoft.com`, hors pièces jointes volumineuses, que l'application n'envoie pas.

## Sécurité

- **L'autorisation `Mail.Send` accordée dans Entra ID permet d'envoyer au nom de toutes les boîtes de l'organisation.** Elle ne doit pas y être accordée : le droit est donné dans Exchange Online (RBAC pour applications), limité à la boîte expéditrice (`HOSTING_OVH.md`, étape 2). Les deux systèmes s'additionnent : un consentement resté dans Entra ID annulerait la limite.
- Le secret ne figure que dans le `.env` du serveur et le coffre. `.env.example` ne contient que des variables vides, ce qu'un test vérifie.
- Aucune copie dans « Éléments envoyés » : les messages contiennent des liens d'activation et de réinitialisation.
- **Limite acceptée** : le paquet garde le jeton d'accès (environ une heure) en clair dans le cache, donc dans la table `cache`. Qui lit la base peut envoyer au nom de la boîte autorisée jusqu'à l'expiration du jeton. La limite à une seule boîte contient ce risque.

## Conséquences

- **Le secret expire** : passé l'échéance, plus aucun e-mail ne part, et seul le journal applicatif le signale. Renouvellement à planifier. Le paquet accepte aussi un certificat, piste d'évolution.
- Un envoi refusé n'est pas relancé (ADR 0006) : il est journalisé, sans secret ni jeton. La réponse 202 de Microsoft signifie « accepté », pas « remis ».
- Seule la version HTML est transmise, et le nom d'expéditeur affiché est celui de la boîte : le paquet n'envoie ni la version texte, ni `MAIL_FROM_NAME`.
- Après une modification des droits dans Exchange, compter de 30 minutes à 2 heures avant la prise en compte.
- L'envoi réel n'est pas testé : les tests simulent l'API. À contrôler sur OVH (sortie HTTPS et message reçu).
- Le mailer `smtp` reste dans la configuration de Laravel, non utilisé.

## Sources (consultées le 2026-12-23)

- [Paquet](https://github.com/InnoGE/laravel-msgraph-mail)
- Microsoft : [sendMail](https://learn.microsoft.com/en-us/graph/api/user-sendmail?view=graph-rest-1.0), [jeton d'application](https://learn.microsoft.com/en-us/graph/auth-v2-service), [RBAC pour applications](https://learn.microsoft.com/en-us/exchange/permissions-exo/application-rbac)
