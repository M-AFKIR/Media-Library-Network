<?php

namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\FormuleAbonnement;
use App\Entity\Oeuvre;
use App\Entity\Site;
use App\Service\CirculationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class CirculationServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private CirculationService $circulationService;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->circulationService = $container->get(CirculationService::class);
    }

    private function createTestContext(int $maxEmprunts = 2): array
    {
        $site = (new Site())->setNom('Site Test')->setAdresse('Rue Test');
        $formule = (new FormuleAbonnement())
            ->setNom('Test Plan')
            ->setMaxEmpruntsSimultanes($maxEmprunts)
            ->setDureeEmpruntJours(14)
            ->setTarifAnnuel('100.00');

        $adherent1 = (new Adherent())
            ->setEmail('test1_' . uniqid() . '@example.ma')
            ->setPassword('hash')
            ->setRoles(['ROLE_USER'])
            ->setNom('Test')
            ->setPrenom('User1')
            ->setNumeroCarte('CARD-' . uniqid())
            ->setPenalitesDues('0.00')
            ->setFormule($formule);

        $adherent2 = (new Adherent())
            ->setEmail('test2_' . uniqid() . '@example.ma')
            ->setPassword('hash')
            ->setRoles(['ROLE_USER'])
            ->setNom('Test')
            ->setPrenom('User2')
            ->setNumeroCarte('CARD-' . uniqid())
            ->setPenalitesDues('0.00')
            ->setFormule($formule);

        $oeuvre = (new Oeuvre())->setTitle('Livre Test')->setType('LIVRE');
        $edition = (new Edition())
            ->setOeuvre($oeuvre)
            ->setIsbn('978' . random_int(1000000000, 9999999999))
            ->setEditeur('Test Ed')
            ->setAnneePublication(2024);;

        $copy1 = (new Exemplaire())->setEdition($edition)->setSite($site)->setCodeBarre('CB-' . uniqid())->setStatut('DISPONIBLE');
        $copy2 = (new Exemplaire())->setEdition($edition)->setSite($site)->setCodeBarre('CB-' . uniqid())->setStatut('DISPONIBLE');

        foreach ([$site, $formule, $adherent1, $adherent2, $oeuvre, $edition, $copy1, $copy2] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        return [$site, $adherent1, $adherent2, $oeuvre, $copy1, $copy2];
    }

    public function testQuotaEmpruntEstRespecte(): void
    {
        [, $adherent1, , , $copy1, $copy2] = $this->createTestContext(maxEmprunts: 1);

        $this->circulationService->emprunter($adherent1, $copy1);
        $this->assertSame('EMPRUNTE', $copy1->getStatut());

        $this->expectException(\DomainException::class);
        $this->circulationService->emprunter($adherent1, $copy2);
    }

    public function testFileAttenteReservationEtBlocageProlongation(): void
    {
        [$site, $adherent1, $adherent2, $oeuvre, $copy1] = $this->createTestContext(maxEmprunts: 3);

        // User 1 emprunte l'exemplaire
        $emprunt = $this->circulationService->emprunter($adherent1, $copy1);

        // User 2 réserve l'œuvre
        $reservation = $this->circulationService->reserver($adherent2, $oeuvre, $site);

        // User 1 tente de prolonger -> doit être bloqué car User 2 attend
        try {
            $this->circulationService->prolonger($emprunt);
            $this->fail('La prolongation aurait dû être refusée.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('réservé', $e->getMessage());
        }

        // User 1 retourne l'exemplaire -> doit être mis de côté pour User 2
        $this->circulationService->retourner($emprunt);
        $this->assertSame('RESERVE', $copy1->getStatut());
        $this->assertSame('PRETE_AU_RETRAIT', $reservation->getStatut());
    }

    public function testCalculPenaliteRetard(): void
    {
        [, $adherent1, , , $copy1] = $this->createTestContext();

        $emprunt = $this->circulationService->emprunter($adherent1, $copy1);
        // Simuler une date de retour prévue dépassée de 3 jours
        $emprunt->setDateRetourPrevue((new \DateTimeImmutable())->modify('-3 days'));
        $this->em->flush();

        $this->circulationService->retourner($emprunt);

        $this->assertSame('6.00', $emprunt->getPenaliteCalculee());
        $this->assertSame('6.00', $adherent1->getPenalitesDues());
    }
}