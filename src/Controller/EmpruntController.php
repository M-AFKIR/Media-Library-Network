<?php

namespace App\Controller;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Exemplaire;
use App\Service\CirculationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/circulation')]
class EmpruntController extends AbstractController
{
    #[Route('/emprunter/{exemplaire}/{adherent}', name: 'app_circulation_emprunter', methods: ['POST'])]
    #[IsGranted('ROLE_LIBRARIAN')]
    public function borrow(Exemplaire $exemplaire, Adherent $adherent, CirculationService $service): Response
    {
        try {
            $emprunt = $service->emprunter($adherent, $exemplaire);
            $this->addFlash('success', sprintf('Emprunt enregistré jusqu’au %s.', $emprunt->getDateRetourPrevue()->format('d/m/Y')));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_exemplaire_index');
    }

    #[Route('/retourner/{emprunt}', name: 'app_circulation_retourner', methods: ['POST'])]
    #[IsGranted('ROLE_LIBRARIAN')]
    public function returnCopy(Emprunt $emprunt, CirculationService $service): Response
    {
        try {
            $service->retourner($emprunt);
            $this->addFlash('success', 'Retour enregistré avec succès.');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_exemplaire_index');
    }

    #[Route('/prolonger/{emprunt}', name: 'app_circulation_prolonger', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function renew(Emprunt $emprunt, CirculationService $service): Response
    {
        try {
            $emprunt = $service->prolonger($emprunt);
            $this->addFlash('success', sprintf('Emprunt prolongé jusqu’au %s.', $emprunt->getDateRetourPrevue()->format('d/m/Y')));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_exemplaire_index');
    }

    # the admin or the librarian is the one who can report an incident
    #[Route('/incident/{exemplaire}', name: 'app_circulation_incident', methods: ['POST'])]
    #[IsGranted('ROLE_LIBRARIAN')]
    public function reportIncident(Exemplaire $exemplaire, Request $request, CirculationService $service): Response
    {
        $statut = $request->request->getString('statut', 'PERDU');
        try {
            $service->declarerPerduOuAbime($exemplaire, $statut);
            $this->addFlash('warning', sprintf('Exemplaire %s marqué comme %s.', $exemplaire->getCodeBarre(), $statut));
        } catch (\Throwable $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_exemplaire_index');
    }
}