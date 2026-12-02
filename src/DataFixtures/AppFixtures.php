<?php

namespace App\DataFixtures;

use App\Entity\Adherent;
use App\Entity\Contributeur;
use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Emprunt;
use App\Entity\Exemplaire;
use App\Entity\FormuleAbonnement;
use App\Entity\Oeuvre;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Sites (2 branches)
        $siteCentre = (new Site())
            ->setNom('Médiathèque Centre-Ville')
            ->setAdresse('12 Avenue Hassan II, Agadir');
        $manager->persist($siteCentre);

        $siteSud = (new Site())
            ->setNom('Médiathèque Quartier Sud')
            ->setAdresse('45 Boulevard des Forces Armées Royales, Agadir');
        $manager->persist($siteSud);

        // 2. Formules d'abonnement (3 tiers)
        $formuleJeune = (new FormuleAbonnement())
            ->setNom('Jeune')
            ->setMaxEmpruntsSimultanes(3)
            ->setDureeEmpruntJours(14)
            ->setTarifAnnuel('50.00');
        $manager->persist($formuleJeune);

        $formuleStandard = (new FormuleAbonnement())
            ->setNom('Standard')
            ->setMaxEmpruntsSimultanes(5)
            ->setDureeEmpruntJours(21)
            ->setTarifAnnuel('120.00');
        $manager->persist($formuleStandard);

        $formuleFamille = (new FormuleAbonnement())
            ->setNom('Famille')
            ->setMaxEmpruntsSimultanes(10)
            ->setDureeEmpruntJours(28)
            ->setTarifAnnuel('200.00');
        $manager->persist($formuleFamille);

        // 3. Users (1 Admin, 1 Librarian, 10 Regular Members)
        $admin = (new Adherent())
            ->setEmail('admin@mediatheque.ma')
            ->setRoles(['ROLE_ADMIN', 'ROLE_LIBRARIAN'])
            ->setNom('Bennani')
            ->setPrenom('Karim')
            ->setNumeroCarte('CARD-ADM-001')
            ->setPenalitesDues('0.00')
            ->setFormule($formuleFamille);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $librarian = (new Adherent())
            ->setEmail('bibliothecaire@mediatheque.ma')
            ->setRoles(['ROLE_LIBRARIAN'])
            ->setNom('Idrissi')
            ->setPrenom('Salma')
            ->setNumeroCarte('CARD-BIB-001')
            ->setPenalitesDues('0.00')
            ->setFormule($formuleStandard);
        $librarian->setPassword($this->passwordHasher->hashPassword($librarian, 'biblio123'));
        $manager->persist($librarian);

        $membersData = [
            ['Youssef', 'Alami', 'youssef.alami@example.ma', 'CARD-2026-001', $formuleStandard, '0.00'],
            ['Fatima', 'Chraibi', 'fatima.chraibi@example.ma', 'CARD-2026-002', $formuleFamille, '0.00'],
            ['Mehdi', 'Tazi', 'mehdi.tazi@example.ma', 'CARD-2026-003', $formuleJeune, '10.00'],
            ['Nadia', 'Berrada', 'nadia.berrada@example.ma', 'CARD-2026-004', $formuleStandard, '0.00'],
            ['Omar', 'Mansouri', 'omar.mansouri@example.ma', 'CARD-2026-005', $formuleJeune, '0.00'],
            ['Khadija', 'Ouazzani', 'khadija.ouazzani@example.ma', 'CARD-2026-006', $formuleFamille, '0.00'],
            ['Hamza', 'El Fassi', 'hamza.elfassi@example.ma', 'CARD-2026-007', $formuleStandard, '0.00'],
            ['Zineb', 'Amrani', 'zineb.amrani@example.ma', 'CARD-2026-008', $formuleJeune, '0.00'],
            ['Rachid', 'Benjelloun', 'rachid.benjelloun@example.ma', 'CARD-2026-009', $formuleStandard, '4.00'],
            ['Imane', 'Kettani', 'imane.kettani@example.ma', 'CARD-2026-010', $formuleFamille, '0.00'],
        ];

        $members = [];
        foreach ($membersData as [$prenom, $nom, $email, $carte, $formule, $penalite]) {
            $member = (new Adherent())
                ->setPrenom($prenom)
                ->setNom($nom)
                ->setEmail($email)
                ->setRoles(['ROLE_USER'])
                ->setNumeroCarte($carte)
                ->setFormule($formule)
                ->setPenalitesDues($penalite);
            $member->setPassword($this->passwordHasher->hashPassword($member, 'password123'));
            $manager->persist($member);
            $members[] = $member;
        }

        // 4. Catalog: 16 Oeuvres with Contributeurs, Editions (real ISBNs), and Exemplaires
        $catalogData = [
            [
                'title' => 'Le Petit Prince',
                'type' => 'LIVRE',
                'resume' => 'Un aviateur tombé en panne dans le désert du Sahara rencontre un jeune prince venu d’une autre planète.',
                'isbn' => '9782070612758',
                'editeur' => 'Gallimard',
                'annee' => 2007,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782070612758-M.jpg',
                'contributeurs' => [['Antoine de Saint-Exupéry', 'AUTEUR'], ['Antoine de Saint-Exupéry', 'ILLUSTRATEUR']],
                'copies' => 3,
            ],
            [
                'title' => '1984',
                'type' => 'LIVRE',
                'resume' => 'Dans un monde totalitaire sous l’œil de Big Brother, Winston Smith tente de préserver sa liberté de pensée.',
                'isbn' => '9780451524935',
                'editeur' => 'Signet Classics',
                'annee' => 1961,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9780451524935-M.jpg',
                'contributeurs' => [['George Orwell', 'AUTEUR']],
                'copies' => 3,
            ],
            [
                'title' => "L'Étranger",
                'type' => 'LIVRE',
                'resume' => 'Meursault apprend la mort de sa mère à Alger et se retrouve entraîné dans un drame absurde.',
                'isbn' => '9782070360024',
                'editeur' => 'Gallimard',
                'annee' => 1971,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782070360024-M.jpg',
                'contributeurs' => [['Albert Camus', 'AUTEUR']],
                'copies' => 2,
            ],
            [
                'title' => 'Dune',
                'type' => 'LIVRE',
                'resume' => 'Sur la planète désertique Arrakis, Paul Atréides doit survivre aux intrigues politiques pour le contrôle de l’Épice.',
                'isbn' => '9780441172719',
                'editeur' => 'Ace Books',
                'annee' => 1990,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9780441172719-M.jpg',
                'contributeurs' => [['Frank Herbert', 'AUTEUR']],
                'copies' => 3,
            ],
            [
                'title' => 'Fondation',
                'type' => 'LIVRE',
                'resume' => 'Hari Seldon prédit la chute de l’Empire galactique grâce à la psychohistoire et crée la Fondation.',
                'isbn' => '9782070360536',
                'editeur' => 'Denoël',
                'annee' => 2009,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782070360536-M.jpg',
                'contributeurs' => [['Isaac Asimov', 'AUTEUR'], ['Jean Rosenthal', 'TRADUCTEUR']],
                'copies' => 2,
            ],
            [
                'title' => 'Les Misérables',
                'type' => 'LIVRE',
                'resume' => 'Le destin de Jean Valjean, ancien forçat en quête de rédemption dans la France du XIXe siècle.',
                'isbn' => '9782253096344',
                'editeur' => 'Le Livre de Poche',
                'annee' => 1998,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782253096344-M.jpg',
                'contributeurs' => [['Victor Hugo', 'AUTEUR']],
                'copies' => 2,
            ],
            [
                'title' => "Harry Potter à l'école des sorciers",
                'type' => 'LIVRE',
                'resume' => 'Le jour de ses onze ans, Harry Potter découvre qu’il est un sorcier et intègre l’école de Poudlard.',
                'isbn' => '9782070584628',
                'editeur' => 'Gallimard Jeunesse',
                'annee' => 2017,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782070584628-M.jpg',
                'contributeurs' => [['J.K. Rowling', 'AUTEUR'], ['Jean-François Ménard', 'TRADUCTEUR']],
                'copies' => 3,
            ],
            [
                'title' => 'Sapiens : Une brève histoire de l’humanité',
                'type' => 'LIVRE',
                'resume' => 'Une synthèse de l’évolution de l’Homo sapiens depuis l’âge de pierre jusqu’au XXIe siècle.',
                'isbn' => '9782226257017',
                'editeur' => 'Albin Michel',
                'annee' => 2015,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782226257017-M.jpg',
                'contributeurs' => [['Yuval Noah Harari', 'AUTEUR'], ['Pierre-Emmanuel Dauzat', 'TRADUCTEUR']],
                'copies' => 2,
            ],
            [
                'title' => 'Clean Code',
                'type' => 'LIVRE',
                'resume' => 'Bonnes pratiques et principes d’artisanat logiciel pour écrire un code lisible et maintenable.',
                'isbn' => '9780132350884',
                'editeur' => 'Prentice Hall',
                'annee' => 2008,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9780132350884-M.jpg',
                'contributeurs' => [['Robert C. Martin', 'AUTEUR']],
                'copies' => 2,
            ],
            [
                'title' => 'Astérix le Gaulois',
                'type' => 'BD',
                'resume' => 'En 50 avant J.-C., un petit village d’Armorique résiste encore et toujours à l’envahisseur romain.',
                'isbn' => '9782012101333',
                'editeur' => 'Hachette',
                'annee' => 2004,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782012101333-M.jpg',
                'contributeurs' => [['René Goscinny', 'AUTEUR'], ['Albert Uderzo', 'ILLUSTRATEUR']],
                'copies' => 3,
            ],
            [
                'title' => 'Tintin au Tibet',
                'type' => 'BD',
                'resume' => 'Tintin part dans l’Himalaya à la recherche de son ami Tchang après un accident d’avion.',
                'isbn' => '9782203001190',
                'editeur' => 'Casterman',
                'annee' => 1993,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782203001190-M.jpg',
                'contributeurs' => [['Hergé', 'AUTEUR'], ['Hergé', 'ILLUSTRATEUR']],
                'copies' => 3,
            ],
            [
                'title' => 'Persepolis',
                'type' => 'BD',
                'resume' => 'Récit autobiographique de l’enfance et de l’adolescence de Marjane Satrapi en Iran.',
                'isbn' => '9782844140586',
                'editeur' => "L'Association",
                'annee' => 2000,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782844140586-M.jpg',
                'contributeurs' => [['Marjane Satrapi', 'AUTEUR'], ['Marjane Satrapi', 'ILLUSTRATEUR']],
                'copies' => 2,
            ],
            [
                'title' => 'Akira - Tome 1',
                'type' => 'BD',
                'resume' => 'Dans le Neo-Tokyo de 2019, Tetsuo développe des pouvoirs psychiques incontrôlables.',
                'isbn' => '9782723428262',
                'editeur' => 'Glénat',
                'annee' => 1999,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782723428262-M.jpg',
                'contributeurs' => [['Katsuhiro Otomo', 'AUTEUR'], ['Katsuhiro Otomo', 'ILLUSTRATEUR']],
                'copies' => 2,
            ],
            [
                'title' => 'Inception',
                'type' => 'DVD',
                'resume' => 'Dom Cobb est un voleur expérimenté dans l’art périlleux de l’extraction de secrets au cœur du subconscient.',
                'isbn' => '9781608870158',
                'editeur' => 'Warner Home Video',
                'annee' => 2010,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9781608870158-M.jpg',
                'contributeurs' => [['Christopher Nolan', 'REALISATEUR']],
                'copies' => 3,
            ],
            [
                'title' => 'Interstellar',
                'type' => 'DVD',
                'resume' => 'Une équipe d’explorateurs voyage à travers un trou de ver dans l’espace pour assurer la survie de l’humanité.',
                'isbn' => '9780571321353',
                'editeur' => 'Paramount Pictures',
                'annee' => 2014,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9780571321353-M.jpg',
                'contributeurs' => [['Christopher Nolan', 'REALISATEUR']],
                'copies' => 2,
            ],
            [
                'title' => 'Le Seigneur des Anneaux : La Communauté de l’Anneau',
                'type' => 'DVD',
                'resume' => 'Frodon Sacquet entreprend un périlleux voyage vers la Montagne du Destin pour détruire l’Anneau Unique.',
                'isbn' => '9782266154116',
                'editeur' => 'New Line Home Entertainment',
                'annee' => 2002,
                'couverture' => 'https://covers.openlibrary.org/b/isbn/9782266154116-M.jpg',
                'contributeurs' => [['Peter Jackson', 'REALISATEUR'], ['J.R.R. Tolkien', 'AUTEUR']],
                'copies' => 3,
            ],
        ];

        $contributeursCache = [];
        $oeuvres = [];
        $exemplaires = [];
        $barcodeCounter = 1001;


        # add each work to the database
        foreach ($catalogData as $item) {
            $oeuvre = (new Oeuvre())
                ->setTitle($item['title'])
                ->setType($item['type'])
                ->setResume($item['resume']);
            $manager->persist($oeuvre);
            $oeuvres[] = $oeuvre;

            foreach ($item['contributeurs'] as [$nomContrib, $role]) {
                if (!isset($contributeursCache[$nomContrib])) {
                    $contrib = (new Contributeur())->setNom($nomContrib);
                    $manager->persist($contrib);
                    $contributeursCache[$nomContrib] = $contrib;
                }

                $contribution = (new Contribution())
                    ->setOeuvre($oeuvre)
                    ->setContributeur($contributeursCache[$nomContrib])
                    ->setRole($role);
                $manager->persist($contribution);
            }

            $edition = (new Edition())
                ->setOeuvre($oeuvre)
                ->setIsbn($item['isbn'])
                ->setEditeur($item['editeur'])
                ->setAnneePublication($item['annee'])
                ->setCouvertureUrl($item['couverture']);
            $manager->persist($edition);

            for ($i = 0; $i < $item['copies']; $i++) {
                $site = ($i % 2 === 0) ? $siteCentre : $siteSud;
                $exemplaire = (new Exemplaire())
                    ->setEdition($edition)
                    ->setSite($site)
                    ->setCodeBarre(sprintf('MED-%05d', $barcodeCounter++))
                    ->setStatut('DISPONIBLE');
                $manager->persist($exemplaire);
                $exemplaires[] = $exemplaire;
            }
        }

        // 5. Activity: Active Loans (including 1 overdue), Past Loans, Reservation & Transfer
        $now = new \DateTimeImmutable();

        // Active loan 1 (On time)
        $exemplaires[0]->setStatut('EMPRUNTE');
        $empruntActif1 = (new Emprunt())
            ->setExemplaire($exemplaires[0])
            ->setAdherent($members[0])
            ->setDateEmprunt($now->modify('-5 days'))
            ->setDateRetourPrevue($now->modify('+16 days'))
            ->setProlonge(false)
            ->setPenaliteCalculee('0.00');
        $manager->persist($empruntActif1);

        // Active loan 2 (OVERDUE by 5 days -> Mehdi Tazi)
        $exemplaires[3]->setStatut('EMPRUNTE');
        $empruntEnRetard = (new Emprunt())
            ->setExemplaire($exemplaires[3])
            ->setAdherent($members[2])
            ->setDateEmprunt($now->modify('-19 days'))
            ->setDateRetourPrevue($now->modify('-5 days'))
            ->setProlonge(false)
            ->setPenaliteCalculee('10.00');
        $manager->persist($empruntEnRetard);

        // Active loan 3 (Already renewed once)
        $exemplaires[6]->setStatut('EMPRUNTE');
        $empruntProlonge = (new Emprunt())
            ->setExemplaire($exemplaires[6])
            ->setAdherent($members[1])
            ->setDateEmprunt($now->modify('-25 days'))
            ->setDateRetourPrevue($now->modify('+10 days'))
            ->setProlonge(true)
            ->setPenaliteCalculee('0.00');
        $manager->persist($empruntProlonge);

        // Past returned loan 1
        $empruntPasse1 = (new Emprunt())
            ->setExemplaire($exemplaires[1])
            ->setAdherent($members[3])
            ->setDateEmprunt($now->modify('-40 days'))
            ->setDateRetourPrevue($now->modify('-19 days'))
            ->setDateRetourEffective($now->modify('-21 days'))
            ->setProlonge(false)
            ->setPenaliteCalculee('0.00');
        $manager->persist($empruntPasse1);

        // Past returned loan 2 (returned late with 4.00 MAD penalty)
        $empruntPasse2 = (new Emprunt())
            ->setExemplaire($exemplaires[10])
            ->setAdherent($members[8])
            ->setDateEmprunt($now->modify('-35 days'))
            ->setDateRetourPrevue($now->modify('-14 days'))
            ->setDateRetourEffective($now->modify('-12 days'))
            ->setProlonge(false)
            ->setPenaliteCalculee('4.00');
        $manager->persist($empruntPasse2);

        // Pending Reservation on "1984" (Oeuvre #1)
        $reservation = (new Reservation())
            ->setOeuvre($oeuvres[1])
            ->setAdherent($members[4])
            ->setSiteRetrait($siteCentre)
            ->setDateReservation($now->modify('-1 day'))
            ->setStatut('EN_ATTENTE');
        $manager->persist($reservation);

        // Inter-branch Transfer in progress
        $exemplaires[15]->setStatut('EN_TRANSFERT');
        $transfert = (new Transfert())
            ->setExemplaire($exemplaires[15])
            ->setSiteDepart($siteSud)
            ->setSiteArrivee($siteCentre)
            ->setDateDemande($now->modify('-6 hours'))
            ->setStatut('EN_COURS');
        $manager->persist($transfert);

        $manager->flush();
    }
}