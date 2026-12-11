<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Application\DriverDocs;
use FCP\Horizon\Application\Vault;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Domain\VaultCatalog;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Console › Classeur : toutes les pièces de la Maison, rangées par titulaire
 * (chauffeurs, clients, sociétés, partenaires), avec archives, refus, journal, export et destruction tracée.
 * Chauffeurs : gérant ou gestion des chauffeurs. Clients, sociétés et partenaires : gérant ou accès clients.
 */
final class VaultDesk
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $any = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::DRIVERS) || current_user_can(ClientAccounts::VIEW);
            $mgr = static fn (): bool => current_user_can(Roles::MANAGE);
            foreach ([
                ['GET', '', 'overview', $any], ['GET', '/owner', 'owner', $any], ['POST', '/upload', 'upload', $any], ['POST', '/status', 'status', $any],
                ['POST', '/hold', 'hold', $mgr], ['POST', '/relation', 'relation', $any], ['GET', '/file', 'file', $any], ['GET', '/zip', 'zip', $any],
                ['GET', '/destroy', 'destroyList', $mgr], ['POST', '/destroy', 'destroy', $mgr], ['POST', '/import', 'import', $mgr],
            ] as [$m, $p, $cb, $perm]) {
                register_rest_route(self::NS, '/console/classeur' . $p, ['methods' => $m, 'callback' => [$this, $cb], 'permission_callback' => $perm]);
            }
        });
    }

    private function v(): Vault
    {
        return new Vault($this->config);
    }

    private static function can(string $kind): bool
    {
        if (current_user_can(Roles::MANAGE)) {
            return true;
        }
        return $kind === 'driver' ? current_user_can(Roles::DRIVERS) : current_user_can(ClientAccounts::VIEW);
    }

    private static function actor(): string
    {
        $u = wp_get_current_user();
        return $u && $u->exists() ? (string) ($u->display_name ?: $u->user_login) : 'Maison';
    }

    /** Vue d'ensemble : un titulaire par ligne, avec ce qui demande attention. */
    public function overview(WP_REST_Request $r): WP_REST_Response
    {
        $v = $this->v();
        if (!$v->ready()) {
            return $this->out(['ok' => true, 'ready' => false], 200);
        }
        try {
            if (current_user_can(Roles::MANAGE) && !get_option('fcp_vault_imported')) {
                $this->importDrivers($v);
            }
            $today = wp_date('Y-m-d');
            $ended = $v->relations();
            $owners = [];
            $key = static fn (string $k, string $id): string => $k . ':' . $id;
            if (self::can('driver')) {
                foreach (Chauffeurs::all() as $c) {
                    $owners[$key('driver', $c['id'])] = ['kind' => 'driver', 'id' => $c['id'], 'name' => $c['name'], 'sub' => $c['stage'] === 'candidate' ? 'Candidat' : ($c['active'] ? 'Actif' : 'Inactif'), 'docs' => [], 'pending' => 0];
                }
            }
            foreach ($v->all() as $d) {
                if (!self::can((string) $d['owner_kind'])) {
                    continue;
                }
                $k = $key((string) $d['owner_kind'], (string) $d['owner_id']);
                $owners[$k] ??= ['kind' => $d['owner_kind'], 'id' => $d['owner_id'], 'name' => $d['owner_name'] ?: '—', 'sub' => $d['owner_kind'] === 'driver' ? 'Ancien chauffeur' : '', 'docs' => [], 'pending' => 0];
                $owners[$k]['docs'][] = $d;
            }
            $rows = [];
            $stats = ['expired' => 0, 'soon' => 0, 'missing' => 0, 'pending' => 0, 'destroy' => 0];
            foreach ($owners as $k => $o) {
                $cur = [];
                $n = ['current' => 0, 'archived' => 0, 'refused' => 0, 'pending' => 0];
                $exp = 0;
                $soon = 0;
                $destroy = 0;
                $last = '';
                foreach ($o['docs'] as $d) {
                    $n[$d['status']] = ($n[$d['status']] ?? 0) + 1;
                    if ($d['status'] === 'current') {
                        $cur[$d['category']] = true;
                        $st = VaultCatalog::validity((string) ($d['valid_until'] ?? ''), $today);
                        $exp += $st === 'expired' ? 1 : 0;
                        $soon += $st === 'soon' ? 1 : 0;
                    }
                    if (($d['keep_until'] ?? '') !== '' && $d['keep_until'] < $today && empty($d['legal_hold'])) {
                        $destroy++;
                    }
                    $last = max($last, substr((string) $d['uploaded_at'], 0, 10));
                }
                $missing = [];
                if (!isset($ended[$k]) && in_array($o['kind'], ['driver', 'partner'], true) && ($o['kind'] !== 'driver' || $o['sub'] !== 'Ancien chauffeur')) {
                    foreach (VaultCatalog::CATEGORIES[$o['kind']] as $cat => $def) {
                        if ($def[3] && empty($cur[$cat])) {
                            $missing[] = $def[0];
                        }
                    }
                }
                $rows[] = ['kind' => $o['kind'], 'id' => $o['id'], 'name' => $o['name'], 'sub' => $o['sub'], 'counts' => $n, 'expired' => $exp, 'soon' => $soon,
                    'missing' => $missing, 'destroy' => $destroy, 'ended' => $ended[$k] ?? '', 'last' => $last];
                $stats['expired'] += $exp;
                $stats['soon'] += $soon;
                $stats['missing'] += $missing !== [] ? 1 : 0;
                $stats['pending'] += $n['pending'];
                $stats['destroy'] += $destroy;
            }
            usort($rows, static fn ($a, $b) => strcmp($a['kind'] . mb_strtolower($a['name']), $b['kind'] . mb_strtolower($b['name'])));
            return $this->out(['ok' => true, 'ready' => true, 'owners' => $rows, 'stats' => $stats, 'kinds' => VaultCatalog::KINDS, 'catalog' => self::catalog(),
                'canManage' => current_user_can(Roles::MANAGE)], 200);
        } catch (\Throwable $e) {
            Logger::error('Classeur illisible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Classeur momentanément indisponible.'], 503);
        }
    }

    /** @return array<string,array<string,array{label:string,validity:bool,rule:string,required:bool}>> */
    private static function catalog(): array
    {
        $out = [];
        foreach (VaultCatalog::CATEGORIES as $kind => $cats) {
            foreach ($cats as $cat => $def) {
                $out[$kind][$cat] = ['label' => $def[0], 'validity' => $def[1], 'rule' => VaultCatalog::ruleText($kind, $cat), 'required' => $def[3]];
            }
        }
        return $out;
    }

    public function owner(WP_REST_Request $r): WP_REST_Response
    {
        $kind = VaultCatalog::kind((string) $r->get_param('kind'));
        $id = (string) $r->get_param('id');
        if ($kind === '' || $id === '' || !self::can($kind)) {
            return $this->out(['ok' => false, 'message' => 'Titulaire introuvable.'], 404);
        }
        $v = $this->v();
        $docs = array_map(static function (array $d): array {
            $d['label'] = VaultCatalog::label((string) $d['owner_kind'], (string) $d['category']);
            $d['validity'] = $d['status'] === 'current' ? VaultCatalog::validity((string) ($d['valid_until'] ?? ''), wp_date('Y-m-d')) : '';
            unset($d['file']);
            return $d;
        }, $v->documents($kind, $id));
        return $this->out(['ok' => true, 'kind' => $kind, 'id' => $id, 'docs' => $docs, 'events' => $v->events($kind, $id, 60), 'ended' => $v->endedOn($kind, $id)], 200);
    }

    public function upload(WP_REST_Request $r): WP_REST_Response
    {
        $kind = VaultCatalog::kind((string) $r->get_param('kind'));
        $id = trim((string) $r->get_param('id'));
        if ($kind === '' || $id === '' || !self::can($kind)) {
            return $this->out(['ok' => false, 'message' => 'Choisissez le titulaire de la pièce.'], 422);
        }
        try {
            $f = Vault::decode((string) $r->get_param('file'));
            $name = trim((string) $r->get_param('name'));
            if ($kind === 'driver' && ($c = Chauffeurs::find($id)) !== null) {
                $name = $c['name'];
            }
            $row = $this->v()->deposit($kind, $id, $name, (string) $r->get_param('category'), $f['bin'], $f['mime'], $f['ext'], [
                'title' => (string) $r->get_param('title'), 'doc_date' => (string) $r->get_param('doc_date'), 'valid_until' => (string) $r->get_param('valid_until'),
                'note' => (string) $r->get_param('note'), 'source' => 'console', 'by' => self::actor(), 'status' => 'current',
            ]);
            // Pièce réglementaire d'un chauffeur déposée par la Maison : le dossier chauffeur (rappels, blocage) suit.
            if ($kind === 'driver' && isset(DriverDossier::DOCS[(string) $row['category']])) {
                Chauffeurs::updateDoc($id, (string) $row['category'], static fn (array $x): array => array_merge($x, ['ok' => true, 'expires' => (string) ($row['valid_until'] ?? ''), 'alerted' => []]));
            }
            return $this->out(['ok' => true, 'doc' => ['id' => $row['id']]], 200);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Logger::error('Classeur : dépôt impossible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Le dépôt n’a pas abouti. Réessayez.'], 503);
        }
    }

    /** Valider, archiver ou refuser une pièce (les pièces envoyées par un chauffeur passent par son dossier, pour garder les rappels). */
    public function status(WP_REST_Request $r): WP_REST_Response
    {
        $v = $this->v();
        $d = $v->get((string) $r->get_param('id'));
        if ($d === null || !self::can((string) $d['owner_kind'])) {
            return $this->out(['ok' => false, 'message' => 'Pièce introuvable.'], 404);
        }
        $st = (string) $r->get_param('status');
        if ($st === 'refused' && trim((string) $r->get_param('reason')) === '') {
            return $this->out(['ok' => false, 'message' => 'Indiquez le motif du refus.'], 422);
        }
        if ($d['owner_kind'] === 'driver' && $d['status'] === 'pending' && isset(DriverDossier::DOCS[(string) $d['category']])) {
            DriverDocs::review((string) $d['owner_id'], (string) $d['category'], $st === 'current', (string) $r->get_param('valid_until'), self::actor(), (string) $r->get_param('reason'));
            return $this->out(['ok' => true], 200);
        }
        $ok = $v->setStatus((string) $d['id'], $st, self::actor(), (string) $r->get_param('reason'), (string) $r->get_param('valid_until'));
        return $this->out(['ok' => $ok !== null], $ok !== null ? 200 : 422);
    }

    public function hold(WP_REST_Request $r): WP_REST_Response
    {
        $this->v()->hold((string) $r->get_param('id'), (bool) $r->get_param('on'), self::actor());
        return $this->out(['ok' => true], 200);
    }

    public function relation(WP_REST_Request $r): WP_REST_Response
    {
        $kind = VaultCatalog::kind((string) $r->get_param('kind'));
        if ($kind === '' || !self::can($kind)) {
            return $this->out(['ok' => false], 403);
        }
        $this->v()->endRelation($kind, (string) $r->get_param('id'), (string) $r->get_param('ended_on'), self::actor());
        return $this->out(['ok' => true], 200);
    }

    public function file(WP_REST_Request $r): WP_REST_Response
    {
        $v = $this->v();
        $d = $v->get((string) $r->get_param('id'));
        if ($d === null || $d['status'] === 'destroyed' || !self::can((string) $d['owner_kind'])) {
            return $this->out(['ok' => false, 'message' => 'Pièce introuvable.'], 404);
        }
        $v->serve($d, self::actor(), (bool) $r->get_param('dl'));
    }

    public function zip(WP_REST_Request $r): WP_REST_Response
    {
        $kind = VaultCatalog::kind((string) $r->get_param('kind'));
        $id = (string) $r->get_param('id');
        if ($kind === '' || !self::can($kind)) {
            return $this->out(['ok' => false], 403);
        }
        try {
            $tmp = $this->v()->zip($kind, $id, self::actor());
        } catch (\Throwable $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 503);
        }
        $name = sanitize_title((string) $r->get_param('name')) ?: $kind . '-' . $id;
        nocache_headers();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="classeur-' . $name . '-' . wp_date('Y-m-d') . '.zip"');
        header('Content-Length: ' . (string) filesize($tmp));
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    public function destroyList(WP_REST_Request $r): WP_REST_Response
    {
        $items = array_map(static fn (array $d): array => $d + ['label' => VaultCatalog::label((string) $d['owner_kind'], (string) $d['category'])], $this->v()->toDestroy(wp_date('Y-m-d')));
        return $this->out(['ok' => true, 'items' => $items], 200);
    }

    /** Destruction confirmée par le gérant, pièce par pièce (jamais automatique). */
    public function destroy(WP_REST_Request $r): WP_REST_Response
    {
        $n = 0;
        foreach (array_slice((array) $r->get_param('ids'), 0, 200) as $id) {
            $n += $this->v()->destroy((string) $id, self::actor()) ? 1 : 0;
        }
        return $this->out(['ok' => true, 'destroyed' => $n], 200);
    }

    public function import(WP_REST_Request $r): WP_REST_Response
    {
        return $this->out(['ok' => true, 'imported' => $this->importDrivers($this->v(), true)], 200);
    }

    /** Reprise des pièces chauffeurs déjà déposées (une fois) : en cours et en attente. */
    private function importDrivers(Vault $v, bool $force = false): int
    {
        if (!$force && get_option('fcp_vault_imported')) {
            return 0;
        }
        $n = 0;
        foreach (Chauffeurs::all() as $c) {
            foreach (($c['dossier']['docs'] ?? []) as $doc => $x) {
                foreach (['file' => 'current', 'pending' => 'pending'] as $f => $status) {
                    $file = (string) ($x[$f] ?? '');
                    if ($file === '' || $v->byFile('driver', $c['id'], 'docs/' . basename($file)) !== null) {
                        continue;
                    }
                    $p = DriverDocs::dir() . '/' . basename($file);
                    if (!is_file($p)) {
                        continue;
                    }
                    $v->register('driver', $c['id'], $c['name'], VaultCatalog::exists('driver', (string) $doc) ? (string) $doc : 'other', 'docs/' . basename($file),
                        str_ends_with($file, '.pdf') ? 'application/pdf' : 'image/jpeg', (int) filesize($p), (string) hash_file('sha256', $p),
                        ['status' => $status, 'valid_until' => (string) ($status === 'current' ? ($x['expires'] ?? '') : ($x['pending_expires'] ?? '')), 'source' => 'import', 'by' => 'Reprise du dossier chauffeur',
                            'title' => DriverDossier::DOCS[$doc][0] ?? '']);
                    $n++;
                }
            }
        }
        update_option('fcp_vault_imported', gmdate('c'), false);
        return $n;
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $res = new WP_REST_Response($data, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
