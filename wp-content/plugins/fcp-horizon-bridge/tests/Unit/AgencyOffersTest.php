<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\AgencyOffers;
use PHPUnit\Framework\TestCase;

final class AgencyOffersTest extends TestCase
{
    private const NOW = '2026-12-17T20:00:00+00:00';

    /** @return array<string,mixed> */
    private static function input(): array
    {
        return [
            'title' => 'Entre fleuve et forêt', 'place' => 'Guyane, fleuve Maroni', 'destination' => 'guyane', 'period' => 'août à décembre', 'nights' => 7,
            'included' => 'Vols Paris – Cayenne, lodge sur le fleuve.', 'conditions' => 'Acompte de 30 %.',
            'price_public' => '4 900 €', 'price_member' => '4500', 'ends' => '2027-06-30',
            'themes' => ['amoureux', 'nature'],
            'photos' => ['https://example.com/a.jpg', 'https://example.com/b.jpg', 'https://example.com/c.jpg', 'javascript:alert(1)'],
            'advantages' => [
                'silver' => ['text' => 'Dîner d’accueil', 'funder' => 'agence'],
                'gold' => ['text' => 'Suite vue sur le fleuve', 'funder' => 'agence'],
                'signature' => ['text' => 'Transferts avec chauffeur', 'funder' => 'a_convenir'],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function offer(): array
    {
        [, $f] = AgencyOffers::clean(self::input(), true);
        return AgencyOffers::create('o1', 'org-1', 'Agence Amazonie', $f, 'Ludovic', self::NOW);
    }

    public function testCleanReadsPricesAndRejectsUnsafePhotos(): void
    {
        [$e, $d] = AgencyOffers::clean(self::input(), true);
        self::assertSame([], $e);
        self::assertSame(4900, $d['price_public']);
        self::assertSame(4500, $d['price_member']);
        self::assertCount(3, $d['photos'], 'une adresse javascript: est écartée');
        self::assertSame('a_convenir', $d['advantages']['signature']['funder']);
    }

    public function testMemberPriceMustBeLowerThanPublicPrice(): void
    {
        $in = self::input();
        $in['price_member'] = '4900';
        [$e] = AgencyOffers::clean($in, false);
        self::assertArrayHasKey('price_member', $e);
    }

    public function testSubmitNeedsEverything(): void
    {
        [$e] = AgencyOffers::clean(['title' => 'Brouillon', 'themes' => ['amoureux', 'nature', 'culture']], true);
        foreach (['place', 'period', 'nights', 'included', 'price_public', 'adv_gold', 'photos', 'ends', 'themes'] as $k) {
            self::assertArrayHasKey($k, $e, $k);
        }
        self::assertSame('Deux thèmes au maximum.', $e['themes']);
        // Un brouillon s'enregistre incomplet.
        [$e] = AgencyOffers::clean(['title' => 'Brouillon'], false);
        self::assertSame([], $e);
    }

    public function testPublishNeedsCommissionAndDecidedFunders(): void
    {
        [$e, $o] = AgencyOffers::submit(self::offer(), 'Agence', self::NOW);
        self::assertSame([], $e);
        self::assertSame('review', $o['status']);

        [$e] = AgencyOffers::review($o, 'publish', [], 'Ludovic', self::NOW);
        self::assertArrayHasKey('commission', $e);
        self::assertArrayHasKey('funder_signature', $e);

        [$e, $o] = AgencyOffers::review($o, 'publish', ['commission' => '10 %', 'funders' => ['signature' => 'maison']], 'Ludovic', self::NOW);
        self::assertSame([], $e);
        self::assertSame('published', $o['status']);
        self::assertSame('maison', $o['advantages']['signature']['funder']);
        self::assertStringContainsString('Publiée (commission : 10 %)', end($o['log'])['what']);
    }

    public function testChangesNeedAMessage(): void
    {
        [, $o] = AgencyOffers::submit(self::offer(), 'Agence', self::NOW);
        [$e] = AgencyOffers::review($o, 'changes', [], 'Ludovic', self::NOW);
        self::assertArrayHasKey('message', $e);
        [$e, $o] = AgencyOffers::review($o, 'changes', ['message' => 'Une photo avec des voyageurs.'], 'Ludovic', self::NOW);
        self::assertSame([], $e);
        self::assertSame('changes', $o['status']);
        // L'agence corrige et soumet à nouveau.
        [$e, $o] = AgencyOffers::submit($o, 'Agence', self::NOW);
        self::assertSame([], $e);
        self::assertSame('review', $o['status']);
        self::assertSame('', $o['message']);
    }

    public function testSwitchesDecideVisibility(): void
    {
        [, $o] = AgencyOffers::submit(self::offer(), 'Agence', self::NOW);
        [, $o] = AgencyOffers::review($o, 'publish', ['commission' => '10 %', 'funders' => ['signature' => 'maison']], 'Ludovic', self::NOW);
        self::assertTrue(AgencyOffers::isVisible($o, true, '2026-12-17'));
        self::assertSame('En ligne', AgencyOffers::stateLabel($o, true, '2026-12-17'));
        // Interrupteur général éteint : rien n'est visible.
        self::assertFalse(AgencyOffers::isVisible($o, false, '2026-12-17'));
        self::assertSame('Masquée (général)', AgencyOffers::stateLabel($o, false, '2026-12-17'));
        self::assertSame([], AgencyOffers::visible(['o1' => $o], false, '2026-12-17'));
        // Interrupteur de l'offre.
        $off = AgencyOffers::toggle($o, false, 'Ludovic', self::NOW);
        self::assertFalse(AgencyOffers::isVisible($off, true, '2026-12-17'));
        self::assertSame('Désactivée', AgencyOffers::stateLabel($off, true, '2026-12-17'));
        // Date de fin dépassée.
        self::assertFalse(AgencyOffers::isVisible($o, true, '2027-07-01'));
        self::assertSame('Expirée', AgencyOffers::stateLabel($o, true, '2027-07-01'));
        // Filtres destination et thème.
        self::assertCount(1, AgencyOffers::visible(['o1' => $o], true, '2026-12-17', 'guyane', 'nature'));
        self::assertCount(0, AgencyOffers::visible(['o1' => $o], true, '2026-12-17', 'bresil'));
        self::assertCount(0, AgencyOffers::visible(['o1' => $o], true, '2026-12-17', '', 'famille'));
    }

    public function testPublicCardHidesInternalData(): void
    {
        [, $o] = AgencyOffers::submit(self::offer(), 'Agence', self::NOW);
        [, $o] = AgencyOffers::review($o, 'publish', ['commission' => '10 %', 'note' => 'Négocié au salon', 'funders' => ['signature' => 'maison']], 'Ludovic', self::NOW);
        $c = AgencyOffers::publicCard($o);
        foreach (['commission', 'note', 'log', 'org', 'status'] as $k) {
            self::assertArrayNotHasKey($k, $c, $k);
        }
        self::assertSame('Suite vue sur le fleuve', $c['advantages']['gold']);
        self::assertSame('Voyage proposé avec Agence Amazonie, agence immatriculée Atout France', $c['mention']);
    }

    public function testRequestCountsTravellersAndChildAges(): void
    {
        [$e] = AgencyOffers::checkRequest(['month' => '2027-10', 'adults' => 2, 'children' => 2, 'ages' => [6]], '2026-12');
        self::assertArrayHasKey('ages', $e);
        [$e] = AgencyOffers::checkRequest(['month' => '2027-10', 'adults' => 2, 'children' => 1, 'ages' => [14]], '2026-12');
        self::assertArrayHasKey('ages', $e, 'un enfant a entre 2 et 11 ans');
        [$e] = AgencyOffers::checkRequest(['month' => '2026-11', 'adults' => 0], '2026-12');
        self::assertArrayHasKey('month', $e);
        self::assertArrayHasKey('adults', $e);

        [$e, $r] = AgencyOffers::checkRequest(['month' => '2027-10', 'adults' => 2, 'children' => 1, 'babies' => 1, 'ages' => [6], 'trips' => ['depart', 'retour', 'hack']], '2026-12');
        self::assertSame([], $e);
        self::assertSame(['depart', 'retour'], $r['trips']);
        $lines = AgencyOffers::requestLines(self::offer(), $r, false);
        self::assertContains('Départ souhaité : octobre 2027', $lines);
        self::assertContains('Voyageurs : 2 adultes, 1 enfant (6 ans), 1 bébé', $lines);
        // L'agence ne reçoit pas les trajets de la Maison.
        self::assertStringNotContainsString('Trajets', implode(' ', AgencyOffers::requestLines(self::offer(), $r, true)));
    }

    public function testAgencyEditOfPublishedOfferGoesBackToDraft(): void
    {
        [, $o] = AgencyOffers::submit(self::offer(), 'Agence', self::NOW);
        [, $o] = AgencyOffers::review($o, 'publish', ['commission' => '10 %', 'funders' => ['signature' => 'maison']], 'Ludovic', self::NOW);
        [, $f] = AgencyOffers::clean(['title' => 'Nouveau titre'] + self::input(), false);
        self::assertSame('draft', AgencyOffers::update($o, $f, 'Agence', self::NOW, false)['status']);
        self::assertSame('published', AgencyOffers::update($o, $f, 'Ludovic', self::NOW, true)['status']);
    }

    public function testDestinationIsFreeAndThePageIsOptional(): void
    {
        $in = self::input();
        $in['place'] = 'Bali, Indonésie';
        $in['destination'] = '';
        [$e, $d] = AgencyOffers::clean($in, true);
        self::assertSame([], $e);
        $o = AgencyOffers::create('o9', 'org-1', 'Agence', $d, 'Agence', self::NOW);
        self::assertSame('Bali, Indonésie', AgencyOffers::publicCard($o)['place']);
        self::assertStringContainsString('(Bali, Indonésie, 7 nuits)', AgencyOffers::requestLines($o, ['month' => '2027-03', 'adults' => 2, 'children' => 0, 'babies' => 0, 'ages' => [], 'trips' => [], 'message' => ''], true)[0]);
    }

    public function testVideoMustBeYoutubeOrVimeo(): void
    {
        $in = self::input();
        $in['video'] = 'https://vimeo.com/123456';
        [$e, $d] = AgencyOffers::clean($in, true);
        self::assertSame([], $e);
        self::assertSame('https://vimeo.com/123456', $d['video']);
        $in['video'] = 'https://exemple.fr/film.mp4';
        [$e] = AgencyOffers::clean($in, true);
        self::assertArrayHasKey('video', $e);
        self::assertTrue(AgencyOffers::videoOk('https://youtu.be/dQw4w9WgXcQ'));
        self::assertTrue(AgencyOffers::videoOk('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
    }
}
