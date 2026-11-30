<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Console\Command;

use Hryvinskyi\PrivacyConsentImportScommerce\Model\ImportReport;
use Hryvinskyi\PrivacyConsentImportScommerce\Model\JournalImport;
use Hryvinskyi\PrivacyConsentImportScommerce\Model\Source\LegacyJournal;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `privacy-consent:import:scommerce [--dry-run]` — import the Scommerce consent journal into the consent journal
 *
 * It runs the import, or counts what it would do with `--dry-run`, and prints the counts per source and in total.
 * It prints no address. A missing old journal table is reported and the command still succeeds.
 */
class ImportCommand extends Command
{
    /**
     * Name of the command
     */
    public const NAME = 'privacy-consent:import:scommerce';

    /**
     * Option that counts and writes nothing
     */
    public const DRY_RUN = 'dry-run';

    /**
     * @param JournalImport $import
     */
    public function __construct(
        private readonly JournalImport $import
    ) {
        parent::__construct();
    }

    /**
     * @inheritDoc
     */
    protected function configure(): void
    {
        $this->setName(self::NAME)
            ->setDescription((string)__('Import the Scommerce consent journal into the privacy consent journal'))
            ->addOption(
                self::DRY_RUN,
                null,
                InputOption::VALUE_NONE,
                (string)__('Count what the import would add and write nothing')
            );

        parent::configure();
    }

    /**
     * @inheritDoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool)$input->getOption(self::DRY_RUN);
        if ($dryRun) {
            $output->writeln('<comment>' . __('Dry run: nothing is written.') . '</comment>');
        }

        $report = $this->import->run($dryRun);
        if (!$report->tableExists()) {
            $output->writeln(
                '<comment>' . __('The table %1 does not exist. Nothing to import.', LegacyJournal::TABLE) . '</comment>'
            );

            return Command::SUCCESS;
        }

        $this->printReport($report, $output);

        return Command::SUCCESS;
    }

    /**
     * Print the counts of each source and the totals
     *
     * @param ImportReport $report
     * @param OutputInterface $output
     * @return void
     */
    private function printReport(ImportReport $report, OutputInterface $output): void
    {
        $dryRun = $report->isDryRun();
        foreach ($report->getSources() as $source => $counts) {
            $source = OutputFormatter::escape((string)$source);
            if ($counts['form'] === null) {
                $output->writeln((string)__('"%1": %2 skipped, the source is unknown.', $source, $counts['skipped']));
                continue;
            }
            $counted = [$source, $counts['form'], $counts['added'], $counts['imported']];
            $output->writeln((string)($dryRun
                ? __('"%1" (form %2): %3 to add, %4 already imported.', ...$counted)
                : __('"%1" (form %2): %3 added, %4 already imported.', ...$counted)));
        }
        $totals = [$report->getAdded(), $report->getAlreadyImported(), $report->getSkipped()];
        $output->writeln('<info>' . ($dryRun
            ? __('Total: %1 to add, %2 already imported, %3 skipped.', ...$totals)
            : __('Total: %1 added, %2 already imported, %3 skipped.', ...$totals)) . '</info>');
    }
}
