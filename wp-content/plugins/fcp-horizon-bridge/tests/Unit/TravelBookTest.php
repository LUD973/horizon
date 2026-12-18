<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\TravelBook;
use PHPUnit\Framework\TestCase;

final class TravelBookTest extends TestCase
{
    /** @return array<string,mixed> */
    private static function row(string $ref, string $date, string $time, string $status = 'mission', ?array $dispatch = null, string $sub = 'transfer'): array
    {
        return [
            'public_reference' => $ref, 'status' => $status, 'category' => 'transport', 'subcategory' => $sub,
            'details' => [[
                'service_date' => $date, 'service_time' => $time . ':00', 'origin' => 'Aéroport Paris-Charles de Gaulle, Terminal 2E, 95700 Roissy-en-France',
                'destination' => 'Hôtel Plaza Athénée, 25 avenue Montaigne, 75008 Paris, France', 'flight_number' => 'DL 8698', 'train_number' => '',
                'flexible_json' => $dispatch === null ? [] : ['dispatch' => $dispatch],
            ]],
        ];
    }

    /** @return array<string,mixed> */
    private static function book(array $over = []): array
    {
        [$e, $f] = TravelBook::clean($over + [
            'title' => 'Votre voyage de noces en France', 'travellers' => 'Clara et Thomas Whitfield', 'cities' => 'Paris, Bordeaux',
            'advisor' => ['name' => 'Claire', 'phone' => '06 12 34 56 78'],
            'hotels' => [['name' => 'Hôtel Plaza Athénée', 'detail' => 'Paris 8e · Chambre Deluxe', 'from' => '2027-01-22', 'nights' => 3]],
            'steps' => [['date' => '2027-01-22', 'time' => '19h30', 'kind' => 'table', 'title' => 'Dîner à L’Oiseau Blanc', 'place' => '19 avenue Kléber, Paris 16e', 'policy' => 'Annulation au plus tard 48 h avant.']],
            'days' => ['2027-01-22' => ['title' => 'Bienvenue à Paris', 'intro' => 'Accueil à la porte de l’avion.']],
        ]);
        self::assertSame([], $e);
        return TravelBook::create('b1', str_repeat('a', 32), 'org-1', 'agence', 'Atelier Voyages Monceau', $f, ['fcp-2701-a', 'FCP-2701-B'], 'Claire (agence)', '2026-12-18T09:00:00+00:00');
    }

    public function testCleanRequiresTitleTravellersAndDates(): void
    {
        [$e] = TravelBook::clean(['steps' => [['title' => 'Dîner', 'date' => '']], 'hotels' => [['name' => 'Hôtel', 'from' => '2027-02-30']]]);
        self::assertArrayHasKey('title', $e);
        self::assertArrayHasKey('travellers', $e);
        self::assertArrayHasKey('step0', $e);
        self::assertArrayHasKey('hotel0', $e);
        [, $f] = TravelBook::clean(['title' => 'T', 'travellers' => 'X', 'steps' => [['title' => 'Vol', 'date' => '2027-01-22', 'time' => '9h', 'kind' => 'voiture']]]);
        self::assertSame('09:00', $f['steps'][0]['time']);
        self::assertSame('visite', $f['steps'][0]['kind'], 'les trajets avec chauffeur viennent seulement des dossiers');
    }

    public function testPhonesAreNormalised(): void
    {
        self::assertSame('+33612345678', TravelBook::phone('06 12 34 56 78'));
        self::assertSame('+41790000016', TravelBook::phone('0041 79 000 00 16'));
        self::assertSame('', TravelBook::phone('12'));
        self::assertSame('+33612345678', self::book()['advisor']['phone']);
    }

    public function testRefsAreUppercasedAndDeduplicated(): void
    {
        self::assertSame(['FCP-2701-A', 'FCP-2701-B'], self::book()['refs']);
        self::assertSame(['FCP-1'], TravelBook::refs(['fcp-1', 'FCP-1', 'x y', '']));
    }

    public function testCancelledAndUndatedTripsAreLeftOut(): void
    {
        self::assertNull(TravelBook::tripOf(self::row('FCP-1', '2027-01-22', '10:55', 'rejected')));
        self::assertNull(TravelBook::tripOf(self::row('FCP-1', '', '10:55')));
        $t = TravelBook::tripOf(self::row('FCP-1', '2027-01-22', '10:55', 'mission', ['name' => 'Julien Martin', 'phone' => '06 00 00 00 12', 'vehicle' => 'Mercedes Classe E', 'plate' => 'GT-482-FC']));
        self::assertSame('Julien', $t['driver']['name']);
        self::assertTrue($t['confirmed']);
    }

    public function testTravellerViewMergesTripsStepsAndHotels(): void
    {
        $trips = [
            TravelBook::tripOf(self::row('FCP-2701-A', '2027-01-22', '10:55', 'mission', ['name' => 'Julien Martin', 'phone' => '+33600000012', 'vehicle' => 'Mercedes Classe E', 'plate' => 'GT-482-FC'])),
            TravelBook::tripOf(self::row('FCP-2701-B', '2027-01-25', '08:00', 'qualified')),
            TravelBook::tripOf(self::row('FCP-AUTRE', '2027-01-23', '08:00')),
        ];
        $v = TravelBook::publicView(self::book(), $trips, '2027-01-21', '+33 6 56 89 86 11');
        self::assertSame('2027-01-22', $v['start']);
        self::assertSame('2027-01-25', $v['end']);
        self::assertCount(4, $v['days']);
        $d1 = $v['days'][0];
        self::assertSame('Bienvenue à Paris', $d1['title']);
        self::assertSame('Hôtel Plaza Athénée', $d1['stay']['name']);
        self::assertCount(2, $d1['ev'], 'le dossier d’un autre voyageur n’apparaît pas');
        self::assertSame('Transfert vers Hôtel Plaza Athénée', $d1['ev'][0]['title']);
        self::assertSame('Paris', $v['days'][1]['city'], 'arrondissement retiré');
        self::assertSame('Aéroport Paris-Charles de Gaulle, Terminal 2E · vol DL 8698', $d1['ev'][0]['place']);
        self::assertSame('Dîner à L’Oiseau Blanc', $d1['ev'][1]['title']);
        self::assertSame('+33600000012', $d1['ev'][0]['who']['phone'], 'la veille, le numéro du chauffeur apparaît');
        self::assertNull($v['days'][3]['stay'], 'départ de l’hôtel après trois nuits');
        self::assertSame('Une journée pour vous', $v['days'][2]['title']);
        self::assertSame('Au revoir', $v['days'][3]['title']);
        self::assertSame('Atelier Voyages Monceau', $v['brandName']);
        self::assertSame('33656898611', $v['houseWa']);
        self::assertSame(['Paris', 'Bordeaux'], $v['cities']);
    }

    public function testDriverPhoneHiddenUntilTheDayBefore(): void
    {
        $trips = [TravelBook::tripOf(self::row('FCP-2701-A', '2027-01-22', '10:55', 'mission', ['name' => 'Julien', 'phone' => '+33600000012']))];
        $v = TravelBook::publicView(self::book(), $trips, '2027-01-10');
        self::assertSame('', $v['days'][0]['ev'][0]['who']['phone']);
        self::assertSame('Julien', $v['days'][0]['ev'][0]['who']['name']);
    }

    public function testMaisonBrandAndLongTripsAreCapped(): void
    {
        $b = self::book(['hotels' => [['name' => 'Lodge', 'from' => '2027-01-01', 'nights' => 30], ['name' => 'Lodge 2', 'from' => '2027-01-31', 'nights' => 30]]]);
        $b['brand'] = 'maison';
        $v = TravelBook::publicView($b, [], '2027-01-01');
        self::assertSame('French Class Prestige', $v['brandName']);
        self::assertCount(TravelBook::MAX_DAYS, $v['days']);
    }

    public function testTravellersGroupsDossiersForCreation(): void
    {
        $g = TravelBook::travellers([
            ['reference' => 'A', 'status' => 'mission', 'kind' => 'trip', 'date' => '2027-01-22', 'traveller' => 'Mme Duval'],
            ['reference' => 'B', 'status' => 'qualified', 'kind' => 'trip', 'date' => '2027-01-25', 'traveller' => 'Mme Duval'],
            ['reference' => 'C', 'status' => 'rejected', 'kind' => 'trip', 'date' => '2027-01-23', 'traveller' => 'Mme Duval'],
            ['reference' => 'D', 'status' => 'mission', 'kind' => 'trip', 'date' => '2026-01-01', 'traveller' => 'M. Ancien'],
            ['reference' => 'E', 'status' => 'new', 'kind' => 'trip', 'date' => '2027-01-20', 'traveller' => 'M. Laurent'],
        ], '2026-12-18');
        self::assertCount(2, $g);
        self::assertSame('M. Laurent', $g[0]['traveller']);
        self::assertSame(['A', 'B'], $g[1]['refs']);
        self::assertSame('2027-01-25', $g[1]['to']);
    }
}
