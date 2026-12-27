<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Dossier d'un chauffeur : statut, identité professionnelle, mandat d'autofacturation
 * et pièces réglementaires avec leurs échéances (Livre IV, Playbook Transport, chap. 2).
 * Les copies envoyées par le chauffeur depuis son application sont rangées dans un dossier privé
 * (DriverDocs) ; ici, seulement le nom du fichier, la date d'échéance et l'état de validation.
 * Jamais de numéro de permis, de pièce d'identité ni d'IBAN saisi dans la Console.
 */
final class DriverDossier
{
    /** Pièce => [libellé, avec échéance, bloquante] */
    public const DOCS = [
        'vtc_card'    => ['Carte professionnelle VTC', true, true],
        'registry'    => ['Inscription au registre VTC', true, true],
        'licence'     => ['Permis de conduire', true, true],
        'insurance'   => ['Assurance RC professionnelle', true, true],
        'transport_ins' => ['Assurance transport de personnes à titre onéreux', true, true],
        'vehicle_ins' => ['Assurance auto du véhicule', true, true],
        'registration'=> ['Carte grise du véhicule', false, true],
        'inspection'  => ['Contrôle technique', true, true],
        'kbis'        => ['Kbis ou avis INSEE', false, true],
        // Obligation de vigilance (C. trav. L8222-1) : dès 5 000 € HT de prestations dans l'année, à renouveler tous les 6 mois.
        'urssaf'      => ['Attestation de vigilance URSSAF (6 mois)', true, false],
        'rib'         => ['RIB reçu (non conservé ici)', false, false],
        // Photos du véhicule, exigées pour accepter le chauffeur : la Maison vérifie l'état et la présentation.
        'veh_front'   => ['Photo du véhicule · avant', false, true],
        'veh_back'    => ['Photo du véhicule · arrière', false, true],
        'veh_left'    => ['Photo du véhicule · côté gauche', false, true],
        'veh_right'   => ['Photo du véhicule · côté droit', false, true],
        'veh_inside'  => ['Photo du véhicule · intérieur (banquette arrière)', false, true],
    ];

    public const STATUS = [
        'micro'       => 'Auto-entrepreneur (micro-entreprise)',
        'independant' => 'Indépendant (entreprise individuelle)',
        'societe'     => 'Société (SASU, EURL, SARL…)',
        'salarie'     => 'Salarié',
        'flotte'      => 'Via un gestionnaire de flotte',
    ];

    public const WARN_DAYS = 30;

    /** Rappels avant échéance (jours) ; 0 = le jour où la pièce expire. */
    public const ALERT_DAYS = [30, 7, 0];

    /** Numéro d'inscription au registre VTC : « evtc 075 250 071 » → « EVTC075250071 » ; vide s'il n'est pas plausible. @param mixed $v */
    public static function evtc($v): string
    {
        $s = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', is_scalar($v) ? (string) $v : ''));
        return preg_match('/^(?:EVTC)?(\d{6,12})$/', $s, $m) === 1 ? 'EVTC' . $m[1] : '';
    }

    /** @param mixed $raw @return array<string,mixed> */
    public static function clean($raw): array
    {
        $r = is_array($raw) ? $raw : [];
        $t = static fn ($v, int $max): string => trim(mb_substr(wp_strip_all_tags((string) $v), 0, $max));
        $date = static fn ($v): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : '';
        $docs = [];
        $in = is_array($r['docs'] ?? null) ? $r['docs'] : [];
        foreach (self::DOCS as $k => $def) {
            $d = is_array($in[$k] ?? null) ? $in[$k] : [];
            $file = static fn ($v): string => preg_match('/^[A-Za-z0-9-]+\.(jpg|pdf)$/', (string) $v) ? (string) $v : '';
            $alerted = [];
            foreach ((is_array($d['alerted'] ?? null) ? $d['alerted'] : []) as $a) {
                if (preg_match('/^\d{4}-\d{2}-\d{2}:\d{1,2}$/', (string) $a)) {
                    $alerted[] = (string) $a;
                }
            }
            $docs[$k] = [
                'ok'              => !empty($d['ok']),
                'expires'         => $def[1] ? $date($d['expires'] ?? '') : '',
                'file'            => $file($d['file'] ?? ''),
                'pending'         => $file($d['pending'] ?? ''),
                'pending_expires' => $def[1] ? $date($d['pending_expires'] ?? '') : '',
                'sent_at'         => $date($d['sent_at'] ?? ''),
                'alerted'         => array_slice(array_values(array_unique($alerted)), -6),
            ];
        }
        $siret = preg_replace('/\D/', '', (string) ($r['siret'] ?? '')) ?? '';
        return [
            'status'  => isset(self::STATUS[$r['status'] ?? '']) ? (string) $r['status'] : 'independant',
            'company' => $t($r['company'] ?? '', 120),
            'siret'   => strlen($siret) === 14 ? $siret : '',
            'address' => $t($r['address'] ?? '', 200),
            'evtc'    => self::evtc($r['evtc'] ?? ''),
            'vat'     => ($r['vat'] ?? '') === 'assujetti' ? 'assujetti' : 'franchise',
            'vat_no'  => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($r['vat_no'] ?? '')) ?? ''),
            'mandate' => $date($r['mandate'] ?? ''),
            'docs'    => $docs,
            'notes'   => $t($r['notes'] ?? '', 500),
        ];
    }

    /**
     * État du dossier à une date : pièces expirées (bloquant), bientôt expirées, manquantes.
     *
     * @param array<string,mixed> $dossier
     * @return array{state:string,expired:array<int,string>,soon:array<int,array{doc:string,date:string}>,missing:array<int,string>}
     */
    public static function check(array $dossier, ?string $today = null): array
    {
        $today ??= wp_date('Y-m-d');
        $soonLimit = gmdate('Y-m-d', (int) strtotime($today . ' +' . self::WARN_DAYS . ' days'));
        $docs = is_array($dossier['docs'] ?? null) ? $dossier['docs'] : [];
        $expired = $soon = $missing = [];
        foreach (self::DOCS as $k => [$label, $withDate, $blocking]) {
            $d = $docs[$k] ?? ['ok' => false, 'expires' => ''];
            if (empty($d['ok'])) {
                if ($blocking) {
                    $missing[] = $label;
                }
                continue;
            }
            if ($withDate) {
                $e = (string) ($d['expires'] ?? '');
                if ($e === '') {
                    $missing[] = $label . ' (date d’échéance)';
                } elseif ($e < $today) {
                    $expired[] = $label;
                } elseif ($e <= $soonLimit) {
                    $soon[] = ['doc' => $label, 'date' => $e];
                }
            }
        }
        $state = $expired !== [] ? 'blocked' : ($missing !== [] ? 'incomplete' : ($soon !== [] ? 'soon' : 'ok'));
        return ['state' => $state, 'expired' => $expired, 'soon' => $soon, 'missing' => $missing];
    }
}
