<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\LoginEmail;
use FCP\Horizon\Application\LostItem;
use FCP\Horizon\Domain\Communication\EmailTemplateRegistry;
use FCP\Horizon\Domain\EnquiryStatus;
use FCP\Horizon\Domain\Pricing\PriceCalculator;
use FCP\Horizon\Domain\ServiceLabel;
use PHPUnit\Framework\TestCase;

final class EnglishClientTest extends TestCase
{
    private const FRENCH = '/[éèêàçùœ]|\b(votre|vous|nous|réservation|transfert|aller|retour|objet|merci|le|la|les|du|des|avec|jour|heure|inclus|voyageurs?|confort)\b/iu';

    public function testPaidBookingIsConfirmedInOneStep(): void
    {
        foreach (['new', 'qualified', 'quote_draft', 'quote_sent'] as $s) {
            self::assertTrue(EnquiryStatus::canTransition($s, 'accepted', true), $s);
            self::assertSame('accepted', EnquiryStatus::nextStatuses($s, true)[0]);
        }
        self::assertTrue(EnquiryStatus::canTransition('new', 'qualified', true)); // une Console restée ouverte n'est pas bloquée
        self::assertFalse(EnquiryStatus::canTransition('new', 'accepted'));       // non réglée : parcours inchangé
        self::assertFalse(EnquiryStatus::canTransition('closed', 'accepted', true));
        self::assertSame(['mission', 'closed'], EnquiryStatus::nextStatuses('accepted', true));
    }

    public function testPaymentEmailFollowsLanguage(): void
    {
        $p = ['reference' => 'FCP-2026-000900', 'first_name' => 'Jane', 'label' => 'Transfert aéroport · First · Aller et retour · Service Greeter',
            'amount' => "1\u{202F}280\u{00A0}€", 'service_date' => '2026-12-26 17:15'];
        $r = new EmailTemplateRegistry();
        $en = $r->render(EmailTemplateRegistry::PAYMENT_CLIENT, 'en', $p);
        self::assertStringContainsString('Payment received', $en->subject());
        self::assertStringContainsString('Airport transfer · First · Return journey · Greeter service', $en->text());
        self::assertStringContainsString('€1,280 incl. VAT', $en->text());
        self::assertStringContainsString('26 December 2026 at 17:15', $en->text());
        $fr = $r->render(EmailTemplateRegistry::PAYMENT_CLIENT, 'fr', $p);
        self::assertStringContainsString('Nous avons bien reçu votre règlement', $fr->text());
    }

    public function testEveryPublicPriceLabelIsTranslated(): void
    {
        $calc = new PriceCalculator(static fn () => 30.0);
        $cases = [];
        foreach (['Transfert aéroport', 'Transfert CDG ↔ Orly', 'Transfert aéroport de Beauvais', 'Transfert Disneyland Paris', 'Transfert gare', 'Transfert'] as $l) {
            $cases[] = $l . ' · Confort · Aller et retour · Service Greeter (3 voyageurs, aller uniquement)';
        }
        $in = [['mode' => 'dispo', 'dur' => 'hour', 'mad_h' => 3], ['mode' => 'dispo', 'dur' => 'days', 'mad_d' => 3], ['mode' => 'dispo', 'dur' => 'half'], ['mode' => 'dispo', 'dur' => 'day']];
        foreach (['classique', 'nuit', 'profondeur', 'shopping'] as $t) { $in[] = ['mode' => 'tour', 'tour' => $t, 'guide' => 1]; }
        foreach (['versailles', 'giverny', 'versgiv'] as $x) { $in[] = ['mode' => 'excursion', 'exc' => $x]; $in[] = ['mode' => 'excursion', 'exc' => $x, 'guide' => 1]; }
        foreach ($in as $p) {
            $q = $calc->quote($p + ['tier' => 'c', 'pax' => '1-3'], 'Paris', '');
            self::assertNotNull($q, json_encode($p));
            $cases[] = $q['label'] . ' · ' . implode(' · ', $q['lines']);
        }
        foreach ($cases as $fr) {
            $en = ServiceLabel::text($fr, true);
            self::assertDoesNotMatchRegularExpression(self::FRENCH, $en, $fr . ' => ' . $en);
            self::assertSame($fr, ServiceLabel::text($fr, false));
        }
    }

    public function testSignInEmail(): void
    {
        [$s, $h, $t] = LoginEmail::render('Jane', 'https://example.test/en/my-space/?t=abc', '012345', true);
        self::assertSame('Your code 012345 · French Class Prestige', $s);
        self::assertStringContainsString('012345', $h);
        self::assertStringContainsString('t=abc', $t);
        self::assertDoesNotMatchRegularExpression('/\b(votre|vous|Bonjour|code de connexion)\b/iu', strip_tags($h) . $t);
        [$s] = LoginEmail::render('', 'https://example.test/mon-espace/?t=abc', '012345', false);
        self::assertSame('Votre code 012345 · French Class Prestige', $s);
    }

    public function testLostItemMessages(): void
    {
        foreach (['found', 'not_found', 'paid', 'returned'] as $step) {
            $en = implode(' ', LostItem::clientText($step, true, 'umbrella', 60));
            self::assertDoesNotMatchRegularExpression('/\b(votre|vous|merci|objet)\b/iu', $en);
        }
        self::assertStringContainsString('€60', LostItem::clientText('found', true, 'umbrella', 60)[1]);
        self::assertSame('Votre chauffeur a retrouvé : parapluie. Réglez la restitution (60 € TTC) dans votre espace : il vous le rapporte.', LostItem::clientText('found', false, 'parapluie', 60)[1]);
    }

    public function testSignatureCarriesTheTaglineInTheClientLanguage(): void
    {
        $r = new EmailTemplateRegistry();
        foreach ([EmailTemplateRegistry::CLIENT_ACK, EmailTemplateRegistry::PAYMENT_CLIENT] as $k) {
            self::assertStringContainsString("French Class Prestige\nThe art of looking after you", $r->render($k, 'en', ['reference' => 'FCP-2026-000900'])->text());
            self::assertStringContainsString("French Class Prestige\nL’art d’accompagner", $r->render($k, 'fr', ['reference' => 'FCP-2026-000900'])->text());
        }
    }
}
