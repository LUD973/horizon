<?php
declare(strict_types=1);

namespace FCP\Horizon;

use FCP\Horizon\Admin\BackOffice;
use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Api\PortalController;
use FCP\Horizon\Api\RestController;
use FCP\Horizon\Application\Communication\OutboxProcessor;
use FCP\Horizon\Application\Communication\ProviderRegistry;
use FCP\Horizon\Application\IpRetention;
use FCP\Horizon\Data\MessageRepository;
use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\PublicSite\Analytics;
use FCP\Horizon\PublicSite\Consent;
use FCP\Horizon\PublicSite\FormRenderer;
use FCP\Horizon\PublicSite\Languages;
use FCP\Horizon\Support\Config;

/**
 * Point d'entrée du plugin : câble les hooks WordPress.
 *
 * Respecte la séparation imposée :
 *   - Support/     : configuration, drapeaux, journalisation.
 *   - Data/        : accès aux données (Supabase).
 *   - Domain/      : logique métier pure.
 *   - Application/ : orchestration des cas d'usage.
 *   - Api/         : exposition REST v1.
 *   - PublicSite/ / Admin/ : présentation.
 */
final class Plugin
{
    private Config $config;

    public function boot(): void
    {
        $this->config = Config::fromEnvironment();

        add_action('init', static function (): void {
            load_plugin_textdomain('fcp-horizon', false, dirname(plugin_basename(FCP_HORIZON_FILE)) . '/languages');
        });

        // API v1.
        $rest = new RestController($this->config);
        add_action('rest_api_init', [$rest, 'registerRoutes']);

        // Espace client « Mon espace » (connexion sans mot de passe).
        $portal = new PortalController($this->config);
        add_action('rest_api_init', [$portal, 'registerRoutes']);

        // Lien chauffeur : statuts de la course le jour J (en route, sur place…).
        $driver = new DriverController($this->config);
        add_action('rest_api_init', [$driver, 'registerRoutes']);

        // Présentation publique : shortcode du formulaire.
        add_action('init', [$this, 'registerAssets']);
        add_shortcode('fcp_enquiry_form', [$this, 'renderEnquiryForm']);

        // Consentement (tarteaucitron.js) : sitewide, indépendant du shortcode ci-dessus.
        (new Consent($this->config))->register();

        // Version anglaise : langue de la page et balises hreflang FR ↔ EN.
        (new Languages())->register();

        // Analytics (GoatCounter) : gated par le consentement, sitewide.
        (new Analytics($this->config))->register();

        // Rétention IP : purge quotidienne (12 mois glissants).
        add_action('fcp_horizon_purge_ips', [$this, 'runIpPurge']);
        add_action('init', [$this, 'scheduleIpPurge']);

        // Documents chauffeurs : rappels J-30, J-7 et jour J à la Maison (le chauffeur voit l'alerte dans son application).
        add_action('fcp_horizon_doc_alerts', function (): void {
            \FCP\Horizon\Application\DriverDocs::runAlerts($this->config);
        });
        add_action('init', static function (): void {
            if (!wp_next_scheduled('fcp_horizon_doc_alerts')) {
                wp_schedule_event((int) strtotime('tomorrow 08:00:00', time()), 'daily', 'fcp_horizon_doc_alerts');
            }
        });

        // Récapitulatif mensuel des chauffeurs : la Maison est prévenue le 1er du mois, relit et envoie depuis la Console.
        (new \FCP\Horizon\Console\MonthlyRecap($this->config))->register();

        // Réparation unique (0.66.31) : offres de bienvenue écrasées à l'inscription par le drapeau de la lettre de bienvenue.
        $cfg = $this->config;
        add_action('init', static function () use ($cfg): void {
            if (get_option('fcp_wallet_repair_1') !== false || get_transient('fcp_wallet_repair_wait')) {
                return;
            }
            update_option('fcp_wallet_repair_1', wp_date('Y-m-d H:i'), false);
            try {
                $stats = (new \FCP\Horizon\Console\ClientInsights($cfg))->all()['c'] ?? [];
                $fixed = \FCP\Horizon\Domain\WelcomeOffers::repairLost(static fn (string $id): int => (int) ($stats[$id]['rides'] ?? 0));
                foreach ($fixed as $id) {
                    $prof = \FCP\Horizon\Console\ClientDesk::read('c', $id);
                    $prof = \FCP\Horizon\Domain\ClientProfile::log($prof, 'Offres de bienvenue rétablies (perdues à l’inscription)', 'Maison', wp_date('Y-m-d'));
                    update_option(\FCP\Horizon\Domain\ClientProfile::key('c', $id), $prof, false);
                }
                update_option('fcp_wallet_repair_1', wp_date('Y-m-d H:i') . ' · ' . count($fixed) . ' rétabli(s)', false);
                \FCP\Horizon\Support\Logger::info('Offres de bienvenue rétablies', ['count' => count($fixed)]);
            } catch (\Throwable $e) {
                delete_option('fcp_wallet_repair_1');
                set_transient('fcp_wallet_repair_wait', 1, 10 * MINUTE_IN_SECONDS);
                \FCP\Horizon\Support\Logger::error('Réparation des offres non faite', ['error' => $e->getMessage()]);
            }
        }, 20);

        // Back-office Horizon (accès protégé par capacité).
        add_action('admin_init', [$this, 'ensureCapability']);
        (new BackOffice($this->config))->register();

        // Back-office général « Console » : dispatch, planning, réservations, chauffeurs, paiements.
        (new \FCP\Horizon\Console\ConsolePage())->register();
        (new \FCP\Horizon\Console\Roles())->register();
        // Client tenu informé : confirmation, chauffeur la veille, chauffeur sur place.
        (new \FCP\Horizon\Application\ClientJourney($this->config))->register();
        // CO₂ de chaque course (information GES, art. L1431-3 du Code des transports) : estimé, puis définitif en fin de course.
        (new \FCP\Horizon\Application\CarbonService($this->config))->register();

        // Grille tarifaire modifiée dans la Console : transmise aux pages du site, qui affichent alors les nouveaux prix.
        add_action('wp_head', static function (): void {
            $o = get_option(\FCP\Horizon\Domain\Pricing\PriceCalculator::GRID_OPTION);
            if (is_array($o) && $o !== []) {
                echo '<script>window.FCP_GRID=' . wp_json_encode(\FCP\Horizon\Domain\Pricing\PriceCalculator::grid()) . ';</script>' . "\n";
            }
        }, 1);

        // Chauffeurs en service, dispatch automatique, bon de mission, courses partagées aux partenaires WhatsApp.
        (new \FCP\Horizon\Application\AutoDispatch($this->config))->register();
        (new \FCP\Horizon\Application\MissionOrder($this->config))->register();
        (new \FCP\Horizon\Application\PartnerOffer($this->config))->register();
        (new \FCP\Horizon\Application\GreeterDesk($this->config))->register();
        (new \FCP\Horizon\Application\BookingWelcome($this->config))->register();
        // Applications (chauffeur, Mon espace) : jamais la barre d'administration WordPress, même connecté.
        add_filter('show_admin_bar', static function (bool $show): bool {
            $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
            return preg_match('#^/(chauffeur|mon-espace|en/my-space|console|course-partenaire|mission-greeter|recu|avis|demande-partenaire|pancarte|invite)(/|$)#', $path) ? false : $show;
        });
        // Suivi instantané : chaque changement d'une course prévient aussitôt la Console, le client et le chauffeur.
        \FCP\Horizon\Support\Live::boot($this->config);
        $live = function (string $ref, ...$rest): void {
            try {
                $row = (new \FCP\Horizon\Console\ConsoleRepository(new \FCP\Horizon\Data\SupabaseClient($this->config)))->byReference($ref);
                if ($row !== null) {
                    \FCP\Horizon\Support\Live::course($row);
                }
                if (isset($rest[0]) && is_string($rest[0]) && $rest[0] !== '' && !in_array($rest[0], ['en_route', 'on_site', 'on_board', 'done', 'accepted', 'rejected', 'expired', 'closed', 'mission', 'new'], true)) {
                    \FCP\Horizon\Support\Live::driver($rest[0]); // chauffeur retiré de la course
                }
            } catch (\Throwable $e) {
                // Le signal est un plus : jamais bloquant.
            }
        };
        foreach (['fcp_ride_status' => 2, 'fcp_dispatch' => 1, 'fcp_unassign' => 2, 'fcp_mission_accepted' => 1, 'fcp_enquiry_status' => 2] as $hook => $n) {
            add_action($hook, $live, 99, $n);
        }
        // Reçu de course : page à la marque de la Maison, lien signé envoyé au client en fin de course.
        (new \FCP\Horizon\Application\Receipt($this->config))->register();
        // Pancarte d'accueil sur la tablette du chauffeur (lien partagé par AirDrop, Wi-Fi ou Bluetooth).
        add_action('init', [\FCP\Horizon\Api\DriverController::class, 'servePancarte'], 1);
        // Avis du client après la course (note, commentaire, avis Google).
        (new \FCP\Horizon\Application\Review($this->config))->register();
        // Demande d'avis 30 min après la dépose (bouton Google direct), une seule relance deux jours plus tard.
        (new \FCP\Horizon\Application\ReviewRequest($this->config))->register();
        (new \FCP\Horizon\Application\Programs($this->config))->register();
        // Conciergerie : demandes sur mesure confiées aux partenaires, sans l'identité du client.
        (new \FCP\Horizon\Application\ConciergeSourcing($this->config))->register();

        // Notifications sur le téléphone (chauffeur : nouvelle course ; client : chaque étape, s'il l'a activé).
        (new \FCP\Horizon\Application\PushNotifier($this->config))->register();
        // Équipe (dispatcher, assistante) : Console sur /console/, connexion par lien, WordPress fermé.
        (new \FCP\Horizon\Console\TeamAccess($this->config))->register();
        // L'Atelier : demandes du gérant mises en forme par l'IA, suivies jusqu'à la mise en ligne.
        (new \FCP\Horizon\Console\Atelier())->register();
        // Onglet Clients : comptes créés par l'équipe, invitation à Mon espace.
        (new \FCP\Horizon\Console\ClientAccounts($this->config))->register();
        (new \FCP\Horizon\Console\ClientDesk($this->config))->register();
        (new \FCP\Horizon\Console\VaultDesk($this->config))->register();
        (new \FCP\Horizon\Api\DriverNetwork($this->config))->register();
        (new \FCP\Horizon\Api\FleetController($this->config))->register();
        (new \FCP\Horizon\Api\DemoPages())->register();
        (new \FCP\Horizon\PublicSite\NotFoundPage())->register();
        (new \FCP\Horizon\PublicSite\SingleHeading())->register();
        (new \FCP\Horizon\Api\CompanyAccount($this->config))->register();
        (new \FCP\Horizon\Application\DataRetention($this->config))->register();
        // Réservations commencées, non réglées : un seul rappel au client, alerte dans la Console (audit P2).
        (new \FCP\Horizon\Application\AbandonedBooking($this->config))->register();
        \FCP\Horizon\Support\ThirdPartyTags::register();
        (new \FCP\Horizon\Api\DriverEngagement($this->config))->register();
        (new \FCP\Horizon\Console\PartnerHub($this->config))->register();
        (new \FCP\Horizon\Console\InvitationDesk($this->config))->register();
        (new \FCP\Horizon\Console\DestinationDesk())->register();
        (new \FCP\Horizon\Console\VisibilityDesk($this->config))->register();
        // Offres des agences partenaires : saisie par l'agence, relecture et interrupteurs du gérant, lecture publique.
        (new \FCP\Horizon\Console\AgencyOfferDesk($this->config))->register();
        (new \FCP\Horizon\Console\TravelBookDesk($this->config))->register();
        (new \FCP\Horizon\Console\StatementDesk($this->config))->register();
        // Devis : propositions établies par la Maison, page client /proposition/, règlement par carte ou virement.
        (new \FCP\Horizon\Console\QuoteDesk($this->config))->register();
        (new \FCP\Horizon\Application\QuotePage($this->config))->register();
        (new \FCP\Horizon\Application\QuoteService($this->config))->register(); // rappels du solde
        // Lien « Recommander la Maison » : aperçu nominatif dans WhatsApp, Messages, Mail.
        \FCP\Horizon\Application\Recommendation::registerPreview();
        $console = new \FCP\Horizon\Console\ConsoleController($this->config);
        add_action('rest_api_init', [$console, 'registerRoutes']);

        // Paiement en ligne : le site affiche « Payer » seulement si Stripe est configuré.
        add_action('wp_head', [$this, 'printPaymentFlag'], 1);

        // Outbox de communication : traitement asynchrone (résilience).
        add_filter('cron_schedules', [$this, 'registerCronSchedule']);
        add_action('fcp_horizon_process_outbox', [$this, 'runOutbox']);      // récurrent (filet)
        add_action('fcp_horizon_process_outbox_now', [$this, 'runOutbox']);  // immédiat (après une demande)
        add_action('init', [$this, 'scheduleOutbox']);
    }

    /** @param array<string,array{interval:int,display:string}> $schedules */
    public function registerCronSchedule(array $schedules): array
    {
        if (!isset($schedules['fcp_5min'])) {
            $schedules['fcp_5min'] = ['interval' => 300, 'display' => 'Toutes les 5 minutes (FCP)'];
        }
        return $schedules;
    }

    public function scheduleOutbox(): void
    {
        if (!wp_next_scheduled('fcp_horizon_process_outbox')) {
            wp_schedule_event(time() + 60, 'fcp_5min', 'fcp_horizon_process_outbox');
        }
    }

    public function printPaymentFlag(): void
    {
        if ((new StripeClient($this->config))->isConfigured()) {
            echo "<script>window.FCP_PAY=1;</script>\n";
        }
    }

    public function runOutbox(): void
    {
        $client = new SupabaseClient($this->config);
        (new OutboxProcessor(
            new MessageRepository($client),
            new ProviderRegistry($this->config),
        ))->process();
    }

    /** Accorde la capacité d'accès Horizon à l'administrateur (idempotent). */
    public function ensureCapability(): void
    {
        $role = get_role('administrator');
        if ($role && !$role->has_cap(BackOffice::CAP)) {
            $role->add_cap(BackOffice::CAP);
        }
    }

    public function scheduleIpPurge(): void
    {
        if (!wp_next_scheduled('fcp_horizon_purge_ips')) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'fcp_horizon_purge_ips');
        }
    }

    public function runIpPurge(): void
    {
        (new IpRetention($this->config))->purge();
    }

    public function registerAssets(): void
    {
        wp_register_style(
            'fcp-form',
            FCP_HORIZON_URL . 'assets/css/form.css',
            [],
            FCP_HORIZON_VERSION
        );

        wp_register_script(
            'fcp-form',
            FCP_HORIZON_URL . 'assets/js/form.js',
            ['fcp-analytics'], // garantit que window.fcpAnalytics existe avant l'exécution
            FCP_HORIZON_VERSION,
            true
        );

        wp_localize_script('fcp-form', 'fcpEnquiry', [
            'enquiriesUrl' => esc_url_raw(rest_url('fcp/v1/enquiries')),
            'openedBase'   => esc_url_raw(rest_url('fcp/v1/enquiries/')),
            'tokenUrl'     => esc_url_raw(rest_url('fcp/v1/form-token')),
        ]);
    }

    public function renderEnquiryForm(): string
    {
        wp_enqueue_style('fcp-form');
        wp_enqueue_script('fcp-form');
        return (new FormRenderer())->render();
    }

    public function config(): Config
    {
        return $this->config;
    }
}
