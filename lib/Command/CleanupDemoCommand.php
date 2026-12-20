<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Command;

use OCA\FlzCalendar\Service\CalendarDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Räumt das Kalender-Demo-Pack vollständig wieder auf (app-eigene Demodaten und registrierte Demokonten). */
final class CleanupDemoCommand extends Command {
    public function __construct(
        private CalendarDemoPackService $demoPack,
        private IL10N $l10n,
    ) { parent::__construct(); }

    protected function configure(): void {
        $this->setName('flzcalendar:demo:cleanup')->setDescription($this->l10n->t('Entfernt die synthetischen Kalender-Demodaten und Demokonten vollständig wieder.'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->cleanup();
        $message = $this->l10n->t('%s Demokonten entfernt; %s Demo-Kalendereinträge gelöscht.', [
            $result['deletedUsers'],
            $result['deletedEntries'],
        ]);
        $output->writeln("<info>{$message}</info>");
        return self::SUCCESS;
    }
}
