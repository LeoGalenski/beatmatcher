<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Document\AnalyticsEvent;
use App\Entity\DjProfile;
use App\Entity\Event;
use App\Entity\EventRequest;
use App\Entity\Genre;
use App\Entity\User;
use App\Service\AnalyticsTracker;
use App\Service\AnalyticsSummary;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use MongoDB\Collection;
use MongoDB\Driver\CursorInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StatisticsControllerTest extends WebTestCase
{
    private mixed $previousDatabaseUrl;
    private mixed $previousServerDatabaseUrl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousDatabaseUrl = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServerDatabaseUrl = $_SERVER['DATABASE_URL'] ?? null;
        // Une base en mémoire isole ces tests des données du développeur.
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///:memory:';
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

    public function testStatisticsCountAvailableEventsAndRecordEachVisit(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $em = $this->createSchema();

        $organizer = (new User())->setEmail('organizer@example.test')->setPasswordHash('test');
        $djUser = (new User())->setEmail('dj@example.test')->setPasswordHash('test');
        $profile = (new DjProfile())->setUser($djUser)->setStageName('Test DJ');
        $genre = (new Genre())->setName('House & Techno')->setSlug('house-techno')->setColor('#000000');
        foreach ([$organizer, $djUser, $profile, $genre] as $entity) {
            $em->persist($entity);
        }

        $future = new \DateTimeImmutable('+1 day');
        $available = (new Event())->setOrganizer($organizer)->setStartsAt($future);
        $hidden = (new Event())->setOrganizer($organizer)->setStartsAt($future)->hide();
        $booked = (new Event())->setOrganizer($organizer)->setStartsAt($future)->book($profile);
        $past = (new Event())->setOrganizer($organizer)->setStartsAt(new \DateTimeImmutable('-1 day'));
        foreach ([$available, $hidden, $booked, $past] as $event) {
            $em->persist($event);
        }
        $application = (new EventRequest())->setEvent($available)->setDjProfile($profile)
            ->setType(EventRequest::TYPE_APPLICATION)->setStatus(EventRequest::STATUS_PENDING);
        $proposal = (new EventRequest())->setEvent($available)->setDjProfile($profile)
            ->setType(EventRequest::TYPE_PROPOSAL)->setStatus(EventRequest::STATUS_PENDING);
        $pastRequest = (new EventRequest())->setEvent($past)->setDjProfile($profile)
            ->setType(EventRequest::TYPE_APPLICATION)->setStatus(EventRequest::STATUS_PENDING);
        $hiddenRequest = (new EventRequest())->setEvent($hidden)->setDjProfile($profile)
            ->setType(EventRequest::TYPE_PROPOSAL)->setStatus(EventRequest::STATUS_PENDING);
        $accepted = (new EventRequest())->setEvent($booked)->setDjProfile($profile)
            ->setType(EventRequest::TYPE_APPLICATION)->setStatus(EventRequest::STATUS_ACCEPTED);
        $refused = (new EventRequest())->setEvent($available)->setDjProfile($profile)
            ->setType(EventRequest::TYPE_APPLICATION)->setStatus(EventRequest::STATUS_REFUSED);
        foreach ([$application, $proposal, $pastRequest, $hiddenRequest, $accepted, $refused] as $eventRequest) {
            $em->persist($eventRequest);
        }
        $em->flush();

        $snapshots = [];
        $mongo = $this->createMock(DocumentManager::class);
        $mongo->expects(self::exactly(2))->method('persist')
            ->willReturnCallback(static function (AnalyticsEvent $event) use (&$snapshots): void {
                self::assertSame('stats.view', $event->getName());
                self::assertNull($event->getUserId());
                $snapshots[] = $event->getData();
            });
        $mongo->expects(self::exactly(2))->method('flush');
        self::getContainer()->set(AnalyticsTracker::class, new AnalyticsTracker($mongo, new NullLogger()));
        $this->configureSearchSummary($mongo, [
            ['_id' => 'event.search', 'count' => 5],
            ['_id' => 'dj.search', 'count' => 3],
        ], [
            ['_id' => 'house-techno', 'count' => 6],
            ['_id' => 'ancien-genre', 'count' => 2],
        ], [
            ['_id' => 'Festival', 'count' => 4],
            ['_id' => 'Club-bar', 'count' => 1],
        ]);

        $client->request('GET', '/stats');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#stats-users', '2');
        self::assertSelectorTextSame('#stats-djs', '1');
        self::assertSelectorTextSame('#stats-events', '1');
        self::assertSelectorTextSame('#stats-pending-requests', '4');
        self::assertSelectorTextSame('#stats-searches', '8');
        self::assertSelectorTextContains('.statistics-genres li:first-child', 'House & Techno');
        self::assertSelectorTextContains('.statistics-genres li:first-child', '6 recherches');
        self::assertSelectorTextContains('.statistics-genres li:last-child', 'ancien-genre');
        self::assertSelectorTextContains('.statistics-types li:first-child', 'Festival');
        self::assertSelectorTextContains('.statistics-types li:first-child', '4 recherches');
        self::assertSelectorTextContains('.statistics-types li:last-child', 'Club / bar');
        self::assertSelectorTextContains('.statistics-types li:last-child', '1 recherche');
        self::assertTrue($client->getResponse()->headers->hasCacheControlDirective('no-store'));

        $available->hide();
        $application->setStatus(EventRequest::STATUS_ACCEPTED);
        $proposal->setStatus(EventRequest::STATUS_REFUSED);
        $em->flush();
        $client->request('GET', '/stats');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#stats-events', '0');
        self::assertSelectorTextSame('#stats-pending-requests', '2');
        self::assertSelectorTextSame('#stats-searches', '8');
        self::assertSame([
            ['userCount' => 2, 'djCount' => 1, 'availableEventCount' => 1, 'pendingRequestCount' => 4],
            ['userCount' => 2, 'djCount' => 1, 'availableEventCount' => 0, 'pendingRequestCount' => 2],
        ], $snapshots);
    }

    public function testEmptyStatisticsRemainAvailableWhenMongoFails(): void
    {
        $client = self::createClient();
        $this->createSchema();

        $mongo = $this->createMock(DocumentManager::class);
        $mongo->expects(self::once())->method('persist');
        $mongo->expects(self::once())->method('flush')
            ->willThrowException(new \RuntimeException('MongoDB unavailable'));
        self::getContainer()->set(AnalyticsTracker::class, new AnalyticsTracker($mongo, new NullLogger()));
        $mongo->expects(self::once())->method('getDocumentCollection')
            ->willThrowException(new \RuntimeException('MongoDB unavailable'));
        self::getContainer()->set(AnalyticsSummary::class, new AnalyticsSummary($mongo));

        $client->request('GET', '/stats');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#stats-users', '0');
        self::assertSelectorTextSame('#stats-pending-requests', '0');
        self::assertSelectorTextSame('#stats-djs', '0');
        self::assertSelectorTextSame('#stats-events', '0');
        self::assertSelectorTextSame('#stats-searches', 'Indisponible');
        self::assertSelectorTextContains('.statistics-genres', 'temporairement indisponibles');
        self::assertSelectorTextContains('.statistics-types', 'temporairement indisponibles');
    }

    public function testNoRecordedSearchDisplaysZeroAndAnEmptyRanking(): void
    {
        $client = self::createClient();
        $this->createSchema();
        $mongo = $this->createMock(DocumentManager::class);
        $mongo->expects(self::once())->method('persist');
        $mongo->expects(self::once())->method('flush');
        self::getContainer()->set(AnalyticsTracker::class, new AnalyticsTracker($mongo, new NullLogger()));
        $this->configureSearchSummary($mongo, [], []);

        $client->request('GET', '/stats');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#stats-searches', '0');
        self::assertSelectorTextContains('.statistics-genres', 'Aucune recherche par genre');
        self::assertSelectorTextContains('.statistics-types', 'Aucune recherche par type');
    }

    private function configureSearchSummary(DocumentManager $mongo, array $targets, array $genres, array $types = []): void
    {
        $collection = $this->createStub(Collection::class);
        $results = [$targets, [], $genres, $types];
        $call = 0;
        $collection->method('aggregate')->willReturnCallback(function () use ($results, &$call): CursorInterface {
            $cursor = $this->createStub(CursorInterface::class);
            $cursor->method('toArray')->willReturn($results[$call++ % 4]);

            return $cursor;
        });
        $mongo->method('getDocumentCollection')->willReturn($collection);
        self::getContainer()->set(AnalyticsSummary::class, new AnalyticsSummary($mongo));
    }

    private function createSchema(): EntityManagerInterface
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('pdo_sqlite', $em->getConnection()->getParams()['driver']);
        self::assertTrue($em->getConnection()->getParams()['memory']);
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());

        return $em;
    }
}
