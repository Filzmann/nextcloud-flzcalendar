<?php

declare(strict_types=1);

/**
 * SuiteMenuCapability-Vertrag (orgsuite) gegen den Vendor-SuiteMenuReader aus
 * flz_shared 0.5.0 (SuiteNavigation): Der Listener liest die Capability nicht
 * mehr app-lokal ueber Server::get(), sondern ueber die oeffentliche
 * OC\CapabilitiesManager-API.
 *
 * Vertrag: ['orgsuite' => ['menu_enabled' => bool, 'menu_apps' => array{flz: list<string>, br: list<string>}]]
 * read('flz') liefert null bei fehlender/ungueltiger/fehlerhafter Capability
 * (gueltiger Standalone-Zustand), sonst ['menu_enabled' => bool, 'menu_apps' => ?list<string>].
 */

namespace OC {
    if (!class_exists(CapabilitiesManager::class)) {
        class CapabilitiesManager { public function registerCapability(callable $callable): void {} public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; } }
    }
}

namespace {

    use OCA\FlzCalendar\Vendor\Filzmann\Shared\SuiteNavigation\SuiteMenuReader;
    use OC\CapabilitiesManager;

    $makeReader = static function (?array $capabilities, bool $throws = false): SuiteMenuReader {
        return new SuiteMenuReader(new class($capabilities, $throws) extends CapabilitiesManager {
            public function __construct(private ?array $capabilities, private bool $throws) {}
            public function registerCapability(callable $callable): void {}
            public function getCapabilities(bool $public = false, bool $initialState = false): array {
                if ($this->throws) {
                    throw new RuntimeException('capabilities broken');
                }
                return $this->capabilities ?? [];
            }
        });
    };

    // Vollstaendige Capability der Suite flz wird normalisiert.
    $full = $makeReader([
        'orgsuite' => [
            'menu_enabled' => false,
            'menu_apps' => ['flz' => ['flzcalendar', 'flzrooms'], 'br' => ['brtop']],
        ],
    ])->read('flz');
    if ($full !== ['menu_enabled' => false, 'menu_apps' => ['flzcalendar', 'flzrooms']]) {
        throw new RuntimeException('Vollstaendige Capability wird nicht korrekt normalisiert.');
    }

    // menu_apps fehlt (alte OrgSuite) => menu_apps: null (kein Fallback-Eintrag).
    $missingMenuApps = $makeReader(['orgsuite' => ['menu_enabled' => true]])->read('flz');
    if ($missingMenuApps !== ['menu_enabled' => true, 'menu_apps' => null]) {
        throw new RuntimeException('Fehlendes menu_apps muss als null gemeldet werden (alte OrgSuite).');
    }

    // menu_apps.flt auf String-IDs filtern.
    $nonStringEntries = $makeReader([
        'orgsuite' => [
            'menu_enabled' => true,
            'menu_apps' => ['flz' => ['flzcalendar', 42, null, 'flzrooms']],
        ],
    ])->read('flz');
    if ($nonStringEntries !== ['menu_enabled' => true, 'menu_apps' => ['flzcalendar', 'flzrooms']]) {
        throw new RuntimeException('menu_apps.flz muss auf String-IDs gefiltert werden.');
    }

    // menu_apps.flz vorhanden, aber kein Array: wie "menu_apps fehlt" behandeln.
    $garbageMenuApps = $makeReader([
        'orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => 'flzcalendar']],
    ])->read('flz');
    if ($garbageMenuApps !== ['menu_enabled' => true, 'menu_apps' => null]) {
        throw new RuntimeException('Nicht-Array menu_apps.flz muss wie fehlendes menu_apps behandelt werden.');
    }

    // menu_enabled kein bool => ungueltige Capability => null.
    $invalidMenuEnabled = $makeReader(['orgsuite' => ['menu_enabled' => 'yes']])->read('flz');
    if ($invalidMenuEnabled !== null) {
        throw new RuntimeException('menu_enabled ohne bool muss null liefern.');
    }

    // orgsuite-Eintrag fehlt komplett => null.
    if ($makeReader([])->read('flz') !== null) {
        throw new RuntimeException('Fehlende orgsuite-Capability muss null liefern.');
    }

    // Capability-Zugriff wirft => null (defensiver Default).
    if ($makeReader(null, throws: true)->read('flz') !== null) {
        throw new RuntimeException('Fehlerhafter Capability-Zugriff muss null liefern.');
    }

    // Suite ohne eigenen Katalog (z. B. 'br') => menu_apps: null.
    $otherSuite = $makeReader(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzcalendar']]]])->read('br');
    if ($otherSuite !== ['menu_enabled' => true, 'menu_apps' => null]) {
        throw new RuntimeException('Fremde Suite muss menu_apps null liefern.');
    }

    echo "SuiteMenuCapability consumer tests (Vendor-SuiteMenuReader, flz_shared 0.5.0) passed\n";
}
