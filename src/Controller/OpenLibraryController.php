<?php

namespace App\Controller;

use App\Repository\SiteRepository;
use App\Service\OpenLibraryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

# the admin and the librarian have this privilige
#[IsGranted('ROLE_LIBRARIAN')]
class OpenLibraryController extends AbstractController
{
    #[Route('/import-isbn', name: 'app_openlibrary_import', methods: ['GET', 'POST'])]
    public function import(
        Request $request,
        SiteRepository $siteRepository,
        OpenLibraryService $openLibraryService
    ): Response {
        $sites = $siteRepository->findAll();
        $report = null;

        if ($request->isMethod('POST')) {
            $siteId = $request->request->getInt('site_id');
            $typeSupport = $request->request->getString('type', 'LIVRE');
            $rawInput = $request->request->getString('isbns');

            $site = $siteRepository->find($siteId);
            if ($site === null) {
                $this->addFlash('danger', 'Veuillez choisir un site de destination.');
            } else {
                // Découper par retour à la ligne, virgule ou point-virgule (unitaire ou par lot)
                $isbnLines = preg_split('/[\r\n,;]+/', $rawInput) ?: [];
                try {
                    $report = $openLibraryService->importIsbns($isbnLines, $site, $typeSupport);
                    $this->addFlash('success', sprintf('%d fiche(s) importée(s) depuis Open Library.', count($report['created'])));
                } catch (\Throwable $e) {
                    $this->addFlash('danger', 'Erreur lors de la communication avec Open Library : ' . $e->getMessage());
                }
            }
        }

        return $this->render('mediatheque/import_isbn.html.twig', [
            'sites' => $sites,
            'report' => $report,
        ]);
    }
}