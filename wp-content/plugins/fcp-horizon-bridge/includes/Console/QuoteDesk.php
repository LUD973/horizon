<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Application\MissionOrder;
use FCP\Horizon\Application\QuoteService;
use FCP\Horizon\Domain\Quotes;
use FCP\Horizon\Support\Config;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Console › Devis : propositions établies pour les clients venus par téléphone, WhatsApp, e-mail ou recommandation.
 * Liste, édition, envoi (e-mail + message WhatsApp prêt), versions, virement reçu, confirmation, réglages bancaires.
 */
final class QuoteDesk
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $can = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE);
            $mgr = static fn (): bool => current_user_can(Roles::MANAGE);
            register_rest_route(self::NS, '/console/quotes', ['methods' => 'GET', 'callback' => [$this, 'list'], 'permission_callback' => $can]);
            register_rest_route(self::NS, '/console/quotes', ['methods' => 'POST', 'callback' => [$this, 'save'], 'permission_callback' => $can]);
            register_rest_route(self::NS, '/console/quotes/one', ['methods' => 'GET', 'callback' => [$this, 'one'], 'permission_callback' => $can]);
            register_rest_route(self::NS, '/console/quotes/act', ['methods' => 'POST', 'callback' => [$this, 'act'], 'permission_callback' => $can]);
            register_rest_route(self::NS, '/console/quotes/settings', ['methods' => 'POST', 'callback' => [$this, 'settings'], 'permission_callback' => $mgr]);
        });
    }

    /** @param array<string,mixed> $q @return array<string,mixed> */
    public static function present(array $q): array
    {
        $today = wp_date('Y-m-d');
        $t = Quotes::totalsOf($q);
        $st = Quotes::status($q, $today);
        $dates = array_values(array_filter(array_column($q['lines'] ?? [], 'date')));
        sort($dates);
        return [
            'id'       => (string) $q['id'],
            'num'      => (string) $q['num'],
            'version'  => (int) ($q['version'] ?? 1),
            'client'   => trim((string) ($q['client']['first'] ?? '') . ' ' . (string) ($q['client']['last'] ?? '')) ?: '—',
            'company'  => (string) ($q['client']['company'] ?? ''),
            'origin'   => Quotes::ORIGINS[$q['origin'] ?? 'other'] ?? 'Autre',
            'heading'  => Quotes::heading($q),
            'first'    => $dates[0] ?? '',
            'total'    => $t['ttc'],
            'margin'   => $t['margin'],
            'status'   => $st,
            'label'    => Quotes::STATUS[$st] ?? $st,
            'follow'   => Quotes::followUp($q, gmdate('c')),
            'method'   => (string) ($q['accepted']['method'] ?? ''),
            'until'    => (string) ($q['issued']['until'] ?? ''),
            'balance'  => Quotes::balanceOpen($q) && !empty($q['paid']) ? ['amount' => Quotes::balanceAmount($q), 'due' => Quotes::balanceDue($q)] : null,
            'created'  => (string) ($q['created_at'] ?? ''),
        ];
    }

    public function list(): WP_REST_Response
    {
        $all = Quotes::all();
        usort($all, static fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));
        return $this->out([
            'ok'       => true,
            'items'    => array_map([self::class, 'present'], $all),
            'settings' => QuoteService::settings(),
            'subs'     => array_map(static fn (array $s): array => ['label' => $s[0], 'vat' => $s[1]], Quotes::SUBS),
            'origins'  => Quotes::ORIGINS,
            'ranges'   => Quotes::RANGES,
            'statuses' => Quotes::STATUS,
            'alert'    => Quotes::MARGIN_ALERT,
            'catalog'  => self::catalog(),
            'groupRows' => \FCP\Horizon\Domain\QuoteCatalog::GROUP_ROWS,
            'maxDisc'  => current_user_can(Roles::MANAGE) ? 90 : 10,
            'canManage' => current_user_can(Roles::MANAGE),
            'payRule'  => ['from' => Quotes::DEPOSIT_FROM, 'pct' => Quotes::DEPOSIT_PCT, 'within' => Quotes::FULL_WITHIN_DAYS, 'today' => wp_date('Y-m-d')],
        ]);
    }

    /** Tarifs de la grille par prestation et par gamme (prix client et coût), pour l'éditeur. @return array<int,array<string,mixed>> */
    public static function catalog(): array
    {
        $rules = Finance::rules();
        $s = QuoteService::settings();
        return \FCP\Horizon\Domain\QuoteCatalog::build(
            \FCP\Horizon\Domain\Pricing\PriceCalculator::grid(),
            is_array($rules['sub']['grid'] ?? null) ? $rules['sub']['grid'] : [],
            \FCP\Horizon\Domain\Pricing\PriceCalculator::tourGrid(),
            $s['groups'],
            (float) ($rules['pct'] ?? 70),
            (float) $s['group_margin']
        );
    }

    public function one(WP_REST_Request $r): WP_REST_Response
    {
        $q = Quotes::find((string) $r->get_param('id'));
        if ($q === null) {
            return $this->out(['ok' => false, 'message' => 'Devis introuvable.'], 404);
        }
        return $this->out(['ok' => true] + $this->full($q));
    }

    /** @param array<string,mixed> $q @return array<string,mixed> */
    private function full(array $q): array
    {
        unset($q['key_hint']);
        return [
            'quote'   => $q,
            'summary' => self::present($q),
            'totals'  => Quotes::totalsOf($q),
            'due'     => Quotes::dueNow($q, wp_date('Y-m-d')),
            'suggest' => ['mode' => Quotes::suggestedMode($q, wp_date('Y-m-d')), 'from' => Quotes::DEPOSIT_FROM, 'pct' => Quotes::DEPOSIT_PCT, 'within' => Quotes::FULL_WITHIN_DAYS],
            'balance' => !empty($q['paid']) && (Quotes::balanceOpen($q) || !empty($q['balance']['paid'])) ? [
                'amount' => Quotes::balanceAmount($q),
                'due'    => Quotes::balanceDue($q),
                'paid'   => $q['balance']['paid'] ?? null,
                'sent'   => $q['balance']['sent'] ?? [],
                'link'   => (string) ($q['balance']['link'] ?? ''),
                'ref'    => Quotes::balanceRef($q),
                'transfer_at' => (string) ($q['balance']['transfer_at'] ?? ''),
                'message' => Quotes::balanceOpen($q) ? QuoteService::balanceMessage($q) : null,
            ] : null,
            'missing' => Quotes::missing($q),
            'link'    => QuoteService::link($q),
            'pdf'     => add_query_arg('pdf', '1', QuoteService::link($q)),
        ];
    }

    /** Création ou modification. Une proposition envoyée ne se modifie plus : on en fait une nouvelle version. */
    public function save(WP_REST_Request $r): WP_REST_Response
    {
        $in = (array) $r->get_json_params();
        $cur = [];
        if (($in['id'] ?? '') !== '') {
            $cur = Quotes::find((string) $in['id']) ?? [];
            if ($cur === []) {
                return $this->out(['ok' => false, 'message' => 'Devis introuvable.'], 404);
            }
            if (Quotes::status($cur, wp_date('Y-m-d')) !== 'draft') {
                return $this->out(['ok' => false, 'message' => 'Cette proposition a déjà été envoyée : créez une nouvelle version pour la modifier.'], 409);
            }
        }
        $q = Quotes::normalize($in, $cur);
        // Remises : l'équipe accorde seule jusqu'à 10 % ; au-delà, le gérant.
        if (!current_user_can(Roles::MANAGE)) {
            $over = (float) $q['disc'] > 10 || array_filter($q['lines'], static fn (array $l): bool => (float) ($l['disc'] ?? 0) > 10) !== [];
            if ($over) {
                return $this->out(['ok' => false, 'message' => 'Une remise de plus de 10 % est accordée par le gérant.'], 403);
            }
        }
        if ($cur === []) {
            $q['created_at'] = gmdate('c');
            $q['created_by'] = $this->actor();
            if (($q['intro'] ?? '') === '') {
                $q['intro'] = QuoteService::settings()['intro'];
            }
            $q = Quotes::log($q, 'Créée', $this->actor(), gmdate('c'));
        }
        $q = Quotes::put($q, wp_date('Y'));
        return $this->out(['ok' => true] + $this->full($q));
    }

    public function act(WP_REST_Request $r): WP_REST_Response
    {
        $q = Quotes::find((string) $r->get_param('id'));
        if ($q === null) {
            return $this->out(['ok' => false, 'message' => 'Devis introuvable.'], 404);
        }
        $svc = new QuoteService($this->config);
        $by = $this->actor();
        $today = wp_date('Y-m-d');
        $st = Quotes::status($q, $today);
        $extra = [];
        switch ((string) $r->get_param('action')) {
            case 'send':
                if (!in_array($st, ['draft', 'sent', 'opened', 'expired'], true)) {
                    return $this->out(['ok' => false, 'message' => 'Cette proposition ne peut plus être envoyée.'], 409);
                }
                $miss = Quotes::missing($q);
                if ($miss !== []) {
                    return $this->out(['ok' => false, 'message' => 'Avant l’envoi, ajoutez : ' . implode(', ', $miss) . '.'], 422);
                }
                $res = $svc->send($q, $by, (bool) $r->get_param('mail'));
                $q = $res['quote'];
                $extra = ['wa' => $res['wa'], 'text' => $res['text'], 'mailed' => $res['mailed'], 'url' => $res['url']];
                break;
            case 'version':
                if (in_array($st, ['accepted', 'paid', 'deposit', 'late'], true)) {
                    return $this->out(['ok' => false, 'message' => 'Proposition acceptée : elle ne se modifie plus.'], 409);
                }
                $q = Quotes::log(Quotes::newVersion($q, gmdate('c')), 'Nouvelle version préparée', $by, gmdate('c'));
                $q = Quotes::put($q, wp_date('Y'));
                break;
            case 'duplicate':
                $copy = Quotes::duplicate($q);
                $copy['created_at'] = gmdate('c');
                $copy['created_by'] = $by;
                $copy = Quotes::log($copy, 'Copie de ' . $q['num'], $by, gmdate('c'));
                $q = Quotes::put($copy, wp_date('Y'));
                break;
            case 'refuse':
                if (in_array($st, ['accepted', 'paid', 'deposit', 'late'], true)) {
                    return $this->out(['ok' => false, 'message' => 'Proposition déjà acceptée.'], 409);
                }
                $why = trim(mb_substr(sanitize_text_field((string) $r->get_param('reason')), 0, 200));
                $q['refused'] = ['at' => gmdate('c'), 'reason' => $why, 'by' => $by];
                $q = Quotes::put(Quotes::log($q, 'Sans suite' . ($why !== '' ? ' : ' . $why : ''), $by, gmdate('c')), wp_date('Y'));
                break;
            case 'reopen':
                unset($q['refused']);
                $q = Quotes::put(Quotes::log($q, 'Rouverte', $by, gmdate('c')), wp_date('Y'));
                break;
            case 'delete':
                if ($st !== 'draft') {
                    return $this->out(['ok' => false, 'message' => 'Seul un brouillon jamais envoyé peut être supprimé. Classez la proposition « sans suite ».'], 409);
                }
                Quotes::remove((string) $q['id']);
                return $this->out(['ok' => true, 'deleted' => true]);
            case 'transfer':
                if (!current_user_can(Roles::MANAGE) && !current_user_can(Roles::VALIDATE)) {
                    return $this->out(['ok' => false, 'message' => 'Réservé au gérant.'], 403);
                }
                if ($st !== 'accepted') {
                    return $this->out(['ok' => false, 'message' => 'Aucun virement n’est attendu pour cette proposition.'], 409);
                }
                $cents = Quotes::cents($r->get_param('amount')) ?? (int) ($q['accepted']['amount'] ?? Quotes::dueNow($q));
                if ($cents < 100) {
                    return $this->out(['ok' => false, 'message' => 'Indiquez le montant reçu.'], 422);
                }
                try {
                    $q = $svc->transferReceived($q, $cents, $by);
                } catch (\Throwable $e) {
                    return $this->out(['ok' => false, 'message' => 'Enregistrement impossible pour le moment : réessayez.'], 502);
                }
                break;
            case 'confirm':
                if (!current_user_can(Roles::MANAGE)) {
                    return $this->out(['ok' => false, 'message' => 'Réservé au gérant.'], 403);
                }
                if (in_array($st, ['paid', 'deposit', 'late', 'draft', 'refused'], true) || Quotes::missing($q) !== []) {
                    return $this->out(['ok' => false, 'message' => 'Envoyez d’abord la proposition au client.'], 409);
                }
                $q = $svc->paid((string) $q['num'], 'console', 0, $by);
                break;
            case 'balance_received':
                if (!current_user_can(Roles::MANAGE) && !current_user_can(Roles::VALIDATE)) {
                    return $this->out(['ok' => false, 'message' => 'Réservé au gérant.'], 403);
                }
                if (!in_array($st, ['deposit', 'late'], true)) {
                    return $this->out(['ok' => false, 'message' => 'Aucun solde n’est attendu pour cette proposition.'], 409);
                }
                $cents = Quotes::cents($r->get_param('amount')) ?? Quotes::balanceAmount($q);
                if ($cents < 100) {
                    return $this->out(['ok' => false, 'message' => 'Indiquez le montant reçu.'], 422);
                }
                $via = in_array((string) $r->get_param('via'), ['transfer', 'revolut', 'other'], true) ? (string) $r->get_param('via') : 'transfer';
                try {
                    $q = $svc->balanceReceived($q, $cents, $via, $by);
                } catch (\Throwable $e) {
                    return $this->out(['ok' => false, 'message' => 'Enregistrement impossible pour le moment : réessayez.'], 502);
                }
                break;
            case 'balance_link':
                if (!in_array($st, ['deposit', 'late'], true)) {
                    return $this->out(['ok' => false, 'message' => 'Aucun solde n’est attendu pour cette proposition.'], 409);
                }
                $url = trim((string) $r->get_param('url'));
                if ($url !== '' && (!preg_match('#^https://[^\s]+$#i', $url) || wp_http_validate_url($url) === false)) {
                    return $this->out(['ok' => false, 'message' => 'Collez un lien de paiement complet, qui commence par https://'], 422);
                }
                $q['balance'] = (is_array($q['balance'] ?? null) ? $q['balance'] : []);
                $q['balance']['link'] = esc_url_raw($url);
                $q = Quotes::put(Quotes::log($q, $url !== '' ? 'Lien de paiement externe enregistré pour le solde' : 'Lien de paiement externe retiré (retour à Stripe)', $by, gmdate('c')), wp_date('Y'));
                break;
            case 'balance_remind':
                if (!in_array($st, ['deposit', 'late'], true)) {
                    return $this->out(['ok' => false, 'message' => 'Aucun solde n’est attendu pour cette proposition.'], 409);
                }
                $q = $svc->remind($q, 'manual', $by);
                $msg = QuoteService::balanceMessage($q);
                $extra = ['wa' => $msg['wa'], 'text' => $msg['text'], 'mailed' => ($q['client']['email'] ?? '') !== '', 'url' => QuoteService::link($q)];
                break;
            default:
                return $this->out(['ok' => false, 'message' => 'Action inconnue.'], 400);
        }
        return $this->out(['ok' => true] + $this->full($q) + $extra);
    }

    public function settings(WP_REST_Request $r): WP_REST_Response
    {
        return $this->out(['ok' => true, 'settings' => QuoteService::saveSettings((array) $r->get_json_params()), 'legal' => MissionOrder::legal()]);
    }

    private function actor(): string
    {
        $u = wp_get_current_user();
        return $u && $u->user_login ? (string) $u->user_login : 'Console';
    }

    /** @param array<string,mixed> $d */
    private function out(array $d, int $status = 200): WP_REST_Response
    {
        $res = new WP_REST_Response($d, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
