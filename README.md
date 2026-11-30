# Réseau des Médiathèques — PFE Challenge EMC

Application web de gestion d'un réseau multi-sites de médiathèques développée avec **Symfony 7.4**, **PHP 8.3**, **MySQL 8** et **Docker**.

## 1. Démarrage rapide (Docker)

```bash
# 1. Démarrer les conteneurs (PHP/Symfony, MySQL 8, Nginx)
docker compose up -d --build

# 2. Installer les dépendances PHP
docker compose exec app composer install

# 3. Appliquer les migrations et charger les données de démonstration
docker compose exec app php bin/console doctrine:migrations:migrate -n
docker compose exec app php bin/console doctrine:fixtures:load -n