<?php
declare(strict_types=1);
namespace App\Tests\Controller;

use App\Entity\{Genre, User, DjProfile, Event, EventRequest};
use App\Service\{AnalyticsSummary, AnalyticsTracker};
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use MongoDB\Collection;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StatisticsControllerTest extends WebTestCase
{
    private mixed $previousUrl;
    private mixed $previousServerUrl;
    protected function setUp(): void
    {
        parent::setUp();
        $this->previousUrl = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServerUrl = $_SERVER['DATABASE_URL'] ?? null;
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///:memory:';
    }
    protected function tearDown(): void
    {
        parent::tearDown();
        if ($this->previousUrl === null) { unset($_ENV['DATABASE_URL']); } else { $_ENV['DATABASE_URL'] = $this->previousUrl; }
        if ($this->previousServerUrl === null) { unset($_SERVER['DATABASE_URL']); } else { $_SERVER['DATABASE_URL'] = $this->previousServerUrl; }
    }
    private function schema(): EntityManagerInterface
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertTrue($em->getConnection()->getParams()['memory']);
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
        return $em;
    }
    private function mongo(Collection $collection): void
    {
        $dm = $this->createMock(DocumentManager::class);
        $dm->expects(self::never())->method('persist');
        $dm->method('getDocumentCollection')->willReturn($collection);
        self::getContainer()->set(AnalyticsSummary::class, new AnalyticsSummary($dm));
        self::getContainer()->set(AnalyticsTracker::class, new AnalyticsTracker($dm, new NullLogger()));
    }
    public function testTablesIncludeAllGenresAndTypesAndVisitsNeverWrite(): void
    {
        $client = self::createClient(); $client->disableReboot();
        $em = $this->schema();
        $genres = [];
        for ($i = 0; $i < 12; ++$i) {
            $g = (new Genre())->setName(sprintf('Genre %02d', $i))->setSlug('genre-'.$i)->setColor('#000000');
            $em->persist($g); $genres[] = $g;
        }
        $user = (new User())->setEmail('test@example.test')->setPasswordHash('test');
        $dj = (new DjProfile())->setUser($user)->setStageName('DJ');
        $event = (new Event())->setOrganizer($user)->setStartsAt(new \DateTimeImmutable('+1 day'));
        $pending = (new EventRequest())->setEvent($event)->setDjProfile($dj)->setType('application')->setStatus('pending');
        $cancelled = (new EventRequest())->setEvent($event)->setDjProfile($dj)->setType('application')->setStatus(EventRequest::STATUS_CANCELLED);
        foreach ([$user, $dj, $event, $pending, $cancelled] as $e) { $em->persist($e); }
        $em->flush();
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::never())->method('updateOne');
        $collection->method('findOne')->willReturn([
            'searches' => ['dj' => 3, 'event' => 5],
            'genres' => ['g'.$genres[0]->getId() => ['dj' => 2, 'event' => 4]],
            'types' => ['Festival' => 3],
        ]);
        $this->mongo($collection);
        $client->request('GET', '/stats');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#stats-users', '1');
        self::assertSelectorTextSame('#stats-djs', '1');
        self::assertSelectorTextSame('#stats-events', '1');
        self::assertSelectorTextSame('#stats-pending-requests', '1');
        self::assertSelectorTextSame('#stats-searches', '8');
        self::assertSelectorCount(12, '.statistics-genres tbody tr');
        self::assertSelectorCount(8, '.statistics-types tbody tr');
        self::assertSelectorTextSame('.statistics-genres tbody tr:first-child td:first-of-type', '2');
        self::assertSelectorTextSame('.statistics-genres tbody tr:first-child td:last-child', '4');
        self::assertSelectorTextSame('.statistics-genres tbody tr:last-child td:last-child', '0');
        self::assertSelectorTextSame('.statistics-types tbody tr:nth-child(5) td', '3');
        self::assertTrue($client->getResponse()->headers->hasCacheControlDirective('no-store'));
        $event->book($dj); $pending->setStatus('refused'); $em->flush();
        $client->request('GET', '/stats');
        self::assertSelectorTextSame('#stats-events', '0');
        self::assertSelectorTextSame('#stats-pending-requests', '0');
        self::assertSelectorTextSame('#stats-searches', '8');
    }
    public function testMongoFailureDisplaysUnavailableNotZero(): void
    {
        $client = self::createClient(); $this->schema();
        $collection = $this->createStub(Collection::class);
        $collection->method('findOne')->willThrowException(new \RuntimeException('offline'));
        $this->mongo($collection);
        $client->request('GET', '/stats');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#stats-users', '0');
        self::assertSelectorTextSame('#stats-searches', 'Indisponible');
        self::assertSelectorTextContains('.statistics-types', 'temporairement indisponibles');
    }
    public function testNoSearchShowsAllTypesAtZero(): void
    {
        $client = self::createClient(); $this->schema();
        $collection = $this->createStub(Collection::class);
        $collection->method('findOne')->willReturn(null); $this->mongo($collection);
        $client->request('GET', '/stats');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#stats-searches', '0');
        self::assertSelectorCount(8, '.statistics-types tbody tr');
        self::assertSelectorTextSame('.statistics-types tbody tr:first-child td', '0');
    }
    public function testValidSearchesCountEvenWithoutResultsButInvalidFormsDoNot(): void
    {
        $client = self::createClient(); $client->disableReboot(); $em = $this->schema();
        $genre = (new Genre())->setName('Techno')->setSlug('techno')->setColor('#000');
        $em->persist($genre); $em->flush();
        $collection = $this->createMock(Collection::class);
        $writes = [];
        $collection->expects(self::exactly(3))->method('updateOne')->willReturnCallback(function ($filter, $update, $options) use (&$writes) {
            $writes[] = $update['$inc'];
            return $this->createStub(\MongoDB\UpdateResult::class);
        });
        $this->mongo($collection);
        $client->request('GET', '/events');
        $client->request('GET', '/events', ['search_event' => ['genres' => [$genre->getId()], 'types' => ['Festival']]]);
        self::assertResponseIsSuccessful();
        $client->request('GET', '/events', ['search_event' => ['types' => ['Festival']]]);
        $client->request('GET', '/djs', ['search_dj' => ['genres' => [$genre->getId()]]]);
        self::assertResponseIsSuccessful();
        $client->request('GET', '/events', ['search_event' => ['types' => ['not-a-type']]]);
        self::assertSame([
            ['searches.event' => 1, 'genres.g'.$genre->getId().'.event' => 1, 'types.Festival' => 1],
            ['searches.event' => 1, 'types.Festival' => 1],
            ['searches.dj' => 1, 'genres.g'.$genre->getId().'.dj' => 1],
        ], $writes);
    }
}
