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
