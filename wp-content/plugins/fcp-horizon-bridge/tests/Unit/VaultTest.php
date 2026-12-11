<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\Vault;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Domain\VaultCatalog;
use PHPUnit\Framework\TestCase;

final class VaultTest extends TestCase
{
    public function testEveryDriverDossierPieceHasAPlaceInTheClasseur(): void
    {
        foreach (array_keys(DriverDossier::DOCS) as $k) {
            if ($k === 'rib') {
                continue; // jamais conservé
            }
            self::assertTrue(VaultCatalog::exists('driver', $k), $k);
        }
        self::assertFalse(VaultCatalog::exists('driver', 'rib'));
        self::assertFalse(VaultCatalog::exists('partner', 'rib'));
    }

    public function testRetentionRules(): void
    {
        // Facture : 10 ans après la date du document, même pendant la relation.
        self::assertSame('2036-12-11', VaultCatalog::keepUntil('client', 'invoice', 'current', '2026-12-11', ''));
        // Permis d'un chauffeur en activité : gardé tant que la relation dure.
        self::assertSame('', VaultCatalog::keepUntil('driver', 'licence', 'archived', '', ''));
        // Chauffeur parti le 30/06/2027 : 5 ans après.
        self::assertSame('2032-06-30', VaultCatalog::keepUntil('driver', 'licence', 'archived', '', '2027-06-30'));
        // Pièce refusée : un an après le refus.
        self::assertSame('2027-12-11', VaultCatalog::keepUntil('driver', 'licence', 'refused', '', '', '2026-12-11'));
        // Contrat client (abonnement) : 10 ans après la fin.
        self::assertSame('2037-01-31', VaultCatalog::keepUntil('client', 'contract', 'current', '', '2027-01-31'));
        self::assertSame('10 ans après la date du document', VaultCatalog::ruleText('company', 'invoice'));
        self::assertSame('5 ans après la fin de la relation', VaultCatalog::ruleText('partner', 'contract'));
    }

    public function testValidityState(): void
    {
        self::assertSame('expired', VaultCatalog::validity('2026-12-10', '2026-12-11'));
        self::assertSame('soon', VaultCatalog::validity('2027-01-05', '2026-12-11'));
        self::assertSame('valid', VaultCatalog::validity('2027-06-01', '2026-12-11'));
        self::assertSame('none', VaultCatalog::validity('', '2026-12-11'));
    }

    public function testPathsStayInsideThePrivateFolder(): void
    {
        self::assertNotSame('', Vault::path('docs/DOC-abc-licence-1234.jpg'));
        self::assertNotSame('', Vault::path('classeur/client/CLI-1-invoice-20261211-ab.pdf'));
        self::assertSame('', Vault::path('../wp-config.php'));
        self::assertSame('', Vault::path('classeur/../../wp-config.php'));
        self::assertSame('', Vault::path('classeur/other/x.pdf'));
        self::assertSame('', Vault::path('/etc/passwd'));
    }

    public function testDecodeChecksTheRealContent(): void
    {
        $pdf = '%PDF-1.4' . str_repeat(' ', 400);
        self::assertSame('application/pdf', Vault::decode('data:application/pdf;base64,' . base64_encode($pdf))['mime']);
        try {
            Vault::decode('data:application/pdf;base64,' . base64_encode('<?php echo 1; ?>' . str_repeat(' ', 400)));
            self::fail('un faux PDF doit être refusé');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('PDF', $e->getMessage());
        }
        try {
            Vault::decode('data:text/html;base64,' . base64_encode('<html>'));
            self::fail('format refusé');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('PDF, JPEG ou PNG', $e->getMessage());
        }
    }
}
