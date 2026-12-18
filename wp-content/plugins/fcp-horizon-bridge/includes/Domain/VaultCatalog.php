<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Classeur : catégories de pièces par titulaire et durées de conservation.
 *
 * Règle de conservation : [mode, années]
 *   doc   = N ans après la date du document (factures, devis, bons de commande)
 *   end   = N ans après la fin de la relation (contrats, pièces réglementaires d'un chauffeur parti)
 *   refus = pièce refusée : N ans après le refus
 * Repères (à valider avec l'expert-comptable ou l'avocat de la Maison) : pièces comptables et fiscales 10 ans
 * (C. com. L123-22 ; LPF L102 B modifié par la loi du 25 juin 2026) ; contrats commerciaux 5 ans (C. com. L110-4) ;
 * contrats électroniques avec un particulier d'au moins 120 € : 10 ans ; obligation de vigilance (C. trav. L8222-1).
 */
final class VaultCatalog
{
    public const KINDS = ['driver' => 'Chauffeurs', 'client' => 'Clients', 'company' => 'Sociétés', 'partner' => 'Partenaires'];

    /** catégorie => [libellé, avec date de validité, règle [mode, années], obligatoire] */
    public const CATEGORIES = [
        'driver' => [
            'vtc_card'     => ['Carte professionnelle VTC', true, ['end', 5], true],
            'registry'     => ['Inscription au registre VTC', true, ['end', 5], true],
            'licence'      => ['Permis de conduire', true, ['end', 5], true],
            'insurance'    => ['Assurance RC professionnelle', true, ['end', 5], true],
            'transport_ins' => ['Assurance transport de personnes à titre onéreux', true, ['end', 5], true],
            'vehicle_ins'  => ['Assurance auto du véhicule', true, ['end', 5], true],
            'registration' => ['Carte grise du véhicule', false, ['end', 5], true],
            'inspection'   => ['Contrôle technique', true, ['end', 5], true],
            'kbis'         => ['Kbis ou avis INSEE', false, ['end', 5], true],
            'urssaf'       => ['Attestation de vigilance URSSAF (6 mois)', true, ['end', 5], false],
            'contract'     => ['Contrat de partenariat chauffeur', false, ['end', 5], false],
            'veh_front'    => ['Photo du véhicule · avant', false, ['end', 1], true],
            'veh_back'     => ['Photo du véhicule · arrière', false, ['end', 1], true],
            'veh_left'     => ['Photo du véhicule · côté gauche', false, ['end', 1], true],
            'veh_right'    => ['Photo du véhicule · côté droit', false, ['end', 1], true],
            'veh_inside'   => ['Photo du véhicule · intérieur', false, ['end', 1], true],
            'invoice'      => ['Facture du chauffeur à la Maison', false, ['doc', 10], false],
            'other'        => ['Autre pièce', false, ['end', 5], false],
        ],
        'client' => [
            'order'        => ['Bon de commande / de mission', false, ['doc', 10], false],
            'quote'        => ['Devis accepté', false, ['doc', 10], false],
            'invoice'      => ['Facture', false, ['doc', 10], false],
            'contract'     => ['Contrat ou abonnement (Membership)', false, ['end', 10], false],
            'claim'        => ['Réclamation et réponse', false, ['doc', 5], false],
            'other'        => ['Autre pièce', false, ['end', 5], false],
        ],
        'company' => [
            'kbis'         => ['Kbis', false, ['end', 5], false],
            'vat'          => ['Attestation de numéro de TVA', false, ['end', 5], false],
            'contract'     => ['Contrat cadre / conditions négociées', false, ['end', 5], false],
            'po'           => ['Bon de commande de la société', false, ['doc', 10], false],
            'quote'        => ['Devis accepté', false, ['doc', 10], false],
            'invoice'      => ['Facture', false, ['doc', 10], false],
            'other'        => ['Autre pièce', false, ['end', 5], false],
        ],
        'partner' => [
            'contract'     => ['Contrat de partenariat', false, ['end', 5], true],
            'kbis'         => ['Kbis', false, ['end', 5], true],
            'insurance'    => ['Assurance RC professionnelle', true, ['end', 5], true],
            'urssaf'       => ['Attestation de vigilance URSSAF (6 mois)', true, ['end', 5], false],
            'vtc_registry' => ['Inscription au registre VTC de la société', true, ['end', 5], false],
            'fleet_insurance' => ['Assurance flotte · transport de personnes', true, ['end', 5], false],
            'invoice'      => ['Facture du partenaire', false, ['doc', 10], false],
            'other'        => ['Autre pièce', false, ['end', 5], false],
        ],
    ];

    public const REFUSED_YEARS = 1;

    public static function kind(string $k): string
    {
        return isset(self::KINDS[$k]) ? $k : '';
    }

    public static function exists(string $kind, string $cat): bool
    {
        return isset(self::CATEGORIES[$kind][$cat]);
    }

    public static function label(string $kind, string $cat): string
    {
        return self::CATEGORIES[$kind][$cat][0] ?? 'Pièce';
    }

    public static function hasValidity(string $kind, string $cat): bool
    {
        return (bool) (self::CATEGORIES[$kind][$cat][1] ?? false);
    }

    /** @return array{0:string,1:int} */
    public static function rule(string $kind, string $cat): array
    {
        return self::CATEGORIES[$kind][$cat][2] ?? ['end', 5];
    }

    public static function ruleText(string $kind, string $cat): string
    {
        [$m, $y] = self::rule($kind, $cat);
        return $m === 'doc' ? $y . ' ans après la date du document' : $y . ' an' . ($y > 1 ? 's' : '') . ' après la fin de la relation';
    }

    /**
     * Date jusqu'à laquelle garder la pièce, ou '' tant qu'elle reste nécessaire (relation en cours).
     * @param string $status    pending|current|archived|refused
     * @param string $docDate   date du document (Y-m-d) ou ''
     * @param string $endedOn   fin de la relation (Y-m-d) ou ''
     * @param string $statusAt  date du refus (Y-m-d) pour une pièce refusée
     */
    public static function keepUntil(string $kind, string $cat, string $status, string $docDate, string $endedOn, string $statusAt = ''): string
    {
        if ($status === 'refused') {
            return $statusAt !== '' ? self::plusYears($statusAt, self::REFUSED_YEARS) : '';
        }
        [$mode, $years] = self::rule($kind, $cat);
        if ($mode === 'doc') {
            return $docDate !== '' ? self::plusYears($docDate, $years) : '';
        }
        return $endedOn !== '' ? self::plusYears($endedOn, $years) : '';
    }

    public static function plusYears(string $ymd, int $years): string
    {
        $t = strtotime(substr($ymd, 0, 10) . ' +' . $years . ' years');
        return $t ? gmdate('Y-m-d', $t) : '';
    }

    /** État d'une pièce en cours : valid | soon (≤ 30 j) | expired | none (sans date). */
    public static function validity(string $validUntil, string $today): string
    {
        if ($validUntil === '') {
            return 'none';
        }
        if ($validUntil < $today) {
            return 'expired';
        }
        return $validUntil <= gmdate('Y-m-d', (int) strtotime($today . ' +30 days')) ? 'soon' : 'valid';
    }
}
