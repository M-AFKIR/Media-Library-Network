# Décisions d'Architecture et Règles Métier — Réseau des Médiathèques

Ce document consigne les choix structurants retenus pour la modélisation des données, les règles de circulation inter-sites et l'intégration de l'API externe Open Library.

---

## 1. Deux éditions d'un même roman sont-elles la même œuvre ?

**Décision : Oui.** Une œuvre intellectuelle est dissociée de ses éditions matérielles et de ses exemplaires physiques via une hiérarchie à trois niveaux : **`Oeuvre` (1) $\rightarrow$ `Edition` (N) $\rightarrow$ `Exemplaire` (N)**.

* **Justification métier :** Un lecteur qui souhaite lire ou réserver *Le Petit Prince* ou *Fondation* s'intéresse d'abord au contenu de l'œuvre, indépendamment de la maison d'édition (Gallimard, Folio, Le Livre de Poche) ou de l'année d'impression. Rattacher les réservations (`Reservation`) et les statistiques de popularité à l'entité `Oeuvre` permet de mutualiser tous les exemplaires disponibles sur l'ensemble du réseau, quelle que soit leur édition.
* **Justification technique :** L'ISBN, l'éditeur, l'année de publication et l'URL de couverture restent isolés dans l'entité `Edition` (avec contrainte d'unicité sur `isbn`), tandis que le code-barres, le statut (`DISPONIBLE`, `EMPRUNTE`, `RESERVE`, `EN_TRANSFERT`, `PERDU`, `ABIME`) et la localisation géographique (`Site`) sont portés par `Exemplaire`.

---

## 2. Un adhérent peut-il réserver un document disponible uniquement dans l'autre site ?

**Décision : Oui.** Le réseau fonctionne comme un fonds documentaire unifié avec navette inter-sites.

* **Justification métier :** Limiter les réservations au seul stock local réduirait l'intérêt d'un réseau multi-sites. Lorsqu'un adhérent réserve une `Oeuvre` depuis le catalogue public, il choisit explicitement son **site de retrait** (`siteRetrait`), même si les exemplaires disponibles se trouvent dans l'autre médiathèque.
* **Implémentation dans `CirculationService` :** Lors du retour d'un exemplaire (`retourner()`), le système vérifie la file d'attente FIFO des réservations sur l'œuvre. Si le site où le document vient d'être déposé diffère du `siteRetrait` demandé par le premier adhérent en file d'attente, l'exemplaire passe automatiquement au statut `EN_TRANSFERT` et un enregistrement `Transfert` (`EN_COURS`) est généré entre le site de départ et le site d'arrivée.

---

## 3. Combien de temps un document réservé reste-t-il mis de côté une fois revenu ?

**Décision : 5 jours calendaires** (`CirculationService::DELAI_MISE_DE_COTE_JOURS = 5`).

* **Justification métier :** Une durée de 5 jours offre un compromis équilibré : elle laisse suffisamment de temps à l'adhérent (y compris sur un week-end) pour venir retirer son document au guichet, tout en évitant d'immobiliser trop longtemps un ouvrage très demandé au détriment des adhérents suivants dans la file FIFO.
* **Implémentation :** Dès qu'un exemplaire est disponible sur le bon site de retrait, son statut passe à `RESERVE`, la réservation passe à `PRETE_AU_RETRAIT`, et la date limite est calculée et stockée dans `Reservation::$dateExpirationMiseDeCote` (`now + 5 days`). Passé ce délai, la mise de côté peut être annulée au profit du réservataire suivant ou remise en rayon (`DISPONIBLE`).

---

## 4. Comment représenter les auteurs multiples, les traducteurs et les illustrateurs ?

**Décision : Via une entité associative dédiée (`Contribution`) portant un attribut `role` entre `Oeuvre` et `Contributeur`.**

* **Justification technique :** Une simple relation `ManyToMany` directe entre `Oeuvre` et `Contributeur` ne permettrait pas de qualifier la nature de l'intervention de chaque personne (impossible de distinguer l'auteur original du traducteur sur *Fondation* ou du dessinateur sur *Astérix*).
* **Structure retenue :**
  * `Contributeur` stocke l'identité unique de la personne (`nom`) afin d'éviter les doublons et de faciliter la recherche par personne.
  * `Contribution` porte deux clés étrangères (`oeuvre_id`, `contributeur_id`) et un champ `role` normalisé (`AUTEUR`, `TRADUCTEUR`, `ILLUSTRATEUR`, `REALISATEUR`). Une même personne peut ainsi cumuler deux rôles sur une même œuvre (ex. : Antoine de Saint-Exupéry en tant qu'`AUTEUR` et `ILLUSTRATEUR` sur *Le Petit Prince*).

---

## 5. Que faire quand Open Library renvoie des données incomplètes ou différentes de celles du catalogue ?

**Décision : Appliquer une politique d'import non destructif avec valeurs de repli (*fallback*) et édition manuelle a posteriori.**

* **Justification :** Les notices issues d'API ouvertes collaboratives (comme Open Library) présentent fréquemment des champs absents (pas de couverture, date de publication au format texte libre comme `"May 1998"`, éditeur ou auteur non renseigné) ou des variantes typographiques par rapport au catalogue interne.
* **Règles implémentées dans `OpenLibraryService` :**
  1. **Préservation de l'existant (non destructif) :** Avant tout appel réseau, chaque ISBN est vérifié en base (`EditionRepository::findOneBy(['isbn' => $isbn])`). Si l'ISBN existe déjà, la notice locale n'est **jamais écrasée** ; l'ISBN est signalé comme ignoré (`skipped`) dans le rapport d'importation.
  2. **Tolérance aux données incomplètes :** Les champs manquants reçoivent des valeurs par défaut sûres plutôt que de bloquer l'import (`"Éditeur inconnu"`, `"Auteur inconnu"`, `couvertureUrl = null`, extraction par expression régulière de l'année à 4 chiffres avec repli sur l'année courante).
  3. **Correction humaine en back-office :** Une fois la fiche importée et enregistrée, le bibliothécaire conserve la main complète via les écrans d'administration (`/oeuvre`, `/edition`) pour enrichir le résumé, corriger un titre ou ajuster les métadonnées.