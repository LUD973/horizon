<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\VaultCatalog;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Classeur des pièces (table vault_documents, migration 011).
 *
 * Fichiers : dossier privé du site (fcp-private), jamais accessible par un lien direct, servis par l'API.
 * Rien n'est effacé en silence : une pièce remplacée passe en « archivée », une pièce refusée reste
 * consultable un an ; au terme de la conservation, la pièce est proposée « à détruire » et seule la Maison
 * confirme. Chaque geste est inscrit au journal (vault_events).
 * Tant que la migration 011 n'est pas appliquée, ready() = false et tout le reste du site fonctionne comme avant.
 */
final class Vault
{
    /** Catégories dont une seule pièce est « en cours » à la fois (la précédente est archivée). */
    private const MULTI = ['invoice', 'quote', 'order', 'po', 'claim', 'other'];
    private const MAX_BYTES = 12 * 1024 * 1024;

    private ?SupabaseClient $db = null;
    private static ?bool $ready = null;

    public function __construct(private Config $config)
    {
    }

    private function db(): SupabaseClient
    {
        return $this->db ??= new SupabaseClient($this->config);
    }

    public function ready(): bool
    {
        if (self::$ready !== null) {
            return self::$ready;
        }
        $c = get_transient('fcp_vault_ready');
        if ($c === 'yes' || $c === 'no') {
            return self::$ready = $c === 'yes';
        }
        try {
            $this->db()->select('vault_documents', ['select' => 'id', 'limit' => '1']);
            self::$ready = true;
        } catch (\Throwable $e) {
            self::$ready = false;
        }
        set_transient('fcp_vault_ready', self::$ready ? 'yes' : 'no', self::$ready ? HOUR_IN_SECONDS : 2 * MINUTE_IN_SECONDS);
        return self::$ready;
    }

    // ---------------- Fichiers ----------------

    /** Racine privée (fcp-private), protégée par ArrivalPhoto. */
    public static function root(): string
    {
        return dirname(ArrivalPhoto::dir('drivers'));
    }

    private static function dir(string $kind): string
    {
        $dir = self::root() . '/classeur/' . $kind;
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
        }
        foreach ([self::root() . '/classeur', $dir] as $d) {
            if (!is_file($d . '/index.php')) {
                @file_put_contents($d . '/index.php', "<?php\n// Silence.\n");
            }
        }
        return $dir;
    }

    /** Chemin absolu d'une pièce enregistrée ('docs/…' pour les pièces chauffeurs, 'classeur/…' sinon). */
    public static function path(string $rel): string
    {
        $rel = str_replace('\\', '/', $rel);
        if (!preg_match('#^(docs|classeur/(driver|client|company|partner))/[A-Za-z0-9._-]+$#', $rel) || str_contains($rel, '..')) {
            return '';
        }
        return self::root() . '/' . $rel;
    }

    /**
     * Fichier reçu (data URL) : PDF, JPEG ou PNG. Contrôle du contenu réel, pas seulement de l'extension.
     * @return array{bin:string,mime:string,ext:string}
     */
    public static function decode(string $dataUrl): array
    {
        if (!preg_match('#^data:(application/pdf|image/jpe?g|image/png);base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) {
            throw new \InvalidArgumentException('Format accepté : PDF, JPEG ou PNG.');
        }
        $bin = base64_decode(preg_replace('/\s+/', '', $m[2]) ?? '', true);
        if ($bin === false || strlen($bin) < 200) {
            throw new \InvalidArgumentException('Fichier illisible.');
        }
        if (strlen($bin) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('Fichier trop lourd (12 Mo au plus).');
        }
        if ($m[1] === 'application/pdf') {
            if (!str_starts_with($bin, '%PDF')) {
                throw new \InvalidArgumentException('Ce fichier n’est pas un PDF valide.');
            }
            return ['bin' => $bin, 'mime' => 'application/pdf', 'ext' => 'pdf'];
        }
        $i = @getimagesizefromstring($bin);
        if ($i === false || !in_array($i[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new \InvalidArgumentException('Image illisible.');
        }
        return $i[2] === IMAGETYPE_PNG ? ['bin' => $bin, 'mime' => 'image/png', 'ext' => 'png'] : ['bin' => $bin, 'mime' => 'image/jpeg', 'ext' => 'jpg'];
    }

    // ---------------- Dépôt ----------------

    /**
     * Nouvelle pièce déposée (Console, espace client, système).
     * @param array{title?:string,doc_date?:string,valid_until?:string,source?:string,by?:string,status?:string,note?:string} $meta
     */
    public function deposit(string $kind, string $ownerId, string $ownerName, string $cat, string $bin, string $mime, string $ext, array $meta): array
    {
        if (VaultCatalog::kind($kind) === '' || !VaultCatalog::exists($kind, $cat) || $ownerId === '') {
            throw new \InvalidArgumentException('Catégorie de pièce inconnue.');
        }
        $name = strtoupper(substr($kind, 0, 3)) . '-' . preg_replace('/[^A-Za-z0-9]/', '', substr($ownerId, 0, 12)) . '-' . preg_replace('/[^a-z_]/', '', $cat) . '-' . gmdate('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (@file_put_contents(self::dir($kind) . '/' . $name, $bin) === false) {
            throw new \RuntimeException('Enregistrement du fichier impossible.');
        }
        return $this->register($kind, $ownerId, $ownerName, $cat, 'classeur/' . $kind . '/' . $name, $mime, strlen($bin), hash('sha256', $bin), $meta);
    }

    /** Inscrit au registre un fichier déjà présent dans le dossier privé (pièces chauffeurs, reprise de l'existant). */
    public function register(string $kind, string $ownerId, string $ownerName, string $cat, string $rel, string $mime, int $size, string $sha, array $meta): array
    {
        $status = in_array($meta['status'] ?? 'current', ['pending', 'current', 'archived'], true) ? (string) ($meta['status'] ?? 'current') : 'current';
        $docDate = self::date((string) ($meta['doc_date'] ?? '')) ?: ($status === 'current' && VaultCatalog::rule($kind, $cat)[0] === 'doc' ? wp_date('Y-m-d') : '');
        $row = $this->db()->insert('vault_documents', [
            'owner_kind' => $kind, 'owner_id' => $ownerId, 'owner_name' => mb_substr($ownerName, 0, 160), 'category' => $cat,
            'title' => mb_substr(trim(strip_tags((string) ($meta['title'] ?? ''))) ?: VaultCatalog::label($kind, $cat), 0, 160),
            'file' => $rel, 'mime' => $mime, 'size_bytes' => $size, 'sha256' => $sha, 'status' => $status,
            'doc_date' => $docDate ?: null, 'valid_until' => self::date((string) ($meta['valid_until'] ?? '')) ?: null,
            'source' => in_array($meta['source'] ?? '', ['console', 'driver_app', 'client_space', 'system', 'import'], true) ? $meta['source'] : 'console',
            'uploaded_by' => mb_substr((string) ($meta['by'] ?? ''), 0, 120),
            'validated_by' => $status === 'current' ? mb_substr((string) ($meta['by'] ?? ''), 0, 120) : null,
            'validated_at' => $status === 'current' ? gmdate('c') : null,
            'note' => ($n = trim(mb_substr(strip_tags((string) ($meta['note'] ?? '')), 0, 1000))) !== '' ? $n : null,
            'keep_until' => VaultCatalog::keepUntil($kind, $cat, $status, $docDate, $this->endedOn($kind, $ownerId)) ?: null,
        ]);
        if ($status === 'current') {
            $this->archiveOthers($row, (string) ($meta['by'] ?? ''));
        }
        $this->event($row, 'deposit', (string) ($meta['by'] ?? ''), ['status' => $status, 'source' => $row['source'] ?? '']);
        return $row;
    }

    /** Une seule pièce en cours par catégorie (sauf factures, devis, bons, réclamations, divers). */
    private function archiveOthers(array $row, string $by): void
    {
        if (in_array($row['category'], self::MULTI, true)) {
            return;
        }
        foreach ($this->db()->select('vault_documents', ['owner_kind' => 'eq.' . $row['owner_kind'], 'owner_id' => 'eq.' . $row['owner_id'], 'category' => 'eq.' . $row['category'], 'status' => 'eq.current', 'id' => 'neq.' . $row['id'], 'select' => 'id']) as $o) {
            $this->setStatus((string) $o['id'], 'archived', $by, '');
        }
    }

    // ---------------- États ----------------

    public function get(string $id): ?array
    {
        $r = $this->db()->select('vault_documents', ['id' => 'eq.' . $id, 'select' => '*', 'limit' => '1']);
        return $r[0] ?? null;
    }

    public function byFile(string $kind, string $ownerId, string $rel): ?array
    {
        $r = $this->db()->select('vault_documents', ['owner_kind' => 'eq.' . $kind, 'owner_id' => 'eq.' . $ownerId, 'file' => 'eq.' . $rel, 'select' => '*', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** current (validée) | archived | refused (avec motif) */
    public function setStatus(string $id, string $status, string $by, string $reason, string $validUntil = ''): ?array
    {
        $d = $this->get($id);
        if ($d === null || $d['status'] === 'destroyed' || !in_array($status, ['current', 'archived', 'refused'], true)) {
            return null;
        }
        $patch = ['status' => $status];
        if ($status === 'current') {
            $patch += ['validated_by' => mb_substr($by, 0, 120), 'validated_at' => gmdate('c')];
            if (($vu = self::date($validUntil)) !== '') {
                $patch['valid_until'] = $vu;
            }
        }
        if ($status === 'archived') {
            $patch['archived_at'] = gmdate('c');
        }
        if ($status === 'refused') {
            $patch['refused_reason'] = trim(mb_substr(strip_tags($reason), 0, 500)) ?: null;
        }
        $patch['keep_until'] = VaultCatalog::keepUntil((string) $d['owner_kind'], (string) $d['category'], $status, (string) ($d['doc_date'] ?? ''), $this->endedOn((string) $d['owner_kind'], (string) $d['owner_id']), wp_date('Y-m-d')) ?: null;
        $this->db()->update('vault_documents', ['id' => 'eq.' . $id], $patch);
        $d = array_merge($d, $patch);
        if ($status === 'current') {
            $this->archiveOthers($d, $by);
        }
        $this->event($d, $status === 'current' ? 'validate' : ($status === 'refused' ? 'refuse' : 'archive'), $by, $status === 'refused' ? ['reason' => $patch['refused_reason']] : []);
        return $d;
    }

    /** Litige, contrôle en cours : la pièce n'est jamais proposée à la destruction. */
    public function hold(string $id, bool $on, string $by): void
    {
        $d = $this->get($id);
        if ($d === null) {
            return;
        }
        $this->db()->update('vault_documents', ['id' => 'eq.' . $id], ['legal_hold' => $on]);
        $this->event($d, $on ? 'hold' : 'release', $by, []);
    }

    // ---------------- Relation ----------------

    public function endedOn(string $kind, string $ownerId): string
    {
        try {
            $r = $this->db()->select('vault_relations', ['owner_kind' => 'eq.' . $kind, 'owner_id' => 'eq.' . $ownerId, 'select' => 'ended_on', 'limit' => '1']);
            return (string) ($r[0]['ended_on'] ?? '');
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** Fin (ou reprise) de la relation : les durées « après la relation » commencent à courir. */
    public function endRelation(string $kind, string $ownerId, string $date, string $by): void
    {
        $date = self::date($date);
        $this->db()->delete('vault_relations', ['owner_kind' => 'eq.' . $kind, 'owner_id' => 'eq.' . $ownerId]);
        $this->db()->insert('vault_relations', ['owner_kind' => $kind, 'owner_id' => $ownerId, 'ended_on' => $date ?: null, 'updated_by' => mb_substr($by, 0, 120)]);
        foreach ($this->db()->select('vault_documents', ['owner_kind' => 'eq.' . $kind, 'owner_id' => 'eq.' . $ownerId, 'status' => 'neq.destroyed', 'select' => 'id,category,status,doc_date,archived_at,updated_at']) as $d) {
            $keep = VaultCatalog::keepUntil($kind, (string) $d['category'], (string) $d['status'], (string) ($d['doc_date'] ?? ''), $date, substr((string) ($d['updated_at'] ?? ''), 0, 10));
            $this->db()->update('vault_documents', ['id' => 'eq.' . $d['id']], ['keep_until' => $keep ?: null]);
        }
        $this->event(['owner_kind' => $kind, 'owner_id' => $ownerId], $date !== '' ? 'end_relation' : 'resume_relation', $by, ['ended_on' => $date]);
    }

    // ---------------- Lecture ----------------

    /** @return array<int,array<string,mixed>> pièces d'un titulaire (hors détruites), la plus récente d'abord */
    public function documents(string $kind, string $ownerId): array
    {
        return $this->db()->select('vault_documents', ['owner_kind' => 'eq.' . $kind, 'owner_id' => 'eq.' . $ownerId, 'status' => 'neq.destroyed', 'select' => '*', 'order' => 'uploaded_at.desc', 'limit' => '500']);
    }

    /** @return array<int,array<string,mixed>> registre complet (hors détruites), pour la vue d'ensemble */
    public function all(): array
    {
        return $this->db()->select('vault_documents', ['status' => 'neq.destroyed', 'select' => 'id,owner_kind,owner_id,owner_name,category,title,status,valid_until,doc_date,keep_until,legal_hold,uploaded_at', 'order' => 'uploaded_at.desc', 'limit' => '5000']);
    }

    /** @return array<string,string> "kind:id" => date de fin */
    public function relations(): array
    {
        $out = [];
        foreach ($this->db()->select('vault_relations', ['select' => 'owner_kind,owner_id,ended_on', 'limit' => '5000']) as $r) {
            if (($r['ended_on'] ?? '') !== '') {
                $out[$r['owner_kind'] . ':' . $r['owner_id']] = (string) $r['ended_on'];
            }
        }
        return $out;
    }

    /** @return array<int,array<string,mixed>> */
    public function events(string $kind, string $ownerId, int $limit = 100): array
    {
        return $this->db()->select('vault_events', ['owner_kind' => 'eq.' . $kind, 'owner_id' => 'eq.' . $ownerId, 'select' => '*', 'order' => 'at.desc', 'limit' => (string) $limit]);
    }

    /** Pièces dont la durée de conservation est écoulée, hors litige : à détruire, sur confirmation. */
    public function toDestroy(string $today): array
    {
        return $this->db()->select('vault_documents', ['status' => 'neq.destroyed', 'keep_until' => 'lt.' . $today, 'legal_hold' => 'eq.false', 'select' => 'id,owner_kind,owner_id,owner_name,category,title,status,keep_until,uploaded_at', 'order' => 'keep_until.asc', 'limit' => '500']);
    }

    /** Destruction confirmée : le fichier est effacé, la ligne reste comme trace (sans le fichier). */
    public function destroy(string $id, string $by, bool $force = false): bool
    {
        $d = $this->get($id);
        if ($d === null || $d['status'] === 'destroyed' || (!$force && (!empty($d['legal_hold']) || ($d['keep_until'] ?? '') === '' || $d['keep_until'] >= wp_date('Y-m-d')))) {
            return false;
        }
        $p = self::path((string) $d['file']);
        if ($p !== '' && is_file($p)) {
            @unlink($p);
        }
        $this->db()->update('vault_documents', ['id' => 'eq.' . $id], ['status' => 'destroyed', 'destroyed_at' => gmdate('c'), 'destroyed_by' => mb_substr($by, 0, 120)]);
        $this->event($d, 'destroy', $by, ['keep_until' => $d['keep_until'] ?? null, 'forced' => $force]);
        return true;
    }

    // ---------------- Sortie ----------------

    public function serve(array $d, string $by, bool $download = false): never
    {
        $p = self::path((string) $d['file']);
        if ($p === '' || !is_file($p)) {
            status_header(404);
            exit;
        }
        $this->event($d, 'view', $by, []);
        nocache_headers();
        header('Content-Type: ' . ((string) $d['mime'] ?: 'application/octet-stream'));
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . self::fileName($d) . '"');
        header('X-Robots-Tag: noindex');
        header('Content-Length: ' . (string) filesize($p));
        readfile($p);
        exit;
    }

    public static function fileName(array $d): string
    {
        $ext = pathinfo((string) $d['file'], PATHINFO_EXTENSION) ?: 'pdf';
        $base = sanitize_title((string) ($d['owner_name'] ?? '') . '-' . (string) ($d['title'] ?? $d['category'])) ?: 'piece';
        return substr($base, 0, 80) . '-' . substr((string) ($d['uploaded_at'] ?? ''), 0, 10) . '-' . $d['status'] . '.' . $ext;
    }

    /** Dossier complet d'un titulaire (pièces en cours, archives et refus), avec un sommaire. Chemin du ZIP temporaire. */
    public function zip(string $kind, string $ownerId, string $by): string
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('L’export ZIP n’est pas disponible sur cet hébergement.');
        }
        $docs = $this->documents($kind, $ownerId);
        $tmp = wp_tempnam('classeur');
        $z = new \ZipArchive();
        if ($z->open($tmp, \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Export impossible.');
        }
        $lines = ["Classeur French Class Prestige — export du " . wp_date('d/m/Y H:i') . " par " . $by, ''];
        $folders = ['current' => '1-en-cours', 'pending' => '2-en-attente', 'archived' => '3-archives', 'refused' => '4-refusees'];
        foreach ($docs as $d) {
            $p = self::path((string) $d['file']);
            if ($p === '' || !is_file($p)) {
                continue;
            }
            $entry = ($folders[$d['status']] ?? 'autres') . '/' . self::fileName($d);
            $z->addFile($p, $entry);
            $lines[] = $entry . ' | ' . VaultCatalog::label($kind, (string) $d['category']) . ' | déposée le ' . substr((string) $d['uploaded_at'], 0, 10)
                . ($d['valid_until'] ? ' | valable jusqu’au ' . $d['valid_until'] : '') . ' | SHA-256 ' . $d['sha256'];
        }
        $z->addFromString('SOMMAIRE.txt', implode("\r\n", $lines) . "\r\n");
        $z->close();
        $this->event(['owner_kind' => $kind, 'owner_id' => $ownerId], 'export', $by, ['count' => count($docs)]);
        return $tmp;
    }

    // ---------------- Journal ----------------

    public function event(array $d, string $action, string $actor, array $details): void
    {
        try {
            $this->db()->insert('vault_events', ['document_id' => $d['id'] ?? null, 'owner_kind' => $d['owner_kind'] ?? null, 'owner_id' => $d['owner_id'] ?? null,
                'action' => $action, 'actor' => mb_substr($actor, 0, 120), 'details' => (object) $details]);
        } catch (\Throwable $e) {
            Logger::error('Journal du classeur : écriture impossible', ['error' => $e->getMessage()]);
        }
    }

    private static function date(string $v): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', substr($v, 0, 10)) ? substr($v, 0, 10) : '';
    }
}
