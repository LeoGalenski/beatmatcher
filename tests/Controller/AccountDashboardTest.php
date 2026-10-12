<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\DjProfile;
use App\Entity\Event;
use App\Entity\EventRequest;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccountDashboardTest extends WebTestCase
{
    private mixed $previousUrl;
    private mixed $previousServerUrl;
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $owner;
    private User $other;
    private DjProfile $dj;
    private DjProfile $otherDj;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousUrl = $_ENV['DATABASE_URL'] ?? null;
        $this->previousServerUrl = $_SERVER['DATABASE_URL'] ?? null;
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///:memory:';
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertTrue($this->em->getConnection()->getParams()['memory']);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        $this->owner = $this->user('owner@example.test');
        $this->other = $this->user('other@example.test');
        $this->dj = $this->profile($this->owner, 'Mon DJ');
        $this->otherDj = $this->profile($this->other, 'Autre DJ');
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if ($this->previousUrl === null) { unset($_ENV['DATABASE_URL']); }
        else { $_ENV['DATABASE_URL'] = $this->previousUrl; }
        if ($this->previousServerUrl === null) { unset($_SERVER['DATABASE_URL']); }
        else { $_SERVER['DATABASE_URL'] = $this->previousServerUrl; }
    }

    public function testOrganizerSeesThreeUpcomingEventsAndActiveRequestsOnly(): void
    {
        $event = $this->event($this->owner, 'Premier publié', '+1 day');
        $this->event($this->owner, 'Deuxième publié', '+2 days');
        $booked = $this->event($this->owner, 'Troisième réservé', '+3 days');
        $booked->book($this->otherDj);
        $this->event($this->owner, 'Quatrième événement', '+4 days');
        $past = $this->event($this->owner, 'Ancien événement', '-1 day');
        $foreign = $this->event($this->other, 'Événement privé autre', '+1 day');
        foreach ([EventRequest::TYPE_PROPOSAL, EventRequest::TYPE_APPLICATION] as $type) {
            for ($i = 1; $i <= 4; ++$i) {
                $this->request($event, $this->otherDj, $type, EventRequest::STATUS_PENDING, "$type actif $i", "+$i minutes");
            }
            $this->request($event, $this->otherDj, $type, EventRequest::STATUS_CANCELLED, "$type annulée");
            $this->request($event, $this->otherDj, $type, EventRequest::STATUS_REFUSED, "$type refusée");
            $this->request($event, $this->otherDj, $type, EventRequest::STATUS_ACCEPTED, "$type acceptée");
            foreach ([$past, $booked, $foreign] as $unavailable) {
                $this->request($unavailable, $this->otherDj, $type, EventRequest::STATUS_PENDING, 'Hors aperçu');
            }
        }
        $this->em->flush();
        $this->client->loginUser($this->owner);
        $crawler = $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'h1');
        self::assertSelectorExists('.dashboard-page > h1');
        self::assertSelectorNotExists('.dashboard-heading');
        self::assertSelectorExists('.account-actions a[href="/dashboard/account"]');
        self::assertSelectorTextContains('.dashboard-space-link .account-link-button', "Accéder à l'espace DJ");
        self::assertSelectorCount(3, '.event-card:not(.create-card)');
        self::assertSame(['Premier publié', 'Deuxième publié', 'Troisième réservé'], $crawler->filter('.event-card:not(.create-card) .event-title')->each(fn ($node) => $node->text()));
        self::assertSelectorNotExists('form[action$="/visibility"]');
        self::assertSelectorCount(3, '#my-proposals .card');
        self::assertSelectorCount(3, '#received-applications .card');
        self::assertSelectorCount(3, '.dashboard-section > .card-grid');
        self::assertSelectorExists('.create-card[href="/events/new"]');
        self::assertSelectorExists('a[href="/account/my-applications"]');
        self::assertSelectorTextContains('#my-proposals', 'proposal actif 4');
        self::assertSelectorTextNotContains('main', 'actif 1');
        self::assertSelectorTextNotContains('main', 'Hors aperçu');
        self::assertSelectorTextNotContains('main', 'Annulée');
        self::assertSelectorExists('a[href="/dashboard/dj"]');
        self::assertSelectorNotExists('.dj-header');

        $this->client->request('GET', '/account/my-events');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Ancien événement');
        self::assertSelectorTextContains('main', 'Quatrième événement');
        self::assertSelectorTextNotContains('main', 'Événement privé autre');
        $this->client->request('GET', '/account/my-proposals');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.account-link-button[href="/dashboard"]', 'Retour');
        self::assertSelectorTextContains('main', 'proposal annulée');
        self::assertSelectorTextNotContains('main', 'application refusée');
        self::assertSelectorTextNotContains('main', 'application acceptée');
        self::assertSelectorCount(1, '.card-grid');
        $this->client->request('GET', '/account/my-applications');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.account-link-button[href="/dashboard"]', 'Retour');
        self::assertSelectorTextContains('main', 'application refusée');
        self::assertSelectorTextContains('main', 'application acceptée');
        self::assertSelectorTextNotContains('main', 'proposal annulée');
        self::assertSelectorTextNotContains('main', 'Événement privé autre');
        self::assertSelectorCount(1, '.card-grid');
    }

    public function testDjSeesOwnProfileAndThreeRequestsInEachDirection(): void
    {
        $event = $this->event($this->other, 'Événement pour DJ', '+1 day');
        $past = $this->event($this->other, 'Ancien événement DJ', '-1 day');
        foreach ([EventRequest::TYPE_APPLICATION, EventRequest::TYPE_PROPOSAL] as $type) {
            for ($i = 1; $i <= 4; ++$i) {
                $this->request($event, $this->dj, $type, EventRequest::STATUS_PENDING, "$type récent $i", "+$i minutes");
            }
            $this->request($event, $this->dj, $type, EventRequest::STATUS_CANCELLED, "$type annulée DJ");
            $this->request($past, $this->dj, $type, EventRequest::STATUS_PENDING, 'Demande passée');
            $this->request($event, $this->otherDj, $type, EventRequest::STATUS_PENDING, 'Demande autre DJ');
        }
        $this->em->flush();
        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/dashboard/dj');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'h1');
        self::assertSelectorTextContains('.dj-header', 'Mon DJ');
        self::assertSelectorCount(3, '#my-applications .card');
        self::assertSelectorCount(3, '#my-invitations .card');
        self::assertSelectorTextNotContains('main', 'récent 1');
        self::assertSelectorTextNotContains('main', 'Demande passée');
        self::assertSelectorTextNotContains('main', 'Demande autre DJ');
        self::assertSelectorTextNotContains('main', 'annulée DJ');
        self::assertSelectorExists('a[href="/dj/profile"]');
        self::assertSelectorExists('a[href="/dashboard"]');
        foreach (['/account/dj/my-applications', '/account/dj/my-dj-proposals'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('main', 'annulée DJ');
            self::assertSelectorTextContains('.account-link-button[href="/dashboard/dj"]', 'Retour');
            self::assertSelectorTextContains('main', 'Demande passée');
            self::assertSelectorTextNotContains('main', 'Demande autre DJ');
        }
    }

    public function testEmptyAccountCanCreateProfileAndAccessHistory(): void
    {
        $user = $this->user('empty@example.test');
        $this->em->flush();
        $this->client->loginUser($user);
        $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(0, '.card:not(.create-card)');
        self::assertSelectorExists('.create-card[href="/events/new"]');
        self::assertSelectorTextContains('main', "Vous n'avez pas encore proposé d'évènements.");
        self::assertSelectorExists('a[href="/account/my-events"]');
        self::assertSelectorCount(1, '.card-grid');
        self::assertSelectorNotExists('#my-proposals .card-grid');
        self::assertSelectorNotExists('#received-applications .card-grid');
        foreach (['/account/my-proposals', '/account/my-applications', '/account/dj/my-applications', '/account/dj/my-dj-proposals'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertSelectorCount(0, '.card-grid');
        }
        $this->client->request('GET', '/dashboard/dj');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Créer mon profil DJ');
        self::assertSelectorNotExists('.dj-header');
    }

    public function testAccountEditHasSaveAndCancelInTheSameActionGroup(): void
    {
        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/dashboard/account/edit');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form.account-edit-form .form-actions > button[type="submit"]');
        self::assertSelectorExists('form.account-edit-form .form-actions > a[href="/dashboard"]');
    }

    public function testNotificationLinkHasLabelAndOnlyShowsBadgeWhenPending(): void
    {
        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.nav-notification-label', 'Notifications');
        self::assertSelectorExists('a.nav-bell[href="/notifications"][aria-label="Notifications"]');
        self::assertSelectorNotExists('.nav-notification-badge');

        $event = $this->event($this->owner, 'Demande reçue', '+1 day');
        $this->request($event, $this->otherDj, EventRequest::TYPE_APPLICATION, EventRequest::STATUS_PENDING, 'Candidature');
        $this->request($event, $this->otherDj, EventRequest::TYPE_APPLICATION, EventRequest::STATUS_CANCELLED, 'Annulée');
        $this->em->flush();
        $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.nav-notification-label', 'Notifications');
        self::assertSelectorTextContains('.nav-notification-badge', '1');
        self::assertSelectorExists('a.nav-bell[aria-label="Notifications (1 en attente)"]');
    }

    public function testBothDashboardsRequireAuthentication(): void
    {
        foreach (['/dashboard', '/dashboard/dj'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('/login');
        }
    }

    private function user(string $email): User
    {
        $user = (new User())->setEmail($email)->setPasswordHash('test');
        $this->em->persist($user);
        return $user;
    }

    private function profile(User $user, string $name): DjProfile
    {
        $profile = (new DjProfile())->setUser($user)->setStageName($name);
        $user->setDjProfile($profile);
        $this->em->persist($profile);
        return $profile;
    }

    private function event(User $user, string $title, string $date): Event
    {
        $event = (new Event())->setOrganizer($user)->setTitle($title)->setStartsAt(new \DateTimeImmutable($date));
        $this->em->persist($event);
        return $event;
    }

    private function request(Event $event, DjProfile $dj, string $type, string $status, string $message, string $date = 'now'): void
    {
        $request = (new EventRequest())->setEvent($event)->setDjProfile($dj)->setType($type)
            ->setStatus($status)->setMessage($message)->setCreatedAt(new \DateTimeImmutable($date));
        $this->em->persist($request);
    }
}
