erDiagram
    SITE ||--o{ EXEMPLAIRE : "hosts"
    SITE ||--o{ TRANSFERT : "source/destination"
    OEUVRE ||--o{ EDITION : "published as"
    OEUVRE ||--o{ CONTRIBUTION : "created by"
    OEUVRE ||--o{ RESERVATION : "queued on"
    CONTRIBUTEUR ||--o{ CONTRIBUTION : "participates in"
    EDITION ||--o{ EXEMPLAIRE : "printed as"
    EXEMPLAIRE ||--o{ EMPRUNT : "borrowed via"
    EXEMPLAIRE ||--o{ TRANSFERT : "moved via"
    FORMULE_ABONNEMENT ||--o{ ADHERENT : "subscribed by"
    ADHERENT ||--o{ EMPRUNT : "borrows"
    ADHERENT ||--o{ RESERVATION : "places"

    SITE {
        int id PK
        string nom
        string adresse
    }
    OEUVRE {
        int id PK
        string titre
        string type "LIVRE, BD, DVD"
        text resume
    }
    CONTRIBUTEUR {
        int id PK
        string nom
    }
    CONTRIBUTION {
        int id PK
        int oeuvre_id FK
        int contributeur_id FK
        string role "AUTEUR, TRADUCTEUR, ILLUSTRATEUR, REALISATEUR"
    }
    EDITION {
        int id PK
        int oeuvre_id FK
        string isbn UK
        string editeur
        int annee_publication
        string couverture_url
    }
    EXEMPLAIRE {
        int id PK
        int edition_id FK
        int site_id FK
        string code_barre UK
        string statut "DISPONIBLE, EMPRUNTE, RESERVE, EN_TRANSFERT, PERDU, ABIME"
    }
    FORMULE_ABONNEMENT {
        int id PK
        string nom "Standard, Jeune, Famille"
        int max_emprunts_simultanes
        int duree_emprunt_jours
        decimal tarif_annuel
    }
    ADHERENT {
        int id PK
        int formule_id FK
        string email UK
        string password
        json roles
        string nom
        string prenom
        string numero_carte UK
        decimal penalites_dues
    }
    EMPRUNT {
        int id PK
        int exemplaire_id FK
        int adherent_id FK
        datetime date_emprunt
        datetime date_retour_prevue
        datetime date_retour_effective
        bool prolonge
        decimal penalite_calculee
    }
    RESERVATION {
        int id PK
        int oeuvre_id FK
        int adherent_id FK
        int site_retrait_id FK
        datetime date_reservation
        datetime date_expiration_mise_de_cote
        string statut "EN_ATTENTE, PRETE_AU_RETRAIT, HONORE, EXPIREE, ANNULEE"
    }
    TRANSFERT {
        int id PK
        int exemplaire_id FK
        int site_depart_id FK
        int site_arrivee_id FK
        datetime date_demande
        datetime date_reception
        string statut "EN_COURS, RECU"
    }