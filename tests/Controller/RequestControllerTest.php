<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\DjProfile;
use App\Entity\Event;
use App\Entity\EventRequest;
use App\Entity\User;
use App\Repository\EventRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Form;

final class RequestControllerTest extends WebTestCase
{
    private mixed $previousDatabaseUrl;
    private mixed $previousServerDatabaseUrl;
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $organizer;
    private User $djUser;
    private DjProfile $dj;
    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousDatabaseUrl = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServerDatabaseUrl = $_SERVER['DATABASE_URL'] ?? null;
        // Chaque test utilise sa propre base en mémoire, jamais les données locales.
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///:memory:';
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('pdo_sqlite', $this->em->getConnection()->getParams()['driver']);
        self::assertTrue($this->em->getConnection()->getParams()['memory']);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $this->organizer = (new User())->setEmail('organizer@example.test')->setPasswordHash('test');
        $this->djUser = (new User())->setEmail('dj@example.test')->setPasswordHash('test');
        $this->dj = (new DjProfile())->setUser($this->djUser)->setStageName('Test DJ');
        $this->djUser->setDjProfile($this->dj);
        $this->event = (new Event())->setOrganizer($this->organizer)
            ->setTitle('Test événement')->setStartsAt(new \DateTimeImmutable('+1 day'));
        foreach ([$this->organizer, $this->djUser, $this->dj, $this->event] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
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

    public static function directions(): iterable
    {
        yield 'candidature' => [EventRequest::TYPE_APPLICATION, EventRequest::TYPE_PROPOSAL];
        yield 'invitation' => [EventRequest::TYPE_PROPOSAL, EventRequest::TYPE_APPLICATION];
    }

    #[DataProvider('directions')]
    public function testOneSubmissionThenNoRepeatEvenAfterRefusal(string $type, string $opposite): void
    {
        $form = $this->openForm($type);
        $this->client->submit($form);
        $repository = $this->em->getRepository(EventRequest::class);
        self::assertSame(1, $repository->count([]));
        $created = $repository->findOneBy(['type' => $type]);
        self::assertNotNull($created);
        $details = '/request/'.$created->getId();
        self::assertResponseRedirects($details);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.surface', 'En attente de réponse');
        self::assertSelectorExists('.request-cancel');

        // Même POST répété : le contrôle serveur empêche une deuxième ligne.
        $this->client->request('POST', $this->formUrl($type), $form->getPhpValues());
        self::assertResponseRedirects($details);
        self::assertSame(1, $repository->count([]));
        $this->client->followRedirect();
        self::assertSelectorTextContains('.surface', 'En attente de réponse');
        self::assertSelectorNotExists('.request-accept');
        self::assertSelectorNotExists('.request-refuse');

        // L'émetteur ne peut pas répondre, même en appelant directement la route.
        $this->client->request('POST', '/requests/'.$created->getId().'/accept');
        self::assertResponseStatusCodeSame(403);

        $recipient = $type === EventRequest::TYPE_APPLICATION ? $this->organizer : $this->djUser;
        $this->client->loginUser($recipient);
        $crawler = $this->client->request('GET', $details);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.request-accept');
        self::assertSelectorExists('.request-refuse');
        $token = $crawler->filter('.request-actions input[name="_token"]')->attr('value');
        $this->client->request('POST', '/requests/'.$created->getId().'/refuse', ['_token' => $token]);
        self::assertResponseRedirects();
        $created = $repository->find($created->getId());
        self::assertSame(EventRequest::STATUS_REFUSED, $created->getStatus());
        $this->client->request('GET', $details);
        self::assertSelectorTextContains('.surface', 'Refusée');
        self::assertSelectorNotExists('.request-accept');

        $this->loginSender($type);
        $this->client->request('POST', $this->formUrl($type), $form->getPhpValues());
        self::assertResponseRedirects($details);
        self::assertSame(1, $repository->count([]));

        // Le refus autorise encore une première démarche dans l'autre sens.
        $this->client->submit($this->openForm($opposite));
        self::assertSame(2, $repository->count([]));
        $pending = $repository->findOneBy(['status' => EventRequest::STATUS_PENDING]);
        self::assertResponseRedirects('/request/'.$pending->getId());
        self::assertSame($opposite, $pending->getType());
        // La nouvelle demande en attente prime sur l'ancienne demande refusée.
        self::assertSame($pending->getId(), $repository->findBlockingRequest($this->event, $this->dj, $type)->getId());
    }

    #[DataProvider('directions')]
    public function testOldFormCannotSubmitAfterAnOppositeRequestArrives(string $type, string $opposite): void
    {
        $form = $this->openForm($type);
        $existing = $this->saveRequest($opposite);
        $this->client->submit($form);
        self::assertResponseRedirects('/request/'.$existing->getId());
        self::assertSame(1, $this->em->getRepository(EventRequest::class)->count([]));
    }

    #[DataProvider('directions')]
    public function testBothInterfacesShowExistingPendingRequest(string $type, string $opposite): void
    {
        $existing = $this->saveRequest($type);
        $this->client->loginUser($this->djUser);
        $this->client->request('GET', '/events/'.$this->event->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('a[href="'.$this->formUrl(EventRequest::TYPE_APPLICATION).'"]');
        self::assertSelectorExists('.account-actions a[href="/request/'.$existing->getId().'"]');
        self::assertSelectorTextContains('.account-actions', $type === EventRequest::TYPE_APPLICATION
            ? 'Vous avez déjà candidaté' : 'Vous avez une invitation en attente');

        $this->client->loginUser($this->organizer);
        $this->client->request('GET', $this->formUrl(EventRequest::TYPE_PROPOSAL));
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="event_id"][disabled]');
        self::assertSelectorExists('button[type="submit"][disabled]');
        self::assertSelectorExists('a[href="/request/'.$existing->getId().'"]');

        // Un autre événement reste sélectionnable pour ce même DJ.
        $other = (new Event())->setOrganizer($this->em->find(User::class, $this->organizer->getId()))->setTitle('Autre événement')
            ->setStartsAt(new \DateTimeImmutable('+2 days'));
        $this->em->persist($other);
        $this->em->flush();
        $this->client->request('GET', $this->formUrl(EventRequest::TYPE_PROPOSAL));
        self::assertSelectorExists('input[value="'.$this->event->getId().'"][disabled]');
        self::assertSelectorExists('input[value="'.$other->getId().'"]:not([disabled])');
        self::assertSelectorExists('button[type="submit"]:not([disabled])');
    }

    public function testRefusedDirectionsAndDifferentDjStayIndependent(): void
    {
        $application = $this->saveRequest(EventRequest::TYPE_APPLICATION, EventRequest::STATUS_REFUSED);
        $proposal = $this->saveRequest(EventRequest::TYPE_PROPOSAL, EventRequest::STATUS_REFUSED);
        $repository = $this->em->getRepository(EventRequest::class);
        self::assertInstanceOf(EventRequestRepository::class, $repository);
        self::assertSame($application->getId(), $repository->findBlockingRequest($this->event, $this->dj, EventRequest::TYPE_APPLICATION)->getId());
        self::assertSame($proposal->getId(), $repository->findBlockingRequest($this->event, $this->dj, EventRequest::TYPE_PROPOSAL)->getId());

        $otherUser = (new User())->setEmail('other@example.test')->setPasswordHash('test');
        $otherDj = (new DjProfile())->setUser($otherUser)->setStageName('Autre DJ');
        $this->em->persist($otherUser);
        $this->em->persist($otherDj);
        $this->em->flush();
        self::assertNull($repository->findBlockingRequest($this->event, $otherDj, EventRequest::TYPE_APPLICATION));
        self::assertNull($repository->findBlockingRequest($this->event, $otherDj, EventRequest::TYPE_PROPOSAL));
    }

    #[DataProvider('directions')]
    public function testOnlySenderCanCancelThenSendAgain(string $type, string $opposite): void
    {
        $existing = $this->saveRequest($type);
        $id = $existing->getId();
        $details = '/request/'.$id;
        $cancel = '/requests/'.$id.'/cancel';
        $repository = $this->em->getRepository(EventRequest::class);

        $this->loginSender($type);
        $crawler = $this->client->request('GET', $details);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.request-cancel');
        self::assertSelectorNotExists('.request-accept');
        $token = $crawler->selectButton('Annuler ma demande')->form()->getPhpValues()['_token'];

        $recipient = $type === EventRequest::TYPE_APPLICATION ? $this->organizer : $this->djUser;
        $this->client->loginUser($recipient);
        $this->client->request('GET', $details);
        self::assertSelectorNotExists('.request-cancel');
        $this->client->request('POST', $cancel, ['_token' => $token]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(EventRequest::STATUS_PENDING, $repository->find($id)->getStatus());

        $outsider = (new User())->setEmail('outsider@example.test')->setPasswordHash('test');
        $this->em->persist($outsider);
        $this->em->flush();
        $this->client->loginUser($outsider);
        $this->client->request('POST', $cancel, ['_token' => $token]);
        self::assertResponseStatusCodeSame(403);

        $this->loginSender($type);
        $crawler = $this->client->request('GET', $details);
        $cancelForm = $crawler->selectButton('Annuler ma demande')->form();
        $this->client->request('POST', $cancel, ['_token' => 'invalid']);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(EventRequest::STATUS_PENDING, $repository->find($id)->getStatus());
        $this->client->request('GET', $cancel);
        self::assertResponseStatusCodeSame(405);
        $this->client->submit($cancelForm);
        self::assertResponseRedirects($details);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.surface', 'Annulée');
        self::assertSelectorNotExists('.request-cancel');
        self::assertSelectorNotExists('.request-accept');
        self::assertSame(1, $repository->count([]));
        self::assertSame(0, $repository->count(['status' => EventRequest::STATUS_PENDING]));
        self::assertSame(0, $repository->countPendingForUser($recipient));
        self::assertSame(Event::STATUS_AVAILABLE, $this->em->find(Event::class, $this->event->getId())->getStatus());

        // Une ancienne page ne permet plus de répondre à la demande annulée.
        $this->client->loginUser($recipient);
        foreach (['accept', 'refuse'] as $action) {
            $this->client->request('POST', '/requests/'.$id.'/'.$action, ['_token' => $token]);
            self::assertResponseStatusCodeSame(403);
        }
        self::assertSame(EventRequest::STATUS_CANCELLED, $repository->find($id)->getStatus());

        $this->client->loginUser($this->djUser);
        $this->client->request('GET', '/events/'.$this->event->getId());
        self::assertSelectorExists('a[href="'.$this->formUrl(EventRequest::TYPE_APPLICATION).'"]');
        $this->client->loginUser($this->organizer);
        $this->client->request('GET', $this->formUrl(EventRequest::TYPE_PROPOSAL));
        self::assertSelectorExists('input[name="event_id"]:not([disabled])');
        self::assertSelectorExists('button[type="submit"]:not([disabled])');

        // Même émetteur, même couple : nouvelle demande possible, historique conservé.
        $this->client->submit($this->openForm($type));
        self::assertSame(2, $repository->count([]));
        self::assertSame(1, $repository->count(['status' => EventRequest::STATUS_PENDING]));
        self::assertSame(EventRequest::STATUS_CANCELLED, $repository->find($id)->getStatus());
        $new = $repository->findBlockingRequest($this->event, $this->dj, $opposite);
        self::assertResponseRedirects('/request/'.$new->getId());
        self::assertNotSame($id, $new->getId());
        self::assertSame(EventRequest::STATUS_PENDING, $new->getStatus());

        $history = $type === EventRequest::TYPE_APPLICATION ? '/account/dj/my-applications' : '/account/my-proposals';
        $this->client->request('GET', $history);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('a.card[href="'.$details.'"]', 'Annulée');
    }

    public static function closedRequests(): iterable
    {
        foreach ([EventRequest::TYPE_APPLICATION, EventRequest::TYPE_PROPOSAL] as $type) {
            foreach ([EventRequest::STATUS_ACCEPTED, EventRequest::STATUS_REFUSED, EventRequest::STATUS_CANCELLED] as $status) {
                yield $type.' '.$status => [$type, $status];
            }
        }
    }

    #[DataProvider('closedRequests')]
    public function testStaleCancelFormCannotChangeAClosedRequest(string $type, string $status): void
    {
        $existing = $this->saveRequest($type);
        $id = $existing->getId();
        $this->loginSender($type);
        $crawler = $this->client->request('GET', '/request/'.$id);
        $form = $crawler->selectButton('Annuler ma demande')->form();
        $repository = $this->em->getRepository(EventRequest::class);
        $repository->find($id)->setStatus($status);
        $this->em->flush();
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(403);
        self::assertSame($status, $repository->find($id)->getStatus());
        $this->client->request('GET', '/request/'.$id);
        self::assertSelectorNotExists('.request-cancel');
    }

    #[DataProvider('directions')]
    public function testSenderCanWithdrawPendingRequestForPastEvent(string $type, string $opposite): void
    {
        $existing = $this->saveRequest($type);
        $this->event->setStartsAt(new \DateTimeImmutable('-1 day'));
        $this->em->flush();
        $this->loginSender($type);
        $crawler = $this->client->request('GET', '/request/'.$existing->getId());
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton('Annuler ma demande')->form());
        self::assertResponseRedirects('/request/'.$existing->getId());
        self::assertSame(EventRequest::STATUS_CANCELLED, $this->em->find(EventRequest::class, $existing->getId())->getStatus());
        self::assertSame(0, $this->em->getRepository(EventRequest::class)->count(['status' => EventRequest::STATUS_PENDING]));
    }

    private function openForm(string $type): Form
    {
        $this->loginSender($type);
        $crawler = $this->client->request('GET', $this->formUrl($type));
        self::assertResponseIsSuccessful();
        $button = $type === EventRequest::TYPE_APPLICATION ? 'Envoyer la candidature' : "Envoyer l'invitation";
        $form = $crawler->selectButton($button)->form(['event_request[message]' => 'Un message de test.']);
        if ($type === EventRequest::TYPE_PROPOSAL) {
            $form['event_id']->select($this->event->getId());
        }

        return $form;
    }

    private function loginSender(string $type): void
    {
        $this->client->loginUser($type === EventRequest::TYPE_APPLICATION ? $this->djUser : $this->organizer);
    }

    private function formUrl(string $type): string
    {
        return $type === EventRequest::TYPE_APPLICATION
            ? '/events/'.$this->event->getId().'/apply'
            : '/djs/'.$this->dj->getId().'/propose';
    }

    private function saveRequest(string $type, string $status = EventRequest::STATUS_PENDING): EventRequest
    {
        $request = (new EventRequest())
            ->setEvent($this->em->find(Event::class, $this->event->getId()))
            ->setDjProfile($this->em->find(DjProfile::class, $this->dj->getId()))
            ->setType($type)->setStatus($status)->setMessage('Demande existante');
        $this->em->persist($request);
        $this->em->flush();

        return $request;
    }
}
