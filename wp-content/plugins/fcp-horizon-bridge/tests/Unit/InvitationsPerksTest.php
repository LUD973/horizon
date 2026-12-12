<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\Invitations;
use FCP\Horizon\Domain\Perks;
use PHPUnit\Framework\TestCase;

final class InvitationsPerksTest extends TestCase
{
    private const ORG = '11111111-2222-3333-4444-555555555555';

    protected function setUp(): void
    {
        foreach (array_keys($GLOBALS['__fcp_test_options']) as $k) {
            if (str_starts_with($k, 'fcp_inv') || str_starts_with($k, 'fcp_perk') || str_starts_with($k, 'fcp_partner_perks')) {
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

    public function testPerkGrantCapAndApply(): void
    {
        self::assertFalse(Perks::grant('g1', self::ORG, 'Hôtel Lumière'), 'partenaire non privilégié');
        Perks::saveConfig(self::ORG, ['on' => true, 'payer' => 'partner', 'cap' => 2]);
        self::assertTrue(Perks::grant('g1', self::ORG, 'Hôtel Lumière'));
        self::assertFalse(Perks::grant('g1', self::ORG, 'Hôtel Lumière'), 'une seule fois par personne');
        self::assertFalse(Perks::grant('g0', self::ORG, 'Hôtel Lumière', 3), 'pas pour un client déjà servi');
        self::assertTrue(Perks::grant('g2', self::ORG, 'Hôtel Lumière'));
        self::assertFalse(Perks::grant('g3', self::ORG, 'Hôtel Lumière'), 'plafond mensuel');
        self::assertNotNull(Perks::active('g1'));

        $e = ['tier' => 'e', 'amount' => 135, 'label' => 'x'];
        $c = ['tier' => 'c', 'amount' => 110, 'label' => 'y'];
        $r = Perks::apply($e, $c);
        self::assertSame(110, $r['amount']);
        self::assertSame(25, $r['perk']['cost']);
        self::assertNull(Perks::apply(['tier' => 'v', 'amount' => 150], $c), 'trajet imposé en Van : pas de geste');
        self::assertNull(Perks::apply($e, ['tier' => 'v', 'amount' => 150]));

        Perks::use('g1', 'FCP-26-0001', 25);
        self::assertNull(Perks::active('g1'), 'geste utilisé');
        self::assertSame('partner', Perks::log()[0]['payer']);
        self::assertNull(Perks::active('g2', '2099-01-01'), 'geste expiré');
    }
}
