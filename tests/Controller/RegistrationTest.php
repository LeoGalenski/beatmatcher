<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RegistrationTest extends WebTestCase
{
    private mixed $previousDatabaseUrl;
    private mixed $previousServerDatabaseUrl;
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousDatabaseUrl = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServerDatabaseUrl = $_SERVER['DATABASE_URL'] ?? null;

        // Une base temporaire vide, sans utiliser les comptes de MariaDB.
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///:memory:';
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('pdo_sqlite', $this->em->getConnection()->getParams()['driver']);
        self::assertTrue($this->em->getConnection()->getParams()['memory']);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if ($this->previousDatabaseUrl === null) {
            unset($_ENV['DATABASE_URL']);
        } else {
            $_ENV['DATABASE_URL'] = $this->previousDatabaseUrl;
        }
        if ($this->previousServerDatabaseUrl === null) {
            unset($_SERVER['DATABASE_URL']);
        } else {
            $_SERVER['DATABASE_URL'] = $this->previousServerDatabaseUrl;
        }
    }

    public function testValidRegistrationCreatesAccount(): void
    {
        $email = 'nouveau@example.test';

        // Ouvrir et remplir le formulaire comme un nouvel utilisateur.
        $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Créer mon compte', [
            'registration[email]' => $email,
            'registration[plainPassword]' => 'Test1234!',
        ]);

        // L'inscription réussie renvoie vers la connexion.
        self::assertResponseRedirects('/login');

        // Relire la base, plutôt que les objets conservés en mémoire par Doctrine.
        $this->em->clear();
        $users = $this->em->getRepository(User::class);
        self::assertSame(1, $users->count([]));
        self::assertNotNull($users->findOneBy(['email' => $email]));
    }
}
