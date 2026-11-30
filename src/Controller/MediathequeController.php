<?php

namespace App\Controller;

use App\Entity\Oeuvre;
use App\Entity\Site;
use App\Repository\AdherentRepository;
use App\Repository\EmpruntRepository;
use App\Repository\ExemplaireRepository;
use App\Repository\OeuvreRepository;
use App\Repository\ReservationRepository;
use App\Repository\SiteRepository;
use App\Service\CirculationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MediathequeController extends AbstractController
{
    #[Route('/', name: 'app_catalogue', methods: ['GET'])]
    public function catalogue(
        Request $request,
        OeuvreRepository $oeuvreRepo,
        SiteRepository $siteRepo
    ): Response {
        $q = trim($request->query->getString('q'));
        $type = $request->query->getString('type');

        $qb = $oeuvreRepo->createQueryBuilder('o')
            ->leftJoin('o.editions', 'e')->addSelect('e')
            ->leftJoin('e.exemplaires', 'ex')->addSelect('ex')
            ->leftJoin('ex.site', 's')->addSelect('s');

        if ($q !== '') {
            $qb->andWhere('LOWER(o.title) LIKE :q OR LOWER(o.resume) LIKE :q OR e.isbn LIKE :q')
               ->setParameter('q', '%' . mb_strtolower($q) . '%');
        }

        if ($type !== '') {
            $qb->andWhere('o.type = :type')
               ->setParameter('type', $type);
        }

        $oeuvres = $qb->orderBy('o.title', 'ASC')->getQuery()->getResult();

        return $this->render('mediatheque/catalogue.html.twig', [
            'oeuvres' => $oeuvres,
            'sites' => $siteRepo->findAll(),
            'q' => $q,
            'type' => $type,
        ]);
    }

    #[Route('/reserver/{oeuvre}', name: 'app_oeuvre_reserver', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function reserver(
        Oeuvre $oeuvre,
        Request $request,
        SiteRepository $siteRepo,
        CirculationService $circulationService
    ): Response {
        $siteId = $request->request->getInt('site_id');
        $site = $siteRepo->find($siteId);

        if (!$site instanceof Site) {
            $this->addFlash('danger', 'Veuillez sélectionner un site de retrait valide.');
            return $this->redirectToRoute('app_catalogue');
        }

        try {
            /** @var \App\Entity\Adherent $adherent */
            $adherent = $this->getUser();
            $circulationService->reserver($adherent, $oeuvre, $site);
            $this->addFlash('success', sprintf('Réservation confirmée pour "%s" (retrait : %s).', $oeuvre->getTitle(), $site->getNom()));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_mon_espace');
    }

    #[Route('/mon-espace', name: 'app_mon_espace', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function monEspace(
        EmpruntRepository $empruntRepo,
        ReservationRepository $reservationRepo
    ): Response {
        /** @var \App\Entity\Adherent $adherent */
        $adherent = $this->getUser();

        $empruntsEnCours = $empruntRepo->findBy(
            ['adherent' => $adherent, 'dateRetourEffective' => null],
            ['dateRetourPrevue' => 'ASC']
        );

        $historique = $empruntRepo->createQueryBuilder('emp')
            ->where('emp.adherent = :adherent')
            ->andWhere('emp.dateRetourEffective IS NOT NULL')
            ->setParameter('adherent', $adherent)
            ->orderBy('emp.dateRetourEffective', 'DESC')
            ->getQuery()
            ->getResult();

        $reservations = $reservationRepo->findBy(
            ['adherent' => $adherent],
            ['dateReservation' => 'DESC']
        );

        return $this->render('mediatheque/mon_espace.html.twig', [
            'adherent' => $adherent,
            'empruntsEnCours' => $empruntsEnCours,
            'historique' => $historique,
            'reservations' => $reservations,
        ]);
    }

    #[Route('/guichet', name: 'app_guichet', methods: ['GET'])]
    #[IsGranted('ROLE_LIBRARIAN')]
    public function guichet(
        ExemplaireRepository $exemplaireRepo,
        AdherentRepository $adherentRepo,
        EmpruntRepository $empruntRepo
    ): Response {
        return $this->render('mediatheque/guichet.html.twig', [
            'exemplairesDisponibles' => $exemplaireRepo->findBy(['statut' => ['DISPONIBLE', 'RESERVE']]),
            'adherents' => $adherentRepo->findBy([], ['nom' => 'ASC']),
            'empruntsActifs' => $empruntRepo->findBy(['dateRetourEffective' => null], ['dateRetourPrevue' => 'ASC']),
        ]);
    }

    #[Route('/statistiques', name: 'app_stats', methods: ['GET'])]
    #[IsGranted('ROLE_LIBRARIAN')]
    public function statistiques(EntityManagerInterface $em): Response
    {
        $totalExemplaires = (int) $em->createQuery('SELECT COUNT(ex.id) FROM App\Entity\Exemplaire ex')->getSingleScalarResult();
        $totalEmprunts = (int) $em->createQuery('SELECT COUNT(emp.id) FROM App\Entity\Emprunt emp')->getSingleScalarResult();
        $tauxRotation = $totalExemplaires > 0 ? round($totalEmprunts / $totalExemplaires, 2) : 0;

        // Top 10 des œuvres les plus empruntées
        $plusEmpruntes = $em->createQuery(
            'SELECT o.title, o.type, COUNT(emp.id) AS total
             FROM App\Entity\Emprunt emp
             JOIN emp.exemplaire ex
             JOIN ex.edition ed
             JOIN ed.oeuvre o
             GROUP BY o.id
             ORDER BY total DESC'
        )->setMaxResults(10)->getResult();

        // Œuvres jamais empruntées
        $jamaisEmpruntes = $em->createQuery(
            'SELECT o FROM App\Entity\Oeuvre o
             WHERE o.id NOT IN (
                 SELECT DISTINCT o2.id FROM App\Entity\Emprunt emp
                 JOIN emp.exemplaire ex
                 JOIN ex.edition ed
                 JOIN ed.oeuvre o2
             )'
        )->getResult();

        return $this->render('mediatheque/stats.html.twig', [
            'totalExemplaires' => $totalExemplaires,
            'totalEmprunts' => $totalEmprunts,
            'tauxRotation' => $tauxRotation,
            'plusEmpruntes' => $plusEmpruntes,
            'jamaisEmpruntes' => $jamaisEmpruntes,
        ]);
    }
}