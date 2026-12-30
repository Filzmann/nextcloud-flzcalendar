<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    class Event { public function __construct() {} }
    interface IEventListener { public function handle(Event $event): void; }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzCalendar\Privacy\CalendarProcessingMetadataProvider;
    use OCA\FlzCalendar\Privacy\CalendarProcessingMetadataProviderListener;
    use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
    use OCP\EventDispatcher\Event;

    $provider = new CalendarProcessingMetadataProvider();
    $catalog = $provider->catalog();
    $descriptor = $provider->descriptor();
    if ($descriptor->appId() !== 'flzcalendar' || $descriptor->displayName() !== 'Filzmann Kalender' || $descriptor->contractVersion() !== '1.0') {
        throw new RuntimeException('Der Processing-Metadata-Provider beschreibt Filzmann Kalender nicht korrekt.');
    }
    if ($catalog->appId() !== 'flzcalendar') {
        throw new RuntimeException('Processing-Metadata-Provider und Katalog verwenden nicht die kanonische App-ID.');
    }
    if ($catalog->processingIds() !== [
        'calendar_entry_management',
        'personal_calendar_preferences',
        'external_calendar_connections',
        'derived_calendar_publication',
        'temporary_admin_full_access',
        'calendar_dpa_offer_log',
    ]) {
        throw new RuntimeException('Der app-lokale Processing-Katalog ist unvollständig.');
    }
    if (array_key_exists('personal_runtime_data', $catalog->toArray())) {
        throw new RuntimeException('Der Processing-Katalog enthält personenbezogene Laufzeitdaten.');
    }
    $encodedCatalog=json_encode($catalog->toArray(),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    if(!str_contains($encodedCatalog,'Historische, nicht mehr erteilbare Kalender-Adminfreigaben')
        || !str_contains($encodedCatalog,'Keine schreibende oder autorisierende Laufzeitverwendung')
        || str_contains($encodedCatalog,'Erteilen und Widerrufen:')) {
        throw new RuntimeException('Der Processing-Katalog projiziert die nur noch read-only erhaltene Freigabehistorie nicht korrekt.');
    }

    $registration = new RegisterProcessingMetadataProvidersEvent();
    $listener = new CalendarProcessingMetadataProviderListener($provider);
    $listener->handle(new Event());
    if ($registration->providers() !== []) {
        throw new RuntimeException('Ein fremdes Event registriert den Processing-Metadata-Provider.');
    }
    $listener->handle($registration);
    if (($registration->providers()['flzcalendar'] ?? null) !== $provider) {
        throw new RuntimeException('Der Processing-Metadata-Provider wird nicht lazy registriert.');
    }

    $application = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/AppInfo/Application.php');
    if (!str_contains($application, 'registerEventListener(RegisterProcessingMetadataProvidersEvent::class, CalendarProcessingMetadataProviderListener::class)')) {
        throw new RuntimeException('Der Bootstrap registriert den Processing-Metadata-Provider nicht am öffentlichen V1-Event.');
    }

    echo "Filzmann Kalender processing metadata provider test passed\n";
}
