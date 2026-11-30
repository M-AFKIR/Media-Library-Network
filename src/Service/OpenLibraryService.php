<?php

namespace App\Service;

use App\Entity\Contributeur;
use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Oeuvre;
use App\Entity\Site;
use App\Repository\ContributeurRepository;
use App\Repository\EditionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class OpenLibraryService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly EntityManagerInterface $em,
        private readonly EditionRepository $editionRepository,
        private readonly ContributeurRepository $contributeurRepository,
    ) {
    }

    /**
     * Importe un ou plusieurs ISBN depuis Open Library.
     * Retourne un rapport ['created' => [...], 'skipped' => [...], 'not_found' => [...]].
     */
    public function importIsbns(array $rawIsbns, Site $site, string $typeSupport = 'LIVRE'): array
    {
        $report = [
            'created' => [],
            'skipped' => [],
            'not_found' => [],
        ];

        // Nettoyer et dédoublonner les ISBN saisis
        $cleanIsbns = [];
        foreach ($rawIsbns as $raw) {
            $isbn = preg_replace('/[^0-9Xx]/', '', trim($raw));
            if ($isbn !== '') {
                $cleanIsbns[$isbn] = true;
            }
        }
        $isbnList = array_keys($cleanIsbns);

        if ($isbnList === []) {
            return $report;
        }

        // Vérifier les ISBN déjà présents en base (import non destructif)
        $toFetch = [];
        foreach ($isbnList as $isbn) {
            if ($this->editionRepository->findOneBy(['isbn' => $isbn]) !== null) {
                $report['skipped'][] = $isbn . ' (déjà présent dans le catalogue)';
            } else {
                $toFetch[] = $isbn;
            }
        }

        if ($toFetch === []) {
            return $report;
        }

        // Appel groupé à l'API Open Library (bibkeys=ISBN:...,ISBN:...)
        $bibkeys = implode(',', array_map(fn (string $i) => 'ISBN:' . $i, $toFetch));
        $response = $this->httpClient->request('GET', 'https://openlibrary.org/api/books', [
            'query' => [
                'bibkeys' => $bibkeys,
                'format' => 'json',
                'jscmd' => 'data',
            ],
            'timeout' => 15,
        ]);

        $data = $response->toArray(false);

        foreach ($toFetch as $isbn) {
            $key = 'ISBN:' . $isbn;
            if (!isset($data[$key])) {
                $report['not_found'][] = $isbn;
                continue;
            }

            $book = $data[$key];
            $titre = $book['title'] ?? ('Document ISBN ' . $isbn);
            $editeur = $book['publishers'][0]['name'] ?? 'Éditeur inconnu';
            $couverture = $book['cover']['medium'] ?? $book['cover']['small'] ?? null;

            $annee = null;
            if (!empty($book['publish_date']) && preg_match('/\b(1\d{3}|20\d{2})\b/', $book['publish_date'], $m)) {
                $annee = (int) $m[1];
            }

            $oeuvre = (new Oeuvre())
                ->setTitle($titre)
                ->setType($typeSupport)
                ->setResume($book['notes'] ?? ($book['subtitle'] ?? 'Fiche importée via Open Library.'));
            $this->em->persist($oeuvre);

            // Auteurs
            $authors = $book['authors'] ?? [['name' => 'Auteur inconnu']];
            foreach ($authors as $authorData) {
                $nomAuteur = trim($authorData['name'] ?? '');
                if ($nomAuteur === '') {
                    continue;
                }
                $contributeur = $this->contributeurRepository->findOneBy(['nom' => $nomAuteur]);
                if ($contributeur === null) {
                    $contributeur = (new Contributeur())->setNom($nomAuteur);
                    $this->em->persist($contributeur);
                }
                $contribution = (new Contribution())
                    ->setOeuvre($oeuvre)
                    ->setContributeur($contributeur)
                    ->setRole('AUTEUR');
                $this->em->persist($contribution);
            }

            $edition = (new Edition())
                ->setOeuvre($oeuvre)
                ->setIsbn($isbn)
                ->setEditeur($editeur)
                ->setAnneePublication($annee ?? (int) date('Y'))
                ->setCouvertureUrl($couverture);
            $this->em->persist($edition);

            // Créer un premier exemplaire disponible sur le site choisi
            $exemplaire = (new Exemplaire())
                ->setEdition($edition)
                ->setSite($site)
                ->setCodeBarre('OL-' . substr($isbn, -6) . '-' . random_int(10, 99))
                ->setStatut('DISPONIBLE');
            $this->em->persist($exemplaire);

            $report['created'][] = sprintf('%s — %s (%s)', $isbn, $titre, $editeur);
        }

        $this->em->flush();

        return $report;
    }
}