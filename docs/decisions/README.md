# Décisions d'architecture (ADR)

Une décision importante = un fichier `NNNN-titre-court.md`, créé à partir de `0000-modele.md` (commande `/adr`).

Une décision n'est jamais modifiée après acceptation : si elle change, un nouvel ADR la remplace et l'ancien passe au statut « Remplacée par NNNN ».

| N° | Titre | Statut |
|---|---|---|
| 0001 | Mémoire documentaire dans le dépôt | Acceptée |
| 0002 | Commandes personnalisées sous forme de skills | Acceptée |
| 0003 | Stack technique | Acceptée |
| 0004 | Authentification et double authentification | Acceptée |
| 0005 | Configuration MySQL : InnoDB imposé, compte dédié, tests sur MySQL | Acceptée |
| 0006 | Traitements différés et planifiés sans processus persistant | Acceptée |
| 0007 | Modèle d'autorisation | Acceptée |
| 0008 | En-têtes de sécurité HTTP et CSP stricte | Acceptée |
| 0009 | Frise de planification en Vue 3, sans bibliothèque spécialisée | Acceptée |
| 0010 | Outil de test JavaScript : Vitest | Acceptée sous condition (`npm audit` sans vulnérabilité) |
| 0011 | Tests en navigateur : Playwright avec le Chrome installé | Proposée (à confirmer en fin de lot D) |
| 0012 | Lecture des fichiers .xlsx : lecteur interne limité | Acceptée |
| 0013 | Envoi des e-mails par Microsoft Graph | Acceptée |
| 0014 | Ressource humaine liée au compte, état « inactive » déduit | Acceptée |
| 0015 | Suppression d'un compte : suppression réelle ou anonymisation immédiate | Acceptée |
| 0016 | Couleur d'un type d'opération : code hexadécimal, texte calculé | Acceptée |
| 0017 | Export PDF composé sur le serveur avec dompdf | Acceptée |
| 0018 | Entrées de planning RH : tables dédiées, hors des opérations | Acceptée |
