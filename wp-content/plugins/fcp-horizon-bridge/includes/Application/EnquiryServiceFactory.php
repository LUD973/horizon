<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Application\Communication\NotificationService;
use FCP\Horizon\Data\AuditLogRepository;
use FCP\Horizon\Data\CommunicationRepository;
use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\EnquiryRepository;
use FCP\Horizon\Data\MessageRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;

/** Assemble le service d'enregistrement d'une demande (site public et Mon espace). */
final class EnquiryServiceFactory
{
    public static function make(Config $config): EnquiryService
    {
        $client = new SupabaseClient($config);
        return new EnquiryService(
            new ContactRepository($client),
            new EnquiryRepository($client),
            new CommunicationRepository($client),
            new AuditLogRepository($client),
            $config->get('FCP_WHATSAPP_NUMBER'),
            new NotificationService(new MessageRepository($client), $config->get('FCP_MAIL_INTERNAL')),
        );
    }
}
