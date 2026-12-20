<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
        interface IEventListener { public function handle(Event $event): void; }
    }
}

namespace OCA\FlzCalendar\Service {
        class CalendarDemoPackService {
            /** @var list<bool> */
            public array $setActiveCalls = [];
            public function setActive(bool $active): void { $this->setActiveCalls[] = $active; }
        }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzCalendar\Listener\DemoContentStateChangedListener;
    use OCA\FlzCalendar\Service\CalendarDemoPackService;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
    use OCP\EventDispatcher\Event;

    $pack = new CalendarDemoPackService();
    $listener = new DemoContentStateChangedListener($pack);

    $listener->handle(new DemoContentStateChangedEvent(true));
    $listener->handle(new DemoContentStateChangedEvent(false));
    if ($pack->setActiveCalls !== [true, false]) {
        throw new RuntimeException('Der Listener muss den Event-Zustand 1:1 auf setActive() des app-eigenen Packs abbilden.');
    }

    $listener->handle(new Event());
    if (count($pack->setActiveCalls) !== 2) {
        throw new RuntimeException('Fremde Events duerfen den Demo-Content-Status nicht veraendern.');
    }

    echo "DemoContentStateChangedListenerTest: OK\n";
}
