<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\Invitations;
use FCP\Horizon\Domain\WelcomeOffers;
use PHPUnit\Framework\TestCase;

final class InvitationsOffersTest extends TestCase
{
    private const ORG = '11111111-2222-3333-4444-555555555555';

    protected function setUp(): void
    {
        foreach (array_keys($GLOBALS['__fcp_test_options']) as $k) {
            if (str_starts_with($k, 'fcp_inv') || str_starts_with($k, 'fcp_welcome') || str_starts_with($k, 'fcp_offer')) {
                unset($GLOBALS['__fcp_test_options'][$k]);
            }
        }
    }

    public function testInvitationLifecycle(): void
    {
        self::assertIsString(Invitations::create(['first' => 'M'], ['code' => 'abcdefgh', 'label' => 'Ludovic S.']), 'prénom trop court');
        self::assertIsString(Invitations::create(['first' => 'Marie', 'last' => 'Dupont'], ['code' => 'bad', 'label' => 'x']), 'personne qui recommande obligatoire');
        $i = Invitations::create(['first' => 'Marie', 'last' => 'Dupont', 'note' => 'Amie proche'], ['code' => 'abcdefgh', 'label' => 'Ludovic Simonnet', 'contact' => 'c1']);
        self::assertIsArray($i);
        self::assertSame('prepared', $i['status']);
        self::assertSame('sent', Invitations::markSent($i['id'])['status']);
        Invitations::markOpened($i['id']);
        self::assertSame('opened', Invitations::find($i['id'])['status']);
        self::assertCount(1, Invitations::forCode('abcdefgh'));
        self::assertNotNull(Invitations::join($i['id'], 'guest-1'));
        self::assertSame('joined', Invitations::find($i['id'])['status']);
        self::assertNull(Invitations::join($i['id'], 'guest-2'), 'une invitation ne sert qu’une fois');
        self::assertNull(Invitations::usable($i['id']));
    }

    public function testExpiryAndRenew(): void
    {
        $i = Invitations::create(['first' => 'Paul', 'last' => 'Martin'], ['code' => 'abcdefgh', 'label' => 'L S']);
        self::assertSame('expired', Invitations::status(['expires' => '2020-01-01'] + $i));
        $c = Invitations::cancel($i['id']);
        self::assertSame('cancelled', $c['status']);
        self::assertNull(Invitations::usable($i['id']));
        self::assertSame('prepared', Invitations::renew($i['id'])['status']);
    }

    public function testWelcomeOffersTextGrantMatch(): void
    {
        $cat = WelcomeOffers::catalog();
        self::assertSame(['o1', 'o2', 'o3'], array_column($cat, 'id'));
        self::assertSame('votre première course aéroport surclassée, du Confort à la Business', WelcomeOffers::text($cat[0]));
        self::assertSame('vos trois premières courses aéroport surclassées, du Confort à la Business', WelcomeOffers::text($cat[2]));
        self::assertSame('your first airport journey upgraded from Comfort to Business', WelcomeOffers::text($cat[0], true));
        self::assertNull(WelcomeOffers::clean(['from' => 'e', 'to' => 'c']), 'un surclassement monte toujours');
        self::assertStringStartsWith('Offre de bienvenue · Avec les compliments de Romaric Rupert : votre première', WelcomeOffers::sentence(['o1'], 'Romaric Rupert'));

        self::assertSame(0, WelcomeOffers::grant('g9', ['o1'], 'X', 'abcdefgh', 2), 'pas pour un client déjà servi');
        self::assertSame(2, WelcomeOffers::grant('g1', ['o1', 'o3', 'o1'], 'Romaric Rupert', 'abcdefgh'));
        self::assertSame(0, WelcomeOffers::grant('g1', ['o1'], 'Romaric Rupert', 'abcdefgh'), 'une offre n’est pas doublée');
        self::assertNull(WelcomeOffers::match('g1', 'c', 'paris_paris'), 'aéroports seulement');
        $m = WelcomeOffers::match('g1', 'c', 'cdg_paris');
        self::assertNotNull($m);
        self::assertSame('e', $m['to']);
        WelcomeOffers::consume('g1', $m, 'FCP-26-0001');
        $m2 = WelcomeOffers::match('g1', 'c', 'orly_paris');
        self::assertNotNull($m2, 'la seconde offre (3 courses) prend le relais');
        self::assertSame('o3', $m2['offer']);
        self::assertSame('FCP-26-0001', WelcomeOffers::log()[0]['ref']);
        self::assertNull(WelcomeOffers::match('g1', 'c', 'cdg_paris', '2099-01-01'), 'offre expirée');
        self::assertNull(WelcomeOffers::match('g1', 'e', 'cdg_paris'), 'gamme de départ différente');
        self::assertCount(1, WelcomeOffers::pending('g1'));
        WelcomeOffers::consume('g1', $m2, 'FCP-26-0002');
        self::assertStringContainsString('Vos 2 prochaines courses', WelcomeOffers::pending('g1')[0] ?? '');
    }

    public function testLinksAndAmbassador(): void
    {
        WelcomeOffers::saveLink('abcdefgh', ['kind' => 'ambassador', 'label' => 'Romaric Rupert', 'offers' => ['o1'], 'cap' => 1]);
        self::assertNotNull(WelcomeOffers::ambassador('abcdefgh'));
        self::assertTrue(WelcomeOffers::open('abcdefgh'));
        WelcomeOffers::count('abcdefgh');
        self::assertFalse(WelcomeOffers::open('abcdefgh'), 'plafond mensuel atteint');
        WelcomeOffers::saveLink('abcdefgh', ['kind' => 'ambassador', 'label' => 'Romaric Rupert', 'offers' => ['o1'], 'cap' => 0]);
        self::assertTrue(WelcomeOffers::open('abcdefgh'), '0 = illimité');
        WelcomeOffers::saveLink('abcdefgh', ['kind' => 'ambassador', 'label' => 'Romaric Rupert', 'offers' => ['o1'], 'active' => false]);
        self::assertNull(WelcomeOffers::ambassador('abcdefgh'), 'suspendu');
        WelcomeOffers::removeLink('abcdefgh');
        self::assertSame([], WelcomeOffers::links());
    }
}
