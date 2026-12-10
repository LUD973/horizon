<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverCharter;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Horizon Driver — charte, qualité et conformité (tables 010_driver_quality).
 *
 * Toutes les décisions (signature, suspension, score, incident) passent par ce service, côté serveur,
 * et sont inscrites au journal d'audit. Tant que la migration 010 n'est pas appliquée, le module se met
 * en retrait (ready() = false) sans rien casser du reste.
 */
final class DriverQuality
{
    public const CRITERIA = [
        'ponctualite'   => 'Ponctualité et fiabilité',
        'satisfaction'  => 'Satisfaction client',
        'securite'      => 'Sécurité et qualité de conduite',
        'presentation'  => 'Présentation et qualité du véhicule',
        'standards'     => 'Respect des standards de service',
        'communication' => 'Communication et réactivité',
        'conformite'    => 'Conformité administrative',
    ];
    public const DEFAULT_WEIGHTS = ['ponctualite' => 20, 'satisfaction' => 20, 'securite' => 20, 'presentation' => 15, 'standards' => 10, 'communication' => 10, 'conformite' => 5];
    public const SEVERITY = ['minor' => 'Manquement mineur', 'major' => 'Manquement majeur', 'critical' => 'Manquement critique'];
    public const INCIDENT_STATUS = ['open' => 'Ouvert', 'awaiting_driver' => 'Observations du chauffeur demandées', 'under_review' => 'En examen', 'contested' => 'Contesté par le chauffeur', 'closed' => 'Clos'];
    private const CACHE = 'fcp_dq_compliance';

    private ?SupabaseClient $db = null;
    private ?bool $ready = null;

    public function __construct(private Config $config)
    {
    }

    private function db(): SupabaseClient
    {
        return $this->db ??= new SupabaseClient($this->config);
    }

    /** La migration 010 est-elle en place ? (vérifié une fois toutes les 10 minutes) */
    public function ready(): bool
    {
        if ($this->ready !== null) {
            return $this->ready;
        }
        $c = get_transient('fcp_dq_ready');
        if ($c === 'yes' || $c === 'no') {
            return $this->ready = $c === 'yes';
        }
        try {
            $this->db()->select('driver_quality_settings', ['select' => 'key', 'limit' => '1']);
            $this->ready = true;
        } catch (\Throwable $e) {
            $this->ready = false;
        }
        set_transient('fcp_dq_ready', $this->ready ? 'yes' : 'no', $this->ready ? 10 * MINUTE_IN_SECONDS : 2 * MINUTE_IN_SECONDS);
        return $this->ready;
    }

    // ---------------- Réglages et feature flag ----------------

    /** @return array<string,mixed> */
    public function settings(): array
    {
        $out = ['weights' => self::DEFAULT_WEIGHTS, 'min_evaluations' => 3, 'trainings' => []];
        foreach ($this->db()->select('driver_quality_settings', ['select' => 'key,value']) as $r) {
            $out[(string) $r['key']] = $r['value'];
        }
        $out['weights'] = self::weights($out['weights']);
        $out['min_evaluations'] = max(1, min(20, (int) $out['min_evaluations']));
        $out['trainings'] = self::trainings($out['trainings']);
        return $out;
    }

    public function saveSetting(string $key, mixed $value, string $by): void
    {
        $value = match ($key) {
            'weights' => self::weights($value),
            'min_evaluations' => max(1, min(20, (int) $value)),
            'trainings' => self::trainings($value),
            default => throw new \InvalidArgumentException('Réglage inconnu.'),
        };
        if ($key === 'weights' && array_sum($value) !== 100) {
            throw new \InvalidArgumentException('Le barème doit totaliser 100 points (actuellement ' . array_sum($value) . ').');
        }
        $this->db()->delete('driver_quality_settings', ['key' => 'eq.' . $key]);
        $this->db()->insert('driver_quality_settings', ['key' => $key, 'value' => $value, 'updated_by' => $by]);
        $this->audit(null, 'settings', $key, 'update', $by, ['value' => $value]);
    }

    /** Certification interne : désactivée tant que la direction n'a pas décidé de l'ouvrir. */
    public function certificationEnabled(): bool
    {
        try {
            $r = $this->db()->select('feature_flags', ['name' => 'eq.driver_certification_enabled', 'select' => 'enabled', 'limit' => '1']);
            return !empty($r[0]['enabled']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** @return array<string,int> */
    public static function weights(mixed $raw): array
    {
        $raw = is_array($raw) ? $raw : [];
        $out = [];
        foreach (self::DEFAULT_WEIGHTS as $k => $d) {
            $out[$k] = isset($raw[$k]) ? max(0, min(100, (int) $raw[$k])) : $d;
        }
        return $out;
    }

    /** @return array<int,array{code:string,title:string,url:string}> */
    public static function trainings(mixed $raw): array
    {
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $t) {
            if (!is_array($t)) {
                continue;
            }
            $code = preg_replace('/[^a-z0-9_-]/', '', strtolower((string) ($t['code'] ?? ''))) ?? '';
            $title = trim(mb_substr(strip_tags((string) ($t['title'] ?? '')), 0, 120));
            $url = trim((string) ($t['url'] ?? ''));
            if ($code === '' || $title === '') {
                continue;
            }
            $out[] = ['code' => substr($code, 0, 40), 'title' => $title, 'url' => preg_match('#^https?://#', $url) ? mb_substr($url, 0, 300) : ''];
        }
        return array_slice($out, 0, 40);
    }

    // ---------------- Charte : versions et signatures ----------------

    /** Version publiée en vigueur (la plus récente). Publie la version 1 si la table est vide. */
    public function currentVersion(): ?array
    {
        $rows = $this->db()->select('driver_charter_versions', ['status' => 'eq.published', 'select' => '*', 'order' => 'published_at.desc', 'limit' => '1']);
        if ($rows === []) {
            $any = $this->db()->select('driver_charter_versions', ['select' => 'id', 'limit' => '1']);
            if ($any !== []) {
                return null;
            }
            $this->db()->insert('driver_charter_versions', ['version' => DriverCharter::FIRST_VERSION, 'status' => 'published', 'content' => DriverCharter::firstContent(),
                'changes' => (object) [], 'published_at' => gmdate('c'), 'created_by' => 'Maison']);
            $this->audit(null, 'charter_version', DriverCharter::FIRST_VERSION, 'publish', 'Maison', ['first' => true]);
            $rows = $this->db()->select('driver_charter_versions', ['status' => 'eq.published', 'select' => '*', 'order' => 'published_at.desc', 'limit' => '1']);
        }
        if (isset($rows[0]['version']) && get_option('fcp_charter_current') !== $rows[0]['version']) {
            update_option('fcp_charter_current', (string) $rows[0]['version'], false);
        }
        return $rows[0] ?? null;
    }

    /** @return array<int,array<string,mixed>> */
    public function versions(): array
    {
        return $this->db()->select('driver_charter_versions', ['select' => 'id,version,status,changes,published_at,deadline_at,block_after_deadline,created_by,created_at', 'order' => 'created_at.desc', 'limit' => '50']);
    }

    public function version(string $id): ?array
    {
        $r = $this->db()->select('driver_charter_versions', ['id' => 'eq.' . $id, 'select' => '*', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** Nouvelle version (brouillon), à partir du texte de la version en vigueur. */
    public function draft(string $version, array $content, array $changes, string $by): array
    {
        if (!preg_match('/^\d{4}\.\d{1,3}$/', $version)) {
            throw new \InvalidArgumentException('Numéro de version attendu : 2027.1, 2027.2…');
        }
        $row = $this->db()->insert('driver_charter_versions', ['version' => $version, 'status' => 'draft', 'content' => DriverCharter::cleanContent($content), 'changes' => self::changes($changes), 'created_by' => $by]);
        $this->audit(null, 'charter_version', $version, 'draft', $by, []);
        return $row;
    }

    public function updateDraft(string $id, array $content, array $changes, string $by): void
    {
        $v = $this->version($id);
        if ($v === null || $v['status'] !== 'draft') {
            throw new \InvalidArgumentException('Seul un brouillon peut être modifié.');
        }
        $this->db()->update('driver_charter_versions', ['id' => 'eq.' . $id], ['content' => DriverCharter::cleanContent($content), 'changes' => self::changes($changes)]);
        $this->audit(null, 'charter_version', (string) $v['version'], 'edit_draft', $by, []);
    }

    /** Publication : les chauffeurs sont invités à relire et signer ; les versions signées restent intactes. */
    public function publish(string $id, string $deadline, bool $block, string $by): array
    {
        $v = $this->version($id);
        if ($v === null || $v['status'] !== 'draft') {
            throw new \InvalidArgumentException('Seul un brouillon peut être publié.');
        }
        $dl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline) ? $deadline . 'T23:59:59+01:00' : null;
        $this->db()->update('driver_charter_versions', ['status' => 'eq.published'], ['status' => 'archived']);
        $this->db()->update('driver_charter_versions', ['id' => 'eq.' . $id], ['status' => 'published', 'published_at' => gmdate('c'), 'deadline_at' => $dl, 'block_after_deadline' => $block && $dl !== null]);
        $this->audit(null, 'charter_version', (string) $v['version'], 'publish', $by, ['deadline' => $dl, 'block' => $block && $dl !== null]);
        update_option('fcp_charter_current', (string) $v['version'], false);
        $this->forget();
        return $v;
    }

    /** Délai de signature et règle de blocage de la version en vigueur (modifiables après publication). */
    public function setDeadline(string $deadline, bool $block, string $by): void
    {
        $cur = $this->currentVersion();
        if ($cur === null) {
            return;
        }
        $dl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline) ? $deadline . 'T23:59:59+01:00' : null;
        $this->db()->update('driver_charter_versions', ['id' => 'eq.' . $cur['id']], ['deadline_at' => $dl, 'block_after_deadline' => $block && $dl !== null]);
        $this->audit(null, 'charter_version', (string) $cur['version'], 'deadline', $by, ['deadline' => $dl, 'block' => $block && $dl !== null]);
        $this->forget();
    }

    /** @return array<string,array<int,string>> */
    private static function changes(array $raw): array
    {
        $out = [];
        foreach (array_keys(DriverCharter::LANGS) as $l) {
            $v = $raw[$l] ?? [];
            $v = is_string($v) ? preg_split('/\R/u', $v) : (array) $v;
            $out[$l] = array_values(array_filter(array_map(static fn ($x) => trim(mb_substr(strip_tags((string) $x), 0, 300)), $v)));
        }
        return $out;
    }

    /** @return array<int,array<string,mixed>> signatures d'un chauffeur, la plus récente d'abord */
    public function acceptances(string $driverId): array
    {
        return $this->db()->select('driver_charter_acceptances', ['driver_id' => 'eq.' . $driverId, 'select' => 'id,version,version_id,lang,full_name,company,checks,content_hash,signature_file,signed_at', 'order' => 'signed_at.desc', 'limit' => '50']);
    }

    /** Le chauffeur a-t-il signé la version en vigueur ? (vérifié en base) */
    public function signedCurrent(string $driverId): bool
    {
        $cur = $this->currentVersion();
        return $cur !== null && $this->db()->select('driver_charter_acceptances', ['driver_id' => 'eq.' . $driverId, 'version_id' => 'eq.' . $cur['id'], 'select' => 'id', 'limit' => '1']) !== [];
    }

    public function acceptance(string $id): ?array
    {
        $r = $this->db()->select('driver_charter_acceptances', ['id' => 'eq.' . $id, 'select' => '*', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /**
     * Signature : quatre cases cochées, signature manuscrite, version publiée en vigueur.
     * Horodatage du serveur ; empreinte du texte présenté ; image de signature dans le stockage privé.
     */
    public function sign(array $driver, string $versionId, string $lang, array $checks, string $signature, string $ip, string $ua, string $clientTime): array
    {
        $cur = $this->currentVersion();
        if ($cur === null || $cur['id'] !== $versionId) {
            throw new \InvalidArgumentException('La charte a été mise à jour : rechargez la page pour lire la nouvelle version.');
        }
        if (count($checks) !== 4 || in_array(false, array_map(static fn ($c) => $c === true || $c === 1 || $c === '1' || $c === 'true', $checks), true)) {
            throw new \InvalidArgumentException('Les quatre cases doivent être cochées.');
        }
        $lang = DriverCharter::lang($lang);
        $t = DriverCharter::inLang((array) $cur['content'], $lang);
        if (!preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#', $signature, $m)) {
            throw new \InvalidArgumentException('Signez dans le cadre prévu.');
        }
        $bin = base64_decode($m[1], true);
        if ($bin === false || strlen($bin) < 800 || strlen($bin) > 600000 || substr($bin, 0, 2) !== "\xFF\xD8") {
            throw new \InvalidArgumentException('Signature illisible : recommencez.');
        }
        $file = 'SIG-' . $driver['id'] . '-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.jpg';
        if (@file_put_contents(self::dir() . '/' . $file, $bin) === false) {
            throw new \RuntimeException('Stockage de la signature impossible.');
        }
        $row = $this->db()->insert('driver_charter_acceptances', [
            'driver_id' => $driver['id'], 'version_id' => $cur['id'], 'version' => $cur['version'], 'lang' => $lang,
            'full_name' => $driver['name'], 'company' => (string) ($driver['dossier']['company'] ?? ''),
            'checks' => array_map(static fn (string $c): array => ['text' => $c, 'checked' => true], (array) $t['checks']),
            'content_hash' => DriverCharter::hash($t, (string) $cur['version'], $lang),
            'signature_file' => $file, 'signature_hash' => hash('sha256', $bin),
            'ip_hash' => substr(hash('sha256', $ip . '|' . wp_salt('auth')), 0, 24), 'user_agent' => mb_substr($ua, 0, 300), 'client_time' => mb_substr($clientTime, 0, 60),
        ]);
        $this->audit($driver['id'], 'charter_acceptance', (string) $row['id'], 'sign', 'chauffeur', ['version' => $cur['version'], 'lang' => $lang]);
        Chauffeurs::patch($driver['id'], static fn (array $x): array => ['charter' => ['v' => (string) $cur['version'], 'at' => gmdate('c')]] + $x);
        $this->forget();
        return $row;
    }

    /** Dossier privé des signatures (interdit d'accès direct, servi uniquement par l'API). */
    public static function dir(): string
    {
        $base = dirname(ArrivalPhoto::dir('drivers'));
        $dir = $base . '/charters';
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
        }
        if (!is_file($dir . '/index.php')) {
            @file_put_contents($dir . '/index.php', "<?php\n// Silence.\n");
        }
        return $dir;
    }

    // ---------------- Qualité ----------------

    /**
     * @param array<string,int> $ratings notes de 1 à 5 par critère
     * @param array<string,int> $weights barème (total 100)
     */
    public static function total(array $ratings, array $weights): float
    {
        $sum = 0.0;
        foreach ($weights as $k => $w) {
            $r = max(0, min(5, (int) ($ratings[$k] ?? 0)));
            $sum += $w * $r / 5;
        }
        return round($sum, 1);
    }

    /**
     * Score actuel : moyenne des 10 dernières évaluations des 12 derniers mois.
     * « En cours d'évaluation » tant qu'il y en a moins que le minimum fixé : jamais 100 d'office.
     *
     * @param array<int,array{total:mixed,created_at:string}> $evals
     * @return array{state:string,total:?float,count:int,min:int}
     */
    public static function score(array $evals, int $min, string $today): array
    {
        $from = gmdate('Y-m-d', (int) strtotime($today . ' -365 days'));
        $recent = array_slice(array_values(array_filter($evals, static fn ($e) => substr((string) $e['created_at'], 0, 10) >= $from)), 0, 10);
        if (count($recent) < $min) {
            return ['state' => 'evaluating', 'total' => null, 'count' => count($recent), 'min' => $min];
        }
        $t = array_sum(array_map(static fn ($e) => (float) $e['total'], $recent)) / count($recent);
        return ['state' => 'scored', 'total' => round($t, 1), 'count' => count($recent), 'min' => $min];
    }

    /** @return array<int,array<string,mixed>> */
    public function evaluations(string $driverId, int $limit = 30): array
    {
        return $this->db()->select('driver_quality_scores', ['driver_id' => 'eq.' . $driverId, 'select' => '*', 'order' => 'created_at.desc', 'limit' => (string) $limit]);
    }

    public function evaluate(string $driverId, array $ratings, string $missionRef, string $source, string $comment, string $by): array
    {
        $w = $this->settings()['weights'];
        $clean = [];
        foreach (array_keys(self::CRITERIA) as $k) {
            $r = (int) ($ratings[$k] ?? 0);
            if ($r < 1 || $r > 5) {
                throw new \InvalidArgumentException('Notez chaque critère de 1 à 5.');
            }
            $clean[$k] = $r;
        }
        $row = $this->db()->insert('driver_quality_scores', ['driver_id' => $driverId, 'mission_ref' => $missionRef !== '' ? $missionRef : null,
            'source' => in_array($source, ['maison', 'client', 'mystery', 'audit'], true) ? $source : 'maison', 'ratings' => $clean, 'weights' => $w,
            'total' => self::total($clean, $w), 'comment' => $comment !== '' ? mb_substr($comment, 0, 1000) : null, 'created_by' => $by]);
        $this->audit($driverId, 'quality_score', (string) $row['id'], 'evaluate', $by, ['total' => $row['total'] ?? null]);
        return $row;
    }

    // ---------------- Incidents ----------------

    /** @return array<int,array<string,mixed>> */
    public function incidents(?string $driverId = null, int $limit = 100): array
    {
        $q = ['select' => '*', 'order' => 'occurred_at.desc', 'limit' => (string) $limit];
        if ($driverId !== null) {
            $q['driver_id'] = 'eq.' . $driverId;
        }
        return $this->db()->select('driver_incidents', $q);
    }

    public function incident(string $id): ?array
    {
        $r = $this->db()->select('driver_incidents', ['id' => 'eq.' . $id, 'select' => '*', 'limit' => '1']);
        return $r[0] ?? null;
    }

    public function report(string $driverId, array $in, string $by): array
    {
        $sev = (string) ($in['severity'] ?? '');
        if (!isset(self::SEVERITY[$sev])) {
            throw new \InvalidArgumentException('Choisissez la gravité du manquement.');
        }
        $nature = trim(mb_substr(strip_tags((string) ($in['nature'] ?? '')), 0, 120));
        $desc = trim(mb_substr(strip_tags((string) ($in['description'] ?? '')), 0, 3000));
        if ($nature === '' || $desc === '') {
            throw new \InvalidArgumentException('Indiquez la nature et la description du manquement.');
        }
        $at = (string) ($in['occurred_at'] ?? '');
        $row = $this->db()->insert('driver_incidents', [
            'driver_id' => $driverId, 'mission_ref' => trim((string) ($in['mission_ref'] ?? '')) ?: null,
            'occurred_at' => preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $at) ? $at . (strlen($at) === 16 ? ':00' : '') . '+01:00' : gmdate('c'),
            'severity' => $sev, 'nature' => $nature, 'description' => $desc, 'evidence' => trim(mb_substr(strip_tags((string) ($in['evidence'] ?? '')), 0, 3000)) ?: null,
            'status' => !empty($in['ask_driver']) ? 'awaiting_driver' : 'open', 'created_by' => $by,
        ]);
        $this->audit($driverId, 'incident', (string) $row['id'], 'report', $by, ['severity' => $sev, 'nature' => $nature]);
        // Incident critique : suspension conservatoire des nouvelles attributions, si la Maison le décide (jamais d'exclusion automatique).
        if ($sev === 'critical' && !empty($in['suspend'])) {
            $this->suspend($driverId, true, 'Incident critique en examen : ' . $nature, $by);
        }
        return $row;
    }

    /** Observations ou contestation du chauffeur (depuis son application). */
    public function observe(string $driverId, string $id, string $text, bool $contest): void
    {
        $i = $this->incident($id);
        if ($i === null || $i['driver_id'] !== $driverId || $i['status'] === 'closed') {
            throw new \InvalidArgumentException('Signalement introuvable ou clos.');
        }
        $text = trim(mb_substr(strip_tags($text), 0, 3000));
        if ($text === '') {
            throw new \InvalidArgumentException('Écrivez vos observations.');
        }
        $this->db()->update('driver_incidents', ['id' => 'eq.' . $id], ['driver_observations' => $text, 'driver_observed_at' => gmdate('c'),
            'contested' => $contest || !empty($i['contested']), 'status' => $contest ? 'contested' : 'under_review', 'updated_at' => gmdate('c')]);
        $this->audit($driverId, 'incident', $id, $contest ? 'contest' : 'observe', 'chauffeur', []);
    }

    /** Décision de la Maison (examen humain) : statut, décision écrite. */
    public function decide(string $id, string $status, string $decision, string $by): array
    {
        $i = $this->incident($id);
        if ($i === null) {
            throw new \InvalidArgumentException('Signalement introuvable.');
        }
        if (!isset(self::INCIDENT_STATUS[$status])) {
            throw new \InvalidArgumentException('Statut inconnu.');
        }
        $decision = trim(mb_substr(strip_tags($decision), 0, 3000));
        if ($status === 'closed' && $decision === '') {
            throw new \InvalidArgumentException('Écrivez la décision avant de clore.');
        }
        $patch = ['status' => $status, 'updated_at' => gmdate('c')];
        if ($decision !== '') {
            $patch += ['decision' => $decision, 'decided_by' => $by, 'decided_at' => gmdate('c')];
        }
        $this->db()->update('driver_incidents', ['id' => 'eq.' . $id], $patch);
        $this->audit((string) $i['driver_id'], 'incident', $id, 'decide', $by, ['status' => $status]);
        return $i;
    }

    // ---------------- Suspension et conformité ----------------

    public function suspend(string $driverId, bool $on, string $reason, string $by): void
    {
        $reason = trim(mb_substr(strip_tags($reason), 0, 500));
        if ($on && $reason === '') {
            throw new \InvalidArgumentException('Indiquez le motif de la suspension.');
        }
        $this->db()->delete('driver_compliance_status', ['driver_id' => 'eq.' . $driverId]);
        $this->db()->insert('driver_compliance_status', $on
            ? ['driver_id' => $driverId, 'suspended' => true, 'suspended_reason' => $reason, 'suspended_at' => gmdate('c'), 'suspended_by' => $by]
            : ['driver_id' => $driverId, 'suspended' => false, 'reactivated_at' => gmdate('c'), 'reactivated_by' => $by]);
        $this->audit($driverId, 'compliance', $driverId, $on ? 'suspend' : 'reactivate', $by, ['reason' => $reason]);
        $this->forget();
    }

    /**
     * Qui peut recevoir de NOUVELLES missions ? (missions déjà confiées : inchangées)
     * Bloqué si : suspendu, ou version en vigueur non signée après la date limite quand la règle de blocage est active.
     *
     * @return array<string,array{ok:bool,reason:string}>
     */
    public function complianceMap(bool $fresh = false): array
    {
        $c = $fresh ? false : get_transient(self::CACHE);
        if (is_array($c)) {
            return $c;
        }
        $map = [];
        if (!$this->ready()) {
            return $map;
        }
        try {
            $susp = [];
            foreach ($this->db()->select('driver_compliance_status', ['suspended' => 'eq.true', 'select' => 'driver_id,suspended_reason']) as $r) {
                $susp[(string) $r['driver_id']] = (string) $r['suspended_reason'];
            }
            $cur = $this->currentVersion();
            $signed = [];
            if ($cur !== null) {
                foreach ($this->db()->select('driver_charter_acceptances', ['version_id' => 'eq.' . $cur['id'], 'select' => 'driver_id']) as $r) {
                    $signed[(string) $r['driver_id']] = true;
                }
            }
            $blockCharter = $cur !== null && !empty($cur['block_after_deadline']) && !empty($cur['deadline_at']) && strtotime((string) $cur['deadline_at']) < time();
            foreach (Chauffeurs::all() as $d) {
                $map[$d['id']] = self::decision(isset($susp[$d['id']]), $susp[$d['id']] ?? '', isset($signed[$d['id']]), $blockCharter);
            }
        } catch (\Throwable $e) {
            Logger::error('Conformité chauffeurs illisible', ['error' => $e->getMessage()]);
            return [];
        }
        set_transient(self::CACHE, $map, MINUTE_IN_SECONDS);
        return $map;
    }

    /** @return array{ok:bool,reason:string} */
    public static function decision(bool $suspended, string $why, bool $signedCurrent, bool $blockCharter): array
    {
        if ($suspended) {
            return ['ok' => false, 'reason' => 'Attribution de nouvelles missions suspendue' . ($why !== '' ? ' : ' . $why : '') . '.'];
        }
        if ($blockCharter && !$signedCurrent) {
            return ['ok' => false, 'reason' => 'Charte en vigueur non signée après la date limite.'];
        }
        return ['ok' => true, 'reason' => ''];
    }

    /** Raison du blocage pour ce chauffeur, ou '' s'il peut recevoir de nouvelles missions. */
    public static function blockReason(Config $config, string $driverId): string
    {
        $m = (new self($config))->complianceMap();
        return isset($m[$driverId]) && !$m[$driverId]['ok'] ? $m[$driverId]['reason'] : '';
    }

    public function forget(): void
    {
        delete_transient(self::CACHE);
    }

    // ---------------- Formations ----------------

    /** @return array<int,array<string,mixed>> */
    public function trainingRecords(?string $driverId = null): array
    {
        $q = ['select' => '*', 'order' => 'assigned_at.desc', 'limit' => '500'];
        if ($driverId !== null) {
            $q['driver_id'] = 'eq.' . $driverId;
        }
        return $this->db()->select('driver_training_records', $q);
    }

    public function assignTraining(array $driverIds, string $code, string $by): int
    {
        $mod = null;
        foreach ($this->settings()['trainings'] as $t) {
            if ($t['code'] === $code) {
                $mod = $t;
            }
        }
        if ($mod === null) {
            throw new \InvalidArgumentException('Module de formation inconnu.');
        }
        $n = 0;
        foreach ($driverIds as $id) {
            $exists = $this->db()->select('driver_training_records', ['driver_id' => 'eq.' . $id, 'module_code' => 'eq.' . $code, 'select' => 'id', 'limit' => '1']);
            if ($exists !== []) {
                continue;
            }
            $this->db()->insert('driver_training_records', ['driver_id' => $id, 'module_code' => $code, 'title' => $mod['title'], 'url' => $mod['url'] ?: null]);
            $this->audit($id, 'training', $code, 'assign', $by, []);
            $n++;
        }
        return $n;
    }

    public function trainingStatus(string $driverId, string $code, string $status, string $by): void
    {
        if (!in_array($status, ['assigned', 'completed', 'validated'], true)) {
            throw new \InvalidArgumentException('Statut inconnu.');
        }
        $patch = ['status' => $status];
        if ($status === 'completed') {
            $patch['completed_at'] = gmdate('c');
        }
        if ($status === 'validated') {
            $patch['validated_by'] = $by;
        }
        $this->db()->update('driver_training_records', ['driver_id' => 'eq.' . $driverId, 'module_code' => 'eq.' . $code], $patch);
        $this->audit($driverId, 'training', $code, $status, $by, []);
    }

    // ---------------- Journal ----------------

    public function audit(?string $driverId, string $entity, string $entityId, string $action, string $actor, array $details): void
    {
        try {
            $this->db()->insert('driver_audit_logs', ['driver_id' => $driverId, 'entity' => $entity, 'entity_id' => $entityId, 'action' => $action, 'actor' => mb_substr($actor, 0, 120), 'details' => (object) $details]);
        } catch (\Throwable $e) {
            Logger::error('Journal chauffeurs : écriture impossible', ['error' => $e->getMessage()]);
        }
    }

    /** @return array<int,array<string,mixed>> */
    public function auditLog(?string $driverId = null, int $limit = 200): array
    {
        $q = ['select' => '*', 'order' => 'at.desc', 'limit' => (string) $limit];
        if ($driverId !== null) {
            $q['driver_id'] = 'eq.' . $driverId;
        }
        return $this->db()->select('driver_audit_logs', $q);
    }

    /** Avis des clients sur les courses de ce chauffeur (étoiles et commentaires), 12 derniers mois. @return array<int,array<string,mixed>> */
    public function clientReviews(string $driverId): array
    {
        $out = [];
        try {
            $rows = $this->db()->select('enquiries', ['select' => 'public_reference,details:enquiry_details!inner(service_date,flexible_json)',
                'details.service_date' => 'gte.' . gmdate('Y-m-d', time() - 365 * DAY_IN_SECONDS), 'details.flexible_json->dispatch->>driver_id' => 'eq.' . $driverId, 'limit' => '300']);
            foreach ($rows as $r) {
                $d = $r['details'] ?? [];
                $d = is_array($d) && array_is_list($d) ? ($d[0] ?? []) : $d;
                $rv = Review::of(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : []);
                if ($rv !== null) {
                    $out[] = ['ref' => (string) $r['public_reference'], 'date' => (string) ($d['service_date'] ?? ''), 'n' => $rv['n'], 'comment' => $rv['comment']];
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Avis clients illisibles', ['error' => $e->getMessage()]);
        }
        return $out;
    }
}
