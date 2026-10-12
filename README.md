# BeatMatcher

BeatMatcher est une application Symfony mettant en relation des organisateurs
d'evenements et des DJ. Les donnees metier sont stockees dans MariaDB et les
donnees d'analytics dans MongoDB.

## Prerequis Docker

- Docker Engine
- Docker Compose v2 (`docker compose`)

## Demarrage local

1. Creer le fichier d'environnement local :

   ```bash
   cp .env.docker.example .env.docker
   ```

2. Remplacer les valeurs `replace-with-...` dans `.env.docker`.

3. Construire et demarrer les conteneurs :

   ```bash
   docker compose --env-file .env.docker up --build -d
   ```

4. Ouvrir <http://localhost:8080>.

Le conteneur applicatif attend que MariaDB et MongoDB soient disponibles, puis
execute automatiquement les migrations Doctrine. Les donnees des deux bases
sont conservees dans des volumes Docker.

Commandes utiles :

```bash
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker logs -f app
docker compose --env-file .env.docker down
```

La commande `down` conserve les donnees. `down -v` supprime aussi les volumes et
ne doit etre utilisee que pour repartir d'une base vide.

## Donnees de demonstration

Les fixtures sont absentes de l'image de production. Pour preparer une base de
demonstration, modifier les valeurs suivantes dans `.env.docker` :

```dotenv
DOCKER_TARGET=app_dev
APP_ENV=dev
APP_DEBUG=1
```

Reconstruire l'application, puis charger les fixtures :

```bash
docker compose --env-file .env.docker up --build -d
docker compose --env-file .env.docker exec app php bin/console doctrine:fixtures:load --no-interaction
```

Le chargement des fixtures purge la base relationnelle. Il est reserve au
developpement et a la demonstration.

## Deploiement

Pour un deploiement, conserver `DOCKER_TARGET=app_prod`, `APP_ENV=prod` et
`APP_DEBUG=0`, utiliser des secrets uniques, et adapter `DEFAULT_URI` au domaine
public. Le fichier `compose.override.yaml` ouvre MariaDB et MongoDB sur la
machine hote pour le developpement ; il ne doit pas etre charge en production :

```bash
docker compose --env-file .env.docker -f compose.yaml up --build -d
```

Le port HTTP de l'application doit etre place derriere un reverse proxy HTTPS.
Les volumes `database_data` et `mongodb_data` doivent etre inclus dans la
strategie de sauvegarde du serveur.

## Tests

Avec la cible `app_dev` :

```bash
docker compose --env-file .env.docker exec app php bin/phpunit
```

## Analytics

Chaque recherche soumise et valide met à jour le même document MongoDB :
`analytics_counters`, identifiant `searches`. Ce n'est pas un fichier JSON
créé à chaque recherche. Les incréments atomiques `$inc` ajoutent 1 au total
DJ ou événement et à chaque genre sélectionné pour cette cible. Les types
sélectionnés sont également comptés pour les recherches d'événements.

Une recherche répétée ou sans résultat compte aussi. Sans genre sélectionné,
seul le total de recherches augmente. Une valeur sélectionnée plusieurs fois
dans la même recherche n'est comptée qu'une fois.

```bash
php bin/console app:analytics:summary
```

La commande nécessite une connexion MongoDB active. Une panne MongoDB n'empêche
pas les recherches SQL de fonctionner : l'échec d'écriture est journalisé par le
tracker, car l'analytics reste secondaire par rapport au parcours métier.

La page publique `/stats` affiche les nombres actuels d'utilisateurs, de profils
DJ et d'événements disponibles à la réservation. Un profil DJ appartient à un
utilisateur déjà compté. Les événements suivent les mêmes critères que la liste
publique : statut `available`, aucun DJ attribué et date de début non passée.

Consulter `/stats` ne provoque aucune écriture MongoDB. La page et la commande
affichent tous les genres du catalogue MariaDB, y compris ceux à zéro, dans
un tableau « Genre | DJ | Événements », puis tous les types d'événements et
leur nombre de sélections. Il n'y a plus de top 10 ni de statistiques de villes.
La somme des sélections peut dépasser le nombre de recherches.

Le nouveau comptage démarre à zéro : l'ancienne collection `analytics_events`
est conservée mais n'est plus alimentée ni utilisée. Le premier incrément crée
le document s'il est absent (`upsert`). Les genres sont identifiés par leur ID
SQL préfixé par `g` ; leurs noms sont lus dans le catalogue. Ces identifiants
doivent rester stables : purger/recréer les genres exige de réconcilier les compteurs.
Aucun utilisateur, lieu, date ou nombre de résultats n'est enregistré dans ces
compteurs. Ils ne permettent pas une analyse par période. Si MongoDB est
injoignable, les statistiques sont indiquées comme indisponibles, et non nulles.

Le compteur « Demandes en attente de confirmation » compte toutes les lignes
`event_requests` au statut `pending`, sans filtre sur la date ou la visibilité
de l'événement. Une candidature et une invitation pour le même couple
DJ/événement comptent donc deux fois. Ce nombre est lu dans MariaDB uniquement,
sans sauvegarde d'un relevé MongoDB.

## Espaces personnels et annulation des demandes

`/dashboard` affiche trois événements à venir du propriétaire (disponibles
ou réservés), trois propositions envoyées en cours et trois candidatures reçues
en cours. `/dashboard/dj` présente le profil DJ, sa modification, trois candidatures
et trois invitations reçues en cours. Sans profil DJ, un lien permet de le créer.
Les espaces sont reliés et restent accessibles au même compte ROLE_USER.

Le masquage manuel des événements est supprimé. La migration
`Version20261012090000` remet les anciens événements `hidden` à `available`,
ou à `booked` si un DJ leur est associé, sans supprimer de données.

Les aperçus sont limités en base : prochains événements par date croissante,
demandes récentes par date puis identifiant décroissants. Une demande en cours
est pending et liée à un événement à venir, available, sans DJ retenu.
Les liens « Tous/Toutes… » donnent accès aux listes complètes, y compris les
éléments passés, refusés ou annulés. Les informations personnelles et les
prestations du DJ restent accessibles.

Annuler sa propre demande pending conserve sa ligne avec le statut **cancelled**.
L’action vérifie le voter et le CSRF ; une nouvelle demande peut ensuite être
créée si aucune autre demande ne bloque. Les demandes acceptées ou refusées
ne peuvent pas être annulées. Une annulation n’annule pas l’événement.

La migration `Version20261011090000` harmonise les valeurs `canceled` en
`cancelled`, sans nouvelle colonne ni suppression. La migration précédente
`Version20261009090000` est conservée dans l'historique. Après récupération du
code, appliquer les migrations en attente dans l'ordre :

```bash
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate --no-interaction
```

Limites conservées : pas de protection contre deux envois exactement simultanés,
ni d’archivage des événements supprimés (leurs demandes sont supprimées en cascade).
Le bilan de périmètre et les points restants pour la présentation sont dans
le dépôt documentaire voisin : `docs/BILAN_PERIMETRE_2026-10-09.md`.
