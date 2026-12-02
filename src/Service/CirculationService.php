<?php

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Exemplaire;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use App\Repository\EmpruntRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;

class CirculationService
{
    private const PENALITE_PAR_JOUR = 2.00;
    private const FRAIS_REMPLACEMENT_DEFAUT = 150.00;
    private const DELAI_MISE_DE_COTE_JOURS = 5;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EmpruntRepository $empruntRepository,
        private readonly ReservationRepository $reservationRepository,
    ) {
    }

    /**
     * 1. Emprunter un exemplaire (vérifie statut, réservation nominative et quota formule).
     */
    public function emprunter(Adherent $adherent, Exemplaire $exemplaire): Emprunt
    {
        # find the if it possible to barrow the item
        if (in_array($exemplaire->getStatut(), ['PERDU', 'ABIME', 'EMPRUNTE', 'EN_TRANSFERT'], true)) {
            throw new \DomainException(sprintf(
                "L'exemplaire %s n'est pas disponible (statut : %s).",
                $exemplaire->getCodeBarre(),
                $exemplaire->getStatut()
            ));
        }

        $oeuvre = $exemplaire->getEdition()->getOeuvre();
        $reservationPrete = null;

        if ($exemplaire->getStatut() === 'RESERVE') {
            # check if the work still exist
            $reservationPrete = $this->reservationRepository->findOneBy([
                'oeuvre' => $oeuvre,
                'adherent' => $adherent,
                'statut' => 'PRETE_AU_RETRAIT',
            ]);

            if ($reservationPrete === null) {
                throw new \DomainException("Cet exemplaire est réservé pour un autre adhérent.");
            }
        }

        $formule = $adherent->getFormule();
        $empruntsEnCours = $this->empruntRepository->count([
            'adherent' => $adherent,
            'dateRetourEffective' => null,
        ]);

        # make sure the person didn't more than the maximum loans possible
        if ($empruntsEnCours >= $formule->getMaxEmpruntsSimultanes()) {
            throw new \DomainException(sprintf(
                "Quota atteint : la formule %s autorise %d emprunts simultanés maximum.",
                $formule->getNom(),
                $formule->getMaxEmpruntsSimultanes()
            ));
        }

        $now = new \DateTimeImmutable();
        # create the new loan
        $emprunt = (new Emprunt())
            ->setAdherent($adherent)
            ->setExemplaire($exemplaire)
            ->setDateEmprunt($now)
            ->setDateRetourPrevue($now->modify(sprintf('+%d days', $formule->getDureeEmpruntJours())))
            ->setProlonge(false)
            ->setPenaliteCalculee('0.00');

        # indecate that the copy is taking
        $exemplaire->setStatut('EMPRUNTE');


        # change the statut of the work to taken
        if ($reservationPrete !== null) {
            $reservationPrete->setStatut('HONORE');
        }

        $this->em->persist($emprunt);
        $this->em->flush();

        return $emprunt;
    }

    /**
     * 2. Retourner un exemplaire (calcule les pénalités de retard et sert la file FIFO de réservation).
     */
    public function retourner(Emprunt $emprunt, ?Site $siteRetour = null): Emprunt
    {
        if ($emprunt->getDateRetourEffective() !== null) {
            throw new \DomainException("Cet emprunt a déjà été clôturé.");
        }

        $now = new \DateTimeImmutable();
        $exemplaire = $emprunt->getExemplaire();
        $adherent = $emprunt->getAdherent();

        # indecat where the copy is returned
        if ($siteRetour !== null) {
            $exemplaire->setSite($siteRetour);
        }

        $emprunt->setDateRetourEffective($now);

        // Calcul des pénalités de retard
        $datePrevue = $emprunt->getDateRetourPrevue();
        if ($now > $datePrevue) {
            $joursRetard = (int) $datePrevue->diff($now)->days;
            if ($joursRetard > 0) {
                $penalite = $joursRetard * self::PENALITE_PAR_JOUR;
                $emprunt->setPenaliteCalculee(number_format($penalite, 2, '.', ''));

                $totalDu = (float) $adherent->getPenalitesDues() + $penalite;
                $adherent->setPenalitesDues(number_format($totalDu, 2, '.', ''));
            }
        }

        // Vérifier la file d'attente FIFO des réservations sur l'œuvre
        $oeuvre = $exemplaire->getEdition()->getOeuvre();
        $prochaineReservation = $this->reservationRepository->findOneBy(
            ['oeuvre' => $oeuvre, 'statut' => 'EN_ATTENTE'],
            ['dateReservation' => 'ASC', 'id' => 'ASC']
        );

        if ($prochaineReservation instanceof Reservation) {
            $siteActuel = $exemplaire->getSite();
            $siteRetrait = $prochaineReservation->getSiteRetrait();

            if ($siteActuel->getId() !== $siteRetrait->getId()) {
                // Déclencher un transfert inter-sites
                $exemplaire->setStatut('EN_TRANSFERT');
                $transfert = (new Transfert())
                    ->setExemplaire($exemplaire)
                    ->setSiteDepart($siteActuel)
                    ->setSiteArrivee($siteRetrait)
                    ->setDateDemande($now)
                    ->setStatut('EN_COURS');
                $this->em->persist($transfert);
            } else {
                // Mise de côté immédiate pendant 5 jours
                $exemplaire->setStatut('RESERVE');
                $prochaineReservation
                    ->setStatut('PRETE_AU_RETRAIT')
                    ->setDateExpirationMiseDeCote($now->modify(sprintf('+%d days', self::DELAI_MISE_DE_COTE_JOURS)));
            }
        } else {
            # if no one want the the copy make it avaible
            $exemplaire->setStatut('DISPONIBLE');
        }

        $this->em->flush();

        return $emprunt;
    }

    /**
     * 3. Prolonger un emprunt (refusé si déjà prolongé, en retard, ou si quelqu'un attend l'œuvre).
     */
    public function prolonger(Emprunt $emprunt): Emprunt
    {
        if ($emprunt->getDateRetourEffective() !== null) {
            throw new \DomainException("Impossible de prolonger un emprunt déjà retourné.");
        }

        # is it the first time to extend the loan
        if ($emprunt->isProlonge()) {
            throw new \DomainException("Cet emprunt a déjà bénéficié d'une prolongation.");
        }

        $now = new \DateTimeImmutable();
        # make sure the loan didn't pass its day of return
        if ($now > $emprunt->getDateRetourPrevue()) {
            throw new \DomainException("Impossible de prolonger un emprunt déjà en retard.");
        }

        # count how many peaple waiting for the work
        $oeuvre = $emprunt->getExemplaire()->getEdition()->getOeuvre();
        $reservationsEnAttente = $this->reservationRepository->count([
            'oeuvre' => $oeuvre,
            'statut' => 'EN_ATTENTE',
        ]);

        # if someone want it refuse the extend
        if ($reservationsEnAttente > 0) {
            throw new \DomainException("Prolongation refusée : un autre adhérent a réservé ce document.");
        }

        # if no one want it give the extende time
        $dureeJours = $emprunt->getAdherent()->getFormule()->getDureeEmpruntJours();
        $nouvelleDate = $emprunt->getDateRetourPrevue()->modify(sprintf('+%d days', $dureeJours));

        $emprunt
            ->setDateRetourPrevue($nouvelleDate)
            ->setProlonge(true);

        $this->em->flush();

        return $emprunt;
    }

    /**
     * 4. Déclarer un exemplaire perdu ou abîmé (clôture le prêt en cours et facture des frais).
     */
    public function declarerPerduOuAbime(
        Exemplaire $exemplaire,
        string $statut = 'PERDU',
        float $frais = self::FRAIS_REMPLACEMENT_DEFAUT
    ): Exemplaire {
        if (!in_array($statut, ['PERDU', 'ABIME'], true)) {
            throw new \InvalidArgumentException("Le statut doit être PERDU ou ABIME.");
        }

        $now = new \DateTimeImmutable();
        $exemplaire->setStatut($statut);

        // Si un emprunt est actuellement en cours sur cet exemplaire, on le clôture avec pénalité
        $empruntEnCours = $this->empruntRepository->findOneBy([
            'exemplaire' => $exemplaire,
            'dateRetourEffective' => null,
        ]);

        if ($empruntEnCours !== null) {
            $empruntEnCours->setDateRetourEffective($now);

            $penaliteActuelle = (float) $empruntEnCours->getPenaliteCalculee();
            $empruntEnCours->setPenaliteCalculee(number_format($penaliteActuelle + $frais, 2, '.', ''));

            $adherent = $empruntEnCours->getAdherent();
            $totalDu = (float) $adherent->getPenalitesDues() + $frais;
            $adherent->setPenalitesDues(number_format($totalDu, 2, '.', ''));
        }

        $this->em->flush();

        return $exemplaire;
    }

    public function reserver(Adherent $adherent, \App\Entity\Oeuvre $oeuvre, Site $siteRetrait): Reservation
    {
        # check if the member aleardy made a reservation
        $dejaReserve = $this->reservationRepository->findOneBy([
            'adherent' => $adherent,
            'oeuvre' => $oeuvre,
            'statut' => ['EN_ATTENTE', 'PRETE_AU_RETRAIT'],
        ]);

        if ($dejaReserve !== null) {
            throw new \DomainException("Vous avez déjà une réservation active pour cette œuvre.");
        }


        # creat the reservation
        $reservation = (new Reservation())
            ->setAdherent($adherent)
            ->setOeuvre($oeuvre)
            ->setSiteRetrait($siteRetrait)
            ->setDateReservation(new \DateTimeImmutable())
            ->setStatut('EN_ATTENTE');

        $this->em->persist($reservation);
        $this->em->flush();

        return $reservation;
    }
}