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

Chaque recherche valide sur les listes d'évènements et de DJ ajoute un document
dans MongoDB. La synthèse regroupe les recherches par cible et classe les lieux
et genres les plus recherchés :

```bash
php bin/console app:analytics:summary --limit=10
```

La commande nécessite une connexion MongoDB active. Une panne MongoDB n'empêche
pas les recherches SQL de fonctionner : l'échec d'écriture est journalisé par le
tracker, car l'analytics reste secondaire par rapport au parcours métier.

La page publique `/stats` affiche les nombres actuels d'utilisateurs, de profils
DJ et d'événements disponibles à la réservation. Un profil DJ appartient à un
utilisateur déjà compté. Les événements suivent les mêmes critères que la liste
publique : statut `available`, aucun DJ attribué et date de début non passée.

À chaque consultation, `StatisticsController` lit les compteurs dans MariaDB,
puis `AnalyticsTracker` enregistre un document `stats.view` daté dans MongoDB,
avec `userCount`, `djCount`, `availableEventCount` et `pendingRequestCount`. Ce relevé ne contient pas
l'identité du visiteur. Si MongoDB est indisponible, les compteurs restent
affichés et l'échec d'enregistrement est journalisé. Ces relevés représentent
les consultations de la page, pas un suivi périodique automatique.

La page affiche aussi le total des recherches `event.search` et `dj.search`
enregistrées dans MongoDB, ainsi que les dix genres les plus recherchés sur
tout l'historique conservé. Chaque genre sélectionné dans une recherche compte
une fois : la somme des occurrences de genres peut donc dépasser le nombre de
recherches. Une recherche répétée est comptée à nouveau. Les consultations de
`/stats` ne sont pas comptées comme des recherches. Sans connexion MongoDB,
ces statistiques sont indiquées comme indisponibles, et non comme nulles.

Le classement des types d'événements (Mariage, Festival, etc.) utilise le filtre
`types` déjà enregistré dans les recherches `event.search`. Chaque type
sélectionné est compté, y compris pour une recherche sans résultat. Ce classement
est également disponible dans `app:analytics:summary`.

Le compteur « Demandes en attente de confirmation » compte toutes les lignes
`event_requests` au statut `pending`, sans filtre sur la date ou la visibilité
de l'événement. Une candidature et une invitation pour le même couple
DJ/événement comptent donc deux fois. Ce nombre est lu dans MariaDB et conservé
dans chaque nouveau relevé MongoDB (`pendingRequestCount`) ; les anciens relevés
ne possèdent pas ce champ.
