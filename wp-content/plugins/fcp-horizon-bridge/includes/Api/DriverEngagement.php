<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

use FCP\Horizon\Application\DriverQuality;
use FCP\Horizon\Application\PushNotifier;
use FCP\Horizon\Console\Roles;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverCharter;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\EmailLayout;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\PdfDoc;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Horizon Driver — « Mon engagement auprès de la Maison » (application chauffeur) et
 * Chauffeurs › Qualité & Conformité (Console).
 *
 * Chauffeur (lien signé d/k, n'accède qu'à ses propres données) :
 *   GET  /driver/engagement            charte en vigueur, statut de signature, historique, score, formations, signalements
 *   POST /driver/engagement/sign       signature (4 cases + signature manuscrite)
 *   GET  /driver/engagement/pdf        charte signée (PDF)
 *   POST /driver/engagement/observe    observations ou contestation d'un signalement
 *   POST /driver/engagement/training   module de formation suivi
 * Console (gérant ou gestion des chauffeurs) : /console/quality/…
 */
final class DriverEngagement
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $open = '__return_true';
            $can = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::DRIVERS);
            register_rest_route(self::NS, '/driver/engagement', ['methods' => 'GET', 'callback' => [$this, 'mine'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/driver/engagement/sign', ['methods' => 'POST', 'callback' => [$this, 'sign'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/driver/engagement/pdf', ['methods' => 'GET', 'callback' => [$this, 'pdfMine'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/driver/engagement/observe', ['methods' => 'POST', 'callback' => [$this, 'observe'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/driver/engagement/training', ['methods' => 'POST', 'callback' => [$this, 'trainingDone'], 'permission_callback' => $open]);
            foreach ([
                ['GET', '', 'overview'], ['GET', '/driver', 'driverDetail'], ['GET', '/pdf', 'pdfAdmin'], ['GET', '/export', 'export'], ['GET', '/audit', 'audit'],
                ['GET', '/version', 'versionGet'], ['POST', '/version', 'versionSave'], ['POST', '/evaluate', 'evaluate'], ['POST', '/incident', 'incident'],
                ['POST', '/decide', 'decide'], ['POST', '/suspend', 'suspend'], ['POST', '/training', 'training'], ['POST', '/settings', 'settings'], ['POST', '/notify', 'notify'],
            ] as [$m, $path, $cb]) {
                register_rest_route(self::NS, '/console/quality' . $path, ['methods' => $m, 'callback' => [$this, $cb], 'permission_callback' => $can]);
            }
        });
    }

    private function q(): DriverQuality
    {
        return new DriverQuality($this->config);
    }

    private function driver(WP_REST_Request $r): ?array
    {
        $c = Chauffeurs::find((string) $r->get_param('d'));
        if ($c === null || (!$c['active'] && $c['stage'] !== 'candidate') || !hash_equals(DriverController::signDriver($c), (string) $r->get_param('k'))) {
            return null;
        }
        return $c;
    }

    private function actor(): string
    {
        $u = wp_get_current_user();
        return $u && $u->exists() ? (string) ($u->display_name ?: $u->user_login) : 'Maison';
    }

    // =============================== Chauffeur ===============================

    public function mine(WP_REST_Request $r): WP_REST_Response
    {
        $d = $this->driver($r);
        if ($d === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        $q = $this->q();
        if (!$q->ready()) {
            return $this->out(['ok' => true, 'ready' => false], 200);
        }
        try {
            $lang = DriverCharter::lang((string) ($r->get_param('lang') ?: ($d['lang'] ?? 'fr')));
            $cur = $q->currentVersion();
            $acc = $q->acceptances($d['id']);
            $signedCur = $cur !== null && (bool) array_filter($acc, static fn ($a) => $a['version_id'] === $cur['id']);
            $settings = $q->settings();
            $score = DriverQuality::score($q->evaluations($d['id'], 20), (int) $settings['min_evaluations'], wp_date('Y-m-d'));
            $incidents = array_map(static fn (array $i): array => [
                'id' => $i['id'], 'at' => substr((string) $i['occurred_at'], 0, 10), 'severity' => DriverQuality::SEVERITY[$i['severity']] ?? '', 'nature' => $i['nature'], 'description' => $i['description'],
                'mission' => (string) ($i['mission_ref'] ?? ''), 'status' => $i['status'], 'statusLabel' => DriverQuality::INCIDENT_STATUS[$i['status']] ?? '', 'observations' => (string) ($i['driver_observations'] ?? ''),
                'decision' => $i['status'] === 'closed' ? (string) ($i['decision'] ?? '') : '', 'canObserve' => $i['status'] !== 'closed',
            ], $q->incidents($d['id'], 30));
            $susp = $q->complianceMap()[$d['id']] ?? ['ok' => true, 'reason' => ''];
            $changes = is_array($cur['changes'][$lang] ?? null) ? $cur['changes'][$lang] : (is_array($cur['changes']['fr'] ?? null) ? $cur['changes']['fr'] : []);
            return $this->out(['ok' => true, 'ready' => true, 'lang' => $lang, 'langs' => DriverCharter::LANGS,
                'version' => $cur === null ? null : ['id' => $cur['id'], 'version' => $cur['version'], 'deadline' => $cur['deadline_at'] ? wp_date('d/m/Y', (int) strtotime((string) $cur['deadline_at'])) : '', 'changes' => $changes,
                    'isUpdate' => $acc !== [] && !$signedCur],
                'charter' => $cur === null ? null : DriverCharter::inLang((array) $cur['content'], $lang),
                'status' => $signedCur ? 'signed' : ($acc === [] ? 'pending' : 'outdated'),
                'history' => array_map(static fn (array $a): array => ['id' => $a['id'], 'version' => $a['version'], 'lang' => $a['lang'], 'at' => wp_date('d/m/Y à H:i', (int) strtotime((string) $a['signed_at']))], $acc),
                'me' => ['name' => $d['name'], 'company' => (string) ($d['dossier']['company'] ?? ''), 'id' => strtoupper($d['id'])],
                // Suivi qualité masqué pour ce chauffeur : la Maison évalue toujours, rien n'apparaît dans son application.
                'score' => $d['quality'] ? $score : null, 'criteria' => DriverQuality::CRITERIA,
                'trainings' => array_map(static fn (array $t): array => ['code' => $t['module_code'], 'title' => $t['title'], 'url' => (string) ($t['url'] ?? ''), 'status' => $t['status']], $q->trainingRecords($d['id'])),
                'incidents' => $incidents,
                'suspended' => !$susp['ok'] ? $susp['reason'] : '',
            ], 200);
        } catch (\Throwable $e) {
            Logger::error('Engagement chauffeur illisible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Service momentanément indisponible.'], 503);
        }
    }

    public function sign(WP_REST_Request $r): WP_REST_Response
    {
        $d = $this->driver($r);
        if ($d === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        if (!(new RateLimiter(5))->allow('drvsign_' . $d['id'])) {
            return $this->out(['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans une minute.'], 429);
        }
        try {
            $row = $this->q()->sign($d, (string) $r->get_param('version_id'), (string) $r->get_param('lang'), (array) $r->get_param('checks'),
                (string) $r->get_param('signature'), $this->ip(), (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), (string) $r->get_param('client_time'));
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Logger::error('Signature de la charte impossible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'La signature n’a pas pu être enregistrée. Réessayez.'], 503);
        }
        $this->notifyDriver($d, 'Votre engagement est officialisé', 'Votre charte signée (version ' . $row['version'] . ') est disponible dans votre espace.', 'profil');
        $this->alertMaison('Charte signée : ' . $d['name'], $d['name'] . ' a signé la charte d’engagement (version ' . $row['version'] . ', ' . strtoupper((string) $row['lang']) . ') le ' . wp_date('d/m/Y à H:i') . '.'
            . ($d['stage'] === 'candidate' ? "\nCandidat : son dossier attend votre validation dans la Console, onglet Chauffeurs." : ''));
        return $this->out(['ok' => true, 'id' => $row['id'], 'at' => wp_date('d/m/Y à H:i', (int) strtotime((string) ($row['signed_at'] ?? 'now'))), 'version' => $row['version']], 200);
    }

    public function pdfMine(WP_REST_Request $r): WP_REST_Response
    {
        $d = $this->driver($r);
        if ($d === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        $a = $this->q()->acceptance((string) $r->get_param('id'));
        if ($a === null || $a['driver_id'] !== $d['id']) {
            return $this->out(['ok' => false, 'message' => 'Document introuvable.'], 404);
        }
        $this->sendPdf($a);
    }

    public function observe(WP_REST_Request $r): WP_REST_Response
    {
        $d = $this->driver($r);
        if ($d === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        try {
            $this->q()->observe($d['id'], (string) $r->get_param('id'), (string) $r->get_param('text'), (bool) $r->get_param('contest'));
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        $this->alertMaison('Observations d’un chauffeur : ' . $d['name'], $d['name'] . ((bool) $r->get_param('contest') ? ' conteste un signalement' : ' a répondu à un signalement') . '. Examinez-le dans la Console › Chauffeurs › Qualité & Conformité.');
        return $this->out(['ok' => true], 200);
    }

    public function trainingDone(WP_REST_Request $r): WP_REST_Response
    {
        $d = $this->driver($r);
        if ($d === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        try {
            $this->q()->trainingStatus($d['id'], (string) $r->get_param('code'), 'completed', 'chauffeur');
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        return $this->out(['ok' => true], 200);
    }

    // =============================== Console ===============================

    public function overview(WP_REST_Request $r): WP_REST_Response
    {
        $q = $this->q();
        if (!$q->ready()) {
            return $this->out(['ok' => true, 'ready' => false], 200);
        }
        try {
            $cur = $q->currentVersion();
            $settings = $q->settings();
            $signedBy = [];
            $lastSign = [];
            foreach ((new \FCP\Horizon\Data\SupabaseClient($this->config))->select('driver_charter_acceptances', ['select' => 'driver_id,version_id,version,signed_at', 'order' => 'signed_at.desc', 'limit' => '2000']) as $a) {
                $lastSign[$a['driver_id']] ??= $a;
                if ($cur !== null && $a['version_id'] === $cur['id']) {
                    $signedBy[$a['driver_id']] = $a;
                }
            }
            $scores = [];
            foreach ((new \FCP\Horizon\Data\SupabaseClient($this->config))->select('driver_quality_scores', ['select' => 'driver_id,total,created_at', 'order' => 'created_at.desc', 'limit' => '3000']) as $s) {
                $scores[$s['driver_id']][] = $s;
            }
            $inc = [];
            foreach ($q->incidents(null, 1000) as $i) {
                if ($i['status'] !== 'closed') {
                    $inc[$i['driver_id']][] = $i['severity'];
                }
            }
            $tr = [];
            foreach ($q->trainingRecords() as $t) {
                $tr[$t['driver_id']][$t['status']] = ($tr[$t['driver_id']][$t['status']] ?? 0) + 1;
            }
            $comp = $q->complianceMap(true);
            $rows = [];
            foreach (Chauffeurs::all() as $d) {
                $sc = DriverQuality::score($scores[$d['id']] ?? [], (int) $settings['min_evaluations'], wp_date('Y-m-d'));
                $rows[] = ['id' => $d['id'], 'name' => $d['name'], 'company' => (string) ($d['dossier']['company'] ?? ''), 'source' => $d['source'], 'active' => $d['active'], 'stage' => $d['stage'],
                    'lang' => $d['lang'] ?? 'fr', 'dossier' => DriverDossier::check($d['dossier'])['state'],
                    'charter' => isset($signedBy[$d['id']]) ? ['state' => 'signed', 'version' => $signedBy[$d['id']]['version'], 'at' => substr((string) $signedBy[$d['id']]['signed_at'], 0, 10)]
                        : (isset($lastSign[$d['id']]) ? ['state' => 'outdated', 'version' => $lastSign[$d['id']]['version'], 'at' => substr((string) $lastSign[$d['id']]['signed_at'], 0, 10)] : ['state' => 'pending', 'version' => '', 'at' => '']),
                    'score' => $sc, 'incidents' => $inc[$d['id']] ?? [], 'trainings' => $tr[$d['id']] ?? [],
                    'blocked' => isset($comp[$d['id']]) && !$comp[$d['id']]['ok'] ? $comp[$d['id']]['reason'] : '', 'scoreVisible' => $d['quality']];
            }
            return $this->out(['ok' => true, 'ready' => true,
                'version' => $cur === null ? null : ['id' => $cur['id'], 'version' => $cur['version'], 'published' => substr((string) $cur['published_at'], 0, 10),
                    'deadline' => $cur['deadline_at'] ? wp_date('Y-m-d', (int) strtotime((string) $cur['deadline_at'])) : '', 'block' => (bool) $cur['block_after_deadline']],
                'versions' => $q->versions(), 'settings' => $settings, 'criteria' => DriverQuality::CRITERIA, 'severity' => DriverQuality::SEVERITY,
                'statuses' => DriverQuality::INCIDENT_STATUS, 'langs' => DriverCharter::LANGS, 'drivers' => $rows], 200);
        } catch (\Throwable $e) {
            Logger::error('Qualité & Conformité illisible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Qualité & Conformité momentanément indisponible.'], 503);
        }
    }

    public function driverDetail(WP_REST_Request $r): WP_REST_Response
    {
        $d = Chauffeurs::find((string) $r->get_param('id'));
        if ($d === null) {
            return $this->out(['ok' => false, 'message' => 'Chauffeur introuvable.'], 404);
        }
        $q = $this->q();
        $settings = $q->settings();
        $ev = $q->evaluations($d['id'], 50);
        $reviews = $q->clientReviews($d['id']);
        $chk = DriverDossier::check($d['dossier']);
        return $this->out(['ok' => true, 'driver' => ['id' => $d['id'], 'name' => $d['name'], 'company' => (string) ($d['dossier']['company'] ?? ''), 'source' => $d['source'], 'stage' => $d['stage'], 'active' => $d['active'], 'scoreVisible' => $d['quality']],
            'acceptances' => $q->acceptances($d['id']), 'evaluations' => $ev, 'score' => DriverQuality::score($ev, (int) $settings['min_evaluations'], wp_date('Y-m-d')),
            'reviews' => $reviews, 'reviewAvg' => $reviews !== [] ? round(array_sum(array_column($reviews, 'n')) / count($reviews), 2) : null,
            'dossier' => $chk, 'incidents' => $q->incidents($d['id']), 'trainings' => $q->trainingRecords($d['id']),
            'compliance' => $q->complianceMap(true)[$d['id']] ?? ['ok' => true, 'reason' => ''], 'audit' => $q->auditLog($d['id'], 100), 'settings' => $settings], 200);
    }

    public function evaluate(WP_REST_Request $r): WP_REST_Response
    {
        return $this->act(fn () => ['evaluation' => $this->q()->evaluate((string) $r->get_param('driver'), (array) $r->get_param('ratings'), (string) $r->get_param('mission'),
            (string) $r->get_param('source'), trim(strip_tags((string) $r->get_param('comment'))), $this->actor())]);
    }

    public function incident(WP_REST_Request $r): WP_REST_Response
    {
        return $this->act(function () use ($r): array {
            $d = Chauffeurs::find((string) $r->get_param('driver')) ?? throw new \InvalidArgumentException('Chauffeur introuvable.');
            $row = $this->q()->report($d['id'], (array) $r->get_json_params(), $this->actor());
            if (!empty($r->get_param('ask_driver'))) {
                $this->notifyDriver($d, 'Vos observations sont attendues', 'La Maison souhaite votre version des faits sur un signalement : ' . $row['nature'] . '.', 'profil');
            }
            if ($row['severity'] === 'critical' && !empty($r->get_param('suspend'))) {
                $this->notifyDriver($d, 'Attribution de missions suspendue', 'Les nouvelles attributions sont suspendues le temps de l’examen d’un signalement. Vos observations sont les bienvenues.', 'profil');
            }
            return ['incident' => $row];
        });
    }

    public function decide(WP_REST_Request $r): WP_REST_Response
    {
        return $this->act(fn () => ['incident' => $this->q()->decide((string) $r->get_param('id'), (string) $r->get_param('status'), (string) $r->get_param('decision'), $this->actor())]);
    }

    public function suspend(WP_REST_Request $r): WP_REST_Response
    {
        return $this->act(function () use ($r): array {
            $d = Chauffeurs::find((string) $r->get_param('driver')) ?? throw new \InvalidArgumentException('Chauffeur introuvable.');
            $on = (bool) $r->get_param('on');
            $this->q()->suspend($d['id'], $on, (string) $r->get_param('reason'), $this->actor());
            $this->notifyDriver($d, $on ? 'Attribution de missions suspendue' : 'Votre compte est réactivé',
                $on ? 'La Maison suspend temporairement l’attribution de nouvelles missions. Motif : ' . trim((string) $r->get_param('reason')) : 'Vous pouvez de nouveau recevoir des missions. Merci.', 'profil');
            return [];
        });
    }

    public function training(WP_REST_Request $r): WP_REST_Response
    {
        return $this->act(function () use ($r): array {
            $code = (string) $r->get_param('code');
            $status = (string) $r->get_param('status');
            if ($status !== '') {
                $this->q()->trainingStatus((string) $r->get_param('driver'), $code, $status, $this->actor());
                return [];
            }
            $ids = (string) $r->get_param('driver') === '*' ? array_column(array_filter(Chauffeurs::all(), static fn ($d) => $d['active'] || $d['stage'] === 'candidate'), 'id') : [(string) $r->get_param('driver')];
            $n = $this->q()->assignTraining($ids, $code, $this->actor());
            foreach ($ids as $id) {
                if (($d = Chauffeurs::find($id)) !== null) {
                    $this->notifyDriver($d, 'Formation recommandée', 'Un module de formation vous attend dans votre espace chauffeur.', 'profil');
                }
            }
            return ['assigned' => $n];
        });
    }

    public function settings(WP_REST_Request $r): WP_REST_Response
    {
        return $this->act(function () use ($r): array {
            if (!current_user_can(Roles::MANAGE)) {
                throw new \InvalidArgumentException('Réglages réservés au gérant.');
            }
            foreach (['weights', 'min_evaluations', 'trainings'] as $k) {
                if ($r->has_param($k)) {
                    $this->q()->saveSetting($k, $r->get_param($k), $this->actor());
                }
            }
            return ['settings' => $this->q()->settings()];
        });
    }

    public function versionGet(WP_REST_Request $r): WP_REST_Response
    {
        $q = $this->q();
        $v = (string) $r->get_param('id') !== '' ? $q->version((string) $r->get_param('id')) : $q->currentVersion();
        if ($v === null) {
            return $this->out(['ok' => false, 'message' => 'Version introuvable.'], 404);
        }
        $edit = [];
        foreach (array_keys(DriverCharter::LANGS) as $l) {
            $t = DriverCharter::inLang((array) $v['content'], $l);
            $edit[$l] = ['preamble' => implode("\n", $t['preamble']), 'articles' => DriverCharter::articlesText($t['articles']), 'engagement' => implode("\n", $t['engagement']),
                'changes' => implode("\n", (array) ($v['changes'][$l] ?? []))];
        }
        return $this->out(['ok' => true, 'version' => ['id' => $v['id'], 'version' => $v['version'], 'status' => $v['status']], 'edit' => $edit], 200);
    }

    /** { action: draft|update|publish|deadline, id?, version?, texts{lang:{preamble,articles,engagement,changes}}, deadline, block } */
    public function versionSave(WP_REST_Request $r): WP_REST_Response
    {
        return $this->act(function () use ($r): array {
            if (!current_user_can(Roles::MANAGE)) {
                throw new \InvalidArgumentException('Les versions de la charte sont gérées par le gérant.');
            }
            $q = $this->q();
            $action = (string) $r->get_param('action');
            if ($action === 'deadline') {
                $q->setDeadline((string) $r->get_param('deadline'), (bool) $r->get_param('block'), $this->actor());
                return [];
            }
            [$content, $changes] = $this->contentFrom((array) $r->get_param('texts'));
            if ($action === 'draft') {
                return ['version' => $q->draft((string) $r->get_param('version'), $content, $changes, $this->actor())];
            }
            if ($action === 'update') {
                $q->updateDraft((string) $r->get_param('id'), $content, $changes, $this->actor());
                return [];
            }
            if ($action === 'publish') {
                $v = $q->publish((string) $r->get_param('id'), (string) $r->get_param('deadline'), (bool) $r->get_param('block'), $this->actor());
                foreach (Chauffeurs::all() as $d) {
                    if ($d['active'] || $d['stage'] === 'candidate') {
                        $this->notifyDriver($d, 'Nouvelle version de la charte', 'La charte d’engagement évolue (version ' . $v['version'] . '). Merci de la relire et de la signer dans votre espace.', 'profil');
                    }
                }
                return [];
            }
            throw new \InvalidArgumentException('Action inconnue.');
        });
    }

    /** @return array{0:array<string,mixed>,1:array<string,mixed>} */
    private function contentFrom(array $texts): array
    {
        $cur = $this->q()->currentVersion();
        $base = $cur !== null ? (array) $cur['content'] : DriverCharter::firstContent();
        $content = [];
        $changes = [];
        foreach (array_keys(DriverCharter::LANGS) as $l) {
            $t = DriverCharter::inLang($base, $l);
            $in = is_array($texts[$l] ?? null) ? $texts[$l] : [];
            if (isset($in['preamble'])) {
                $t['preamble'] = preg_split('/\R/u', (string) $in['preamble']) ?: [];
            }
            if (isset($in['engagement'])) {
                $t['engagement'] = preg_split('/\R/u', (string) $in['engagement']) ?: [];
            }
            if (isset($in['articles']) && trim((string) $in['articles']) !== '') {
                $t['articles'] = DriverCharter::parseArticles((string) $in['articles']);
            }
            $content[$l] = $t;
            $changes[$l] = (string) ($in['changes'] ?? '');
        }
        return [$content, $changes];
    }

    public function notify(WP_REST_Request $r): WP_REST_Response
    {
        return $this->act(function () use ($r): array {
            $msg = trim(mb_substr(strip_tags((string) $r->get_param('message')), 0, 400));
            $target = (string) $r->get_param('target');
            if ($msg === '') {
                throw new \InvalidArgumentException('Écrivez le message.');
            }
            $list = Chauffeurs::all();
            if ($target === 'pending') {
                $q = $this->q();
                $cur = $q->currentVersion();
                $signed = [];
                foreach ((new \FCP\Horizon\Data\SupabaseClient($this->config))->select('driver_charter_acceptances', ['version_id' => 'eq.' . ($cur['id'] ?? ''), 'select' => 'driver_id']) as $a) {
                    $signed[$a['driver_id']] = true;
                }
                $list = array_filter($list, static fn ($d) => ($d['active'] || $d['stage'] === 'candidate') && !isset($signed[$d['id']]));
            } elseif ($target === 'all') {
                $list = array_filter($list, static fn ($d) => $d['active']);
            } else {
                $list = array_filter($list, static fn ($d) => $d['id'] === $target);
            }
            $n = 0;
            foreach ($list as $d) {
                $this->notifyDriver($d, 'Message de la Maison', $msg, 'profil');
                $this->q()->audit($d['id'], 'notification', '', 'send', $this->actor(), ['message' => $msg]);
                $n++;
            }
            return ['sent' => $n];
        });
    }

    public function audit(WP_REST_Request $r): WP_REST_Response
    {
        $names = array_column(Chauffeurs::all(), 'name', 'id');
        $rows = array_map(static fn (array $a): array => $a + ['driverName' => (string) ($names[$a['driver_id'] ?? ''] ?? '')], $this->q()->auditLog(null, 300));
        return $this->out(['ok' => true, 'items' => $rows], 200);
    }

    /** Export CSV (filtres appliqués côté Console) : statut de charte, score, incidents, formations. */
    public function export(WP_REST_Request $r): WP_REST_Response
    {
        $ov = $this->overview($r)->get_data();
        $lines = [['Chauffeur', 'Société', 'Statut', 'Charte', 'Version signée', 'Signée le', 'Score qualité', 'Évaluations', 'Incidents ouverts', 'Formations suivies', 'Nouvelles missions']];
        foreach ($ov['drivers'] ?? [] as $d) {
            $lines[] = [$d['name'], $d['company'], $d['stage'] === 'candidate' ? 'Candidat' : ($d['active'] ? 'Actif' : 'Inactif'),
                ['signed' => 'Signée', 'outdated' => 'Ancienne version', 'pending' => 'En attente'][$d['charter']['state']], $d['charter']['version'], $d['charter']['at'],
                $d['score']['state'] === 'scored' ? (string) $d['score']['total'] : 'En cours d’évaluation', (string) $d['score']['count'], (string) count($d['incidents']),
                (string) (($d['trainings']['completed'] ?? 0) + ($d['trainings']['validated'] ?? 0)), $d['blocked'] !== '' ? 'Bloquées' : 'Autorisées'];
        }
        $csv = '';
        foreach ($lines as $l) {
            $csv .= implode(';', array_map(static fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', $l)) . "\r\n";
        }
        return $this->out(['ok' => true, 'csv' => "\u{FEFF}" . $csv, 'name' => 'qualite-chauffeurs-' . wp_date('Y-m-d') . '.csv'], 200);
    }

    public function pdfAdmin(WP_REST_Request $r): WP_REST_Response
    {
        $a = $this->q()->acceptance((string) $r->get_param('id'));
        if ($a === null) {
            return $this->out(['ok' => false, 'message' => 'Document introuvable.'], 404);
        }
        $this->sendPdf($a);
    }

    // =============================== PDF ===============================

    /** Charte signée, reconstituée depuis la version figée en base et les éléments de preuve. */
    public function pdf(array $a): string
    {
        $v = $this->q()->version((string) $a['version_id']);
        $t = DriverCharter::inLang((array) ($v['content'] ?? []), (string) $a['lang']);
        $en = $a['lang'] !== 'fr';
        $u = $t['ui'] ?? [];
        $doc = new PdfDoc('French Class Prestige · ' . ($t['title'] ?? '') . ' · v' . $a['version'] . ' · ' . strtoupper((string) $a['lang']));
        $navy = [0.04, 0.12, 0.23];
        $gold = [0.55, 0.42, 0.18];
        $doc->text('FRENCH CLASS PRESTIGE', 9, true, 0, $gold, 2);
        foreach (DriverCharter::lines($t) as [$style, $txt]) {
            match ($style) {
                'h1' => $doc->text($txt, 20, true, 0, $navy, 4),
                'h2' => (function () use ($doc, $txt, $navy) { $doc->space(6); $doc->text($txt, 12.5, true, 0, $navy, 4); })(),
                'li' => $doc->text($txt, 10.5, false, 16, $navy, 3, '•'),
                'small' => $doc->text($txt, 8.5, false, 0, [0.35, 0.35, 0.35], 6),
                default => $doc->text($txt, 10.5, false, 0, $navy, 6),
            };
        }
        $doc->space(8);
        $doc->rule();
        $doc->text((string) ($u['sign_title'] ?? 'Signature'), 13, true, 0, $navy, 6);
        $tz = new \DateTimeZone('Europe/Paris');
        $when = (new \DateTimeImmutable((string) $a['signed_at']))->setTimezone($tz);
        foreach ([
            [$u['name'] ?? 'Nom et prénom', $a['full_name']], [$u['company'] ?? 'Raison sociale', (string) ($a['company'] ?? '') ?: '—'],
            [$u['driver_id'] ?? 'Identifiant chauffeur', strtoupper((string) $a['driver_id'])], [$u['version'] ?? 'Version de la charte', $a['version'] . ' (' . (DriverCharter::LANGS[$a['lang']] ?? $a['lang']) . ')'],
            [$u['when'] ?? 'Date et heure', $when->format('d/m/Y H:i:s') . ' (Europe/Paris) · ' . gmdate('Y-m-d H:i:s', $when->getTimestamp()) . ' UTC'],
        ] as [$k, $v2]) {
            $doc->text($k . ' : ' . $v2, 10, false, 0, $navy, 2);
        }
        $doc->space(6);
        foreach ((array) $a['checks'] as $c) {
            $doc->text((string) ($c['text'] ?? ''), 9.5, false, 16, $navy, 2, '[x]');
        }
        $doc->space(6);
        $file = DriverQuality::dir() . '/' . basename((string) ($a['signature_file'] ?? ''));
        if (($a['signature_file'] ?? '') !== '' && is_file($file)) {
            $doc->jpeg((string) file_get_contents($file), 200);
        }
        $doc->rule();
        $doc->text(($en ? 'Simple electronic signature (not a qualified electronic signature). Evidence kept by the Maison: server timestamp, version and language presented, fingerprint of the signed text (SHA-256) ' : 'Signature électronique simple (non qualifiée). Éléments de preuve conservés par la Maison : horodatage du serveur, version et langue présentées, empreinte du texte signé (SHA-256) ')
            . $a['content_hash'] . ($en ? ', signature fingerprint ' : ', empreinte de la signature ') . (string) ($a['signature_hash'] ?? '') . ($en ? ', signature reference ' : ', référence de la signature ') . $a['id'] . '.', 7.5, false, 0, [0.35, 0.35, 0.35], 2);
        return $doc->output();
    }

    private function sendPdf(array $a): never
    {
        $bin = $this->pdf($a);
        nocache_headers();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="charte-chauffeur-FCP-v' . preg_replace('/[^0-9.]/', '', (string) $a['version']) . '-' . preg_replace('/[^a-z0-9]/', '', (string) $a['driver_id']) . '.pdf"');
        header('Content-Length: ' . strlen($bin));
        header('X-Robots-Tag: noindex');
        echo $bin;
        exit;
    }

    // =============================== Notifications ===============================

    public function notifyDriver(array $d, string $title, string $body, string $tab = 'profil'): void
    {
        try {
            (new PushNotifier($this->config))->notify('d:' . $d['id'], ['title' => $title, 'body' => $body, 'url' => DriverController::appLink($d) . '&tab=' . $tab, 'tag' => 'fcp-engagement']);
        } catch (\Throwable $e) {
            Logger::error('Notification chauffeur non envoyée', ['error' => $e->getMessage()]);
        }
        try {
            $brevo = new BrevoClient($this->config);
            if (($d['email'] ?? '') !== '' && $brevo->isConfigured() && $this->config->get('FCP_MAIL_FROM') !== '') {
                $html = EmailLayout::wrap('<p style="font-size:20px;margin:0 0 14px">' . esc_html($title) . '</p><p style="margin:0 0 18px">' . esc_html($body) . '</p>'
                    . EmailLayout::button(DriverController::appLink($d) . '&tab=' . $tab, 'Ouvrir mon espace chauffeur'), 'Espace chauffeur', 'fr');
                $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'French Class Prestige', (string) $d['email'], $title, $html, $title . "\n\n" . $body);
            }
        } catch (\Throwable $e) {
            Logger::error('E-mail chauffeur non envoyé', ['error' => $e->getMessage()]);
        }
    }

    private function alertMaison(string $subject, string $txt): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if ($brevo->isConfigured() && $to !== '' && $this->config->get('FCP_MAIL_FROM') !== '') {
                $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, $subject, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
            }
        } catch (\Throwable $e) {
            Logger::error('Alerte Maison non envoyée', ['error' => $e->getMessage()]);
        }
    }

    // =============================== Outils ===============================

    private function act(callable $fn): WP_REST_Response
    {
        if (!$this->q()->ready()) {
            return $this->out(['ok' => false, 'message' => 'Le module Qualité & Conformité n’est pas encore installé dans la base (migration 010).'], 503);
        }
        try {
            return $this->out(['ok' => true] + $fn(), 200);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Logger::error('Qualité & Conformité : action impossible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Action impossible pour l’instant. Réessayez.'], 503);
        }
    }

    private function ip(): string
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $res = new WP_REST_Response($data, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
