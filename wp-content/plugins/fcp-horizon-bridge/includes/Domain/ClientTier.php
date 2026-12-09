<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Statut d'un client, fixé par la Maison (jamais par le client) : particulier ou entreprise, et son rang.
 * Silver, Gold et Signature viennent du Membership (Domain/Membership) ; « black » est l'ancien nom de Signature,
 * conservé pour les données existantes et affiché comme Signature.
 * Le chauffeur voit ce statut sur la course et sur son bon de mission, pour adapter son accueil.
 */
final class ClientTier
{
    public const TYPES = ['individual' => 'Particulier', 'company' => 'Entreprise'];

    /** rang => [libellé, consigne pour le chauffeur, réservé au gérant] */
    public const TIERS = [
        'standard' => ['Client', '', false],
        'regular'  => ['Client habitué', 'Client habitué de la Maison : il connaît nos standards, soyez à la hauteur de ses habitudes.', false],
        'vip'      => ['VIP', 'Client VIP : accueil irréprochable, discrétion absolue, 15 minutes d’avance.', false],
        'silver'   => ['Membre Silver', 'Membre Silver de la Maison : appliquez les attentions du membership.', true],
        'gold'     => ['Membre Gold', 'Membre Gold de la Maison : appliquez les attentions du membership.', true],
        'signature' => ['Membre Signature', 'Membre Signature de la Maison : le plus haut niveau d’attention, discrétion absolue.', true],
        'black'    => ['Membre Signature', 'Membre Signature de la Maison : le plus haut niveau d’attention, discrétion absolue.', true],
    ];

    public static function tier(mixed $v): string
    {
        $v = is_string($v) ? $v : '';
        return isset(self::TIERS[$v]) ? $v : 'standard';
    }

    public static function type(mixed $v): string
    {
        return $v === 'company' ? 'company' : 'individual';
    }

    /** « Entreprise · VIP », « Particulier » … */
    public static function label(mixed $type, mixed $tier): string
    {
        $t = self::tier($tier);
        return self::TYPES[self::type($type)] . ($t !== 'standard' ? ' · ' . self::TIERS[$t][0] : '');
    }

    public static function hint(mixed $tier): string
    {
        return self::TIERS[self::tier($tier)][1];
    }

    /** Statut que l'utilisateur courant peut attribuer (le membership reste au gérant). */
    public static function canSet(string $tier, bool $manager): bool
    {
        return isset(self::TIERS[$tier]) && ($manager || !self::TIERS[$tier][2]);
    }
}
