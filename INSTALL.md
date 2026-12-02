# Guide d'Installation et de Démarrage — Réseau des Médiathèques

Ce guide décrit pas à pas la mise en place de l'environnement Docker, l'initialisation de la base de données MySQL, les comptes de démonstration ainsi que les solutions aux problèmes courants.

---

## 1. Prérequis

Assurez-vous que les outils suivants sont installés et fonctionnels sur votre machine :

* **Git** (pour cloner le dépôt)
* **Docker Engine** (version 24+ recommandée) et **Docker Compose** (plugin `docker compose` v2+)
* **Ports disponibles** :
  * `8000` (serveur web Nginx / application Symfony)
  * `3306` (base de données MySQL 8, si exposée sur l'hôte)

Vérifiez vos versions avant de démarrer :
```bash
docker --version
docker compose version

git clone https://github.com/M-AFKIR/Media-Library-Network.git mediatheque-network
cd mediatheque-network

docker compose up -d --build

docker compose ps

docker compose exec -u $(id -u):$(id -g) app composer install

#  Appliquer toutes les migrations Doctrine
docker compose exec -u $(id -u):$(id -g) app php bin/console doctrine:migrations:migrate -n

#  Charger le jeu de données réaliste (2 sites, 3 formules, 12 utilisateurs, 16 œuvres, prêts et réservations)
docker compose exec -u $(id -u):$(id -g) app php bin/console doctrine:fixtures:load -n

#  Créer la base de test et accorder les droits à l'utilisateur symfony (première exécution uniquement)
docker compose exec db mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS mediatheque_test; GRANT ALL PRIVILEGES ON mediatheque_test.* TO 'symfony'@'%'; FLUSH PRIVILEGES;"

#  Appliquer les migrations sur la base de test
docker compose exec -u $(id -u):$(id -g) app php bin/console doctrine:migrations:migrate -n --env=test

#  Lancer PHPUnit
docker compose exec -u $(id -u):$(id -g) app php bin/phpunit

docker compose logs -f db




