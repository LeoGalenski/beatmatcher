# BeatMatcher

BeatMatcher est une application web de mise en relation entre des organisateurs
d'événements et des DJ, réalisée dans le cadre d'un projet DWWM.
Un même compte peut organiser des événements et disposer d'un profil DJ.

## Fonctionnalités

- Inscription, connexion et modification des informations du compte.
- Création et gestion d'événements ; création et modification d'un profil DJ.
- Recherche d'événements et de DJ avec des filtres, notamment par genres musicaux.
- Invitations envoyées par les organisateurs et candidatures envoyées par les DJ.
- Acceptation, refus et annulation des demandes, avec conservation de leurs états.
- Espaces organisateur et DJ, notifications internes et statistiques de recherche.
- Interface adaptée aux écrans d'ordinateur, de tablette et de téléphone.

## Stack technique

- **Symfony 7.4 / PHP** : routes, formulaires, sécurité et traitements métier.
- **Twig, HTML, CSS et JavaScript** : affichage et interactions de l'interface.
- **Doctrine ORM / MariaDB** : utilisateurs, profils DJ, événements, genres et demandes.
- **Doctrine ODM / MongoDB** : compteurs cumulés des recherches.
- **Composer** : dépendances PHP installées à partir de `composer.lock`.
- **PHPUnit** : tests de l'application.

Les ressources front utilisent AssetMapper et Importmap : cette installation
ne nécessite pas de lancer `npm install`.

## Installation locale sans Docker

### Prérequis

- Git, Composer et Symfony CLI pour la commande de démarrage ci-dessous.
- PHP **8.3 ou supérieur** pour les dépendances de développement du verrouillage
  actuel, dont PHPUnit 12.
- Extensions PHP nécessaires aux dépendances, notamment `ctype`, `iconv`, `xml`,
  `dom`, `xmlwriter` et `mongodb`, ainsi que `pdo_mysql` pour MariaDB.
  L'extension `mongodb` doit être en version 2.x, au moins 2.1 avec le verrouillage actuel.
- Un serveur MariaDB démarré et un compte autorisé à accéder à la base du projet.
- Un serveur MongoDB accessible pour les statistiques de recherche.
  La configuration Docker du dépôt prévoit MariaDB 11.8 et MongoDB 7.0.

Composer installe les bibliothèques PHP, **pas les serveurs MariaDB/MongoDB ni
les extensions PHP**. La commande `mariadb` ouvre un client SQL : elle ne démarre
pas le serveur. Le démarrage du service dépend de son installation sur la machine.

### 1. Récupérer le projet et configurer les connexions

```bash
git clone https://github.com/LeoGalenski/beatmatcher.git
cd beatmatcher
cp .env .env.local
```

Sous PowerShell, remplacer la dernière commande par `Copy-Item .env .env.local`.
Modifier `.env.local`, ignoré par Git, sans publier les identifiants :

```dotenv
APP_ENV=dev
APP_SECRET=SECRET_A_REMPLACER
DATABASE_URL="mysql://beatmatcher:PASSWORD_A_REMPLACER@127.0.0.1:3306/beatmatcher?serverVersion=11.8.6-MariaDB&charset=utf8mb4"
MONGODB_URI="mongodb://127.0.0.1:27017"
MONGODB_DB=beatmatcher
```

Adapter les identifiants, les ports et `serverVersion` à l'installation réelle.
Les caractères réservés d'un mot de passe doivent être encodés dans l'URL.
Générer un secret avec `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`.
En développement, `.env.dev` fournit déjà un `APP_SECRET` : pour le remplacer,
mettre la valeur personnalisée dans `.env.dev.local`, chargé après `.env.local`.
Si MongoDB utilise une authentification, renseigner ses identifiants et la base
d'authentification dans `MONGODB_URI`.

Le port **27017** est celui du serveur MongoDB par défaut. Avec le mappage
`27018:27017`, une application lancée sur l'ordinateur utilise **27018**, alors
qu'une application dans le même réseau Compose utilise `mongodb:27017`.

### 2. Installer les dépendances

```bash
composer install
composer check-platform-reqs
```

`install` reprend les versions de `composer.lock` : ne pas le remplacer par
`composer update` pour simplement récupérer le projet. `php -m` permet de
vérifier les extensions chargées par le PHP du terminal.

### 3. Préparer les bases

Ouvrir un client MariaDB avec un compte administrateur autorisé, par exemple
`mariadb --user=root --password`. Pour une nouvelle installation, exécuter :

```sql
CREATE DATABASE IF NOT EXISTS beatmatcher CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'beatmatcher'@'localhost' IDENTIFIED BY 'PASSWORD_A_REMPLACER';
GRANT ALL PRIVILEGES ON beatmatcher.* TO 'beatmatcher'@'localhost';
```

Utiliser le même mot de passe que dans `DATABASE_URL`. Si ce compte existe déjà,
conserver ses identifiants réels : `IF NOT EXISTS` ne change pas son mot de passe.
Puis, depuis le dossier du projet :

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:mongodb:schema:update --no-interaction
```

Les migrations créent et font évoluer les tables MariaDB ; elles insèrent aussi
le catalogue des genres musicaux. La seconde commande prépare les index MongoDB
déclarés par les documents ODM. Elle nécessite un serveur MongoDB accessible.
Le document de compteurs est créé lors de la première recherche valide.

### 4. Démarrer l'application

```bash
symfony server:start
```

Ouvrir l'adresse indiquée par Symfony CLI. `symfony server:stop` arrête le serveur.
Après un prochain `git pull`, relancer `composer install` et appliquer les
migrations en attente. Git ne transfère pas les données des bases ni `.env.local`.

## Données de démonstration

Sur une base réservée au développement ou à la démonstration :

```bash
php bin/console doctrine:fixtures:load --no-interaction
```

**Attention : cette commande purge les données MariaDB existantes.** Ne pas
l'exécuter sur une base contenant des comptes ou événements à conserver.
Les fixtures recréent aussi les genres : leurs identifiants doivent rester
cohérents avec les compteurs MongoDB, qui ne sont pas purgés par cette commande.

Comptes de démonstration : `organizer@example.com` et `dj@example.com`.
Mot de passe commun : `Beatmatcher2026!`. Ces identifiants ne doivent pas être
utilisés pour un environnement public.

## Parcours métier et espaces personnels

`/dashboard` présente les événements de l'organisateur, ses propositions envoyées
et les candidatures reçues. `/dashboard/dj` présente le profil DJ, ses candidatures
envoyées et les invitations reçues. Les aperçus affichent au maximum trois éléments
en cours ; les liens « Tous/Toutes… » ouvrent les listes complètes et leurs historiques.

Une demande relie un événement et un profil DJ. Sa direction distingue une
**invitation** de l'organisateur (`proposal`) d'une **candidature** du DJ (`application`).

- `pending` : demande en attente de réponse.
- `accepted` : le destinataire accepte ; l'événement devient `booked`, le DJ est
  associé et les autres demandes en attente pour cet événement sont refusées.
- `refused` : le destinataire refuse la demande.
- `cancelled` : l'émetteur annule sa demande encore en attente, sans supprimer sa ligne.

Les réponses et annulations vérifient les droits sur la demande et le jeton CSRF.
Une demande en attente bloque une nouvelle démarche pour le même couple DJ/événement,
même dans l'autre sens. Après annulation, une nouvelle démarche est possible si
aucune autre demande ne la bloque. Une demande acceptée ne peut pas être annulée.

Le masquage manuel des événements a été supprimé. La liste publique affiche les
événements à venir, au statut `available`, sans DJ attribué. Supprimer un événement
supprime aussi ses demandes en cascade : ce n'est pas un archivage.

## Notifications internes

La page `/notifications`, accessible après connexion, rassemble :

- les candidatures en attente reçues sur les événements de l'organisateur ;
- les invitations en attente reçues par son profil DJ, s'il en possède un.

Ces notifications sont calculées depuis les demandes dans MariaDB : il n'existe
pas de table de notifications séparée. Elles concernent seulement les événements
à venir, disponibles et sans DJ retenu.

`NotificationExtension` fournit à Twig la fonction `pending_notification_count()`.
Elle calcule le nombre affiché près de la cloche ; en petit écran, le menu affiche
le libellé « Notifications ». Le badge n'apparaît que si le compteur est supérieur à zéro.
`NotificationsController` récupère les mêmes catégories de demandes pour la page dédiée.

**Consulter la page ne marque pas les demandes comme lues.** Elles sortent du
compteur lorsqu'elles sont acceptées, refusées ou annulées, ou lorsque l'événement
est réservé ou passé. Ce système signale des actions à traiter, pas un historique
de chaque changement d'état. Les réponses restent consultables dans les listes
de demandes. Il n'y a actuellement ni notification en temps réel ni envoi d'email.

## Statistiques

Chaque recherche soumise et valide met à jour le même document MongoDB :
collection `analytics_counters`, identifiant `searches`. Ce n'est pas un fichier
JSON créé à chaque recherche ni un historique individuel.

L'opérateur `$inc` ajoute 1 au total DJ ou événement, à chaque genre sélectionné
pour cette cible, et aux types sélectionnés pour une recherche d'événements.
Une recherche répétée ou sans résultat compte aussi. Une sélection répétée dans
la même recherche ne compte qu'une fois ; la somme des sélections peut donc
dépasser le nombre de recherches.

La page publique `/stats` affiche les compteurs par genre et par type, ainsi que
les nombres actuels d'utilisateurs, de profils DJ, d'événements disponibles et
de demandes `pending`, lus dans MariaDB. Ce dernier total n'est pas le compteur
de notifications d'un utilisateur : il ne filtre pas la date de l'événement.
Consulter `/stats` n'ajoute aucune recherche.

```bash
php bin/console app:analytics:summary
```

La commande lit MongoDB et le catalogue des genres MariaDB. Aucune ville, identité
d'utilisateur, date de recherche ou quantité de résultats n'est conservée dans
les compteurs ; ils ne permettent pas une analyse par période. L'ancienne
collection `analytics_events` n'est plus utilisée ni alimentée.

Une panne MongoDB n'empêche pas les recherches MariaDB de fonctionner : l'échec
d'écriture est journalisé. Les statistiques de recherche indisponibles sont
signalées comme telles, pas affichées artificiellement à zéro.

## Tests

Avec les dépendances de développement et l'extension `pdo_sqlite` :

```bash
php bin/phpunit
```

Les tests des parcours web préparent des bases SQLite temporaires, sans utiliser
les comptes MariaDB locaux. Ils vérifient notamment les autorisations, les demandes,
leurs changements d'état et les espaces personnels. Leur réussite ne remplace
pas la vérification de la connexion aux vrais serveurs de bases.

## Configuration Docker préparée

Le dépôt contient un `Dockerfile` PHP 8.3/Apache, `compose.yaml` pour l'application,
MariaDB et MongoDB, et un exemple de configuration. **La pile complète et la mise
en ligne restent à valider** : cette procédure n'est pas une preuve de déploiement.

```bash
cp .env.docker.example .env.docker
# Remplacer les valeurs replace-with-... dans .env.docker avant de continuer.
docker compose --env-file .env.docker up --build -d
```

Sous PowerShell, utiliser `Copy-Item .env.docker.example .env.docker`.
L'adresse prévue par défaut est <http://localhost:8080>. Le démarrage attend les
services de bases, puis applique les migrations et prépare les index MongoDB
lorsque `RUN_MIGRATIONS=1`.

La cible `app_prod` n'installe pas les dépendances de développement. Pour les
fixtures, choisir `DOCKER_TARGET=app_dev`, `APP_ENV=dev` et `APP_DEBUG=1` dans
`.env.docker`, reconstruire puis lancer :

```bash
docker compose --env-file .env.docker exec app php bin/console doctrine:fixtures:load --no-interaction
```

Cette commande conserve le même risque de purge décrit plus haut.

```bash
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker logs -f app
docker compose --env-file .env.docker down
```

Les volumes conservent les données après `down`. **`down -v` supprime les volumes
et leurs données.** Pour un hébergement public, prévoir notamment HTTPS, des
secrets adaptés et des sauvegardes. Ne pas charger `compose.override.yaml`, qui
expose les ports des bases sur l'hôte pour le développement : utiliser explicitement
`-f compose.yaml`.

## Organisation du dépôt et limites

- `src/Controller/` : routes et coordination des traitements.
- `src/Entity/` et `src/Repository/` : modèle relationnel et requêtes Doctrine ORM.
- `src/Document/` et `src/Service/` : compteurs MongoDB et services applicatifs.
- `src/Form/` et `src/Security/` : formulaires, authentification et autorisations.
- `templates/`, `public/styles/`, `assets/` : interface et ressources front.
- `migrations/`, `src/DataFixtures/`, `tests/` : évolution de la base, démonstration et tests.
- `docker/`, `Dockerfile`, `compose.yaml` : configuration de conteneurisation.

Les documents de présentation et les schémas sont conservés dans le dépôt
documentaire séparé du projet. La gestion de deux envois exactement simultanés,
l'annulation d'une réservation acceptée, la messagerie et les emails restent
hors du périmètre actuel.
