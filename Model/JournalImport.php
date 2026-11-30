<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Model;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentRecordImportInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ConsentRecordRepositoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ImportedRecordInterface;
use Hryvinskyi\PrivacyConsentImportScommerce\Model\Source\LegacyJournal;
use Hryvinskyi\PrivacyConsentImportScommerce\Model\Source\LegacyRow;
use Magento\Framework\Api\SearchCriteriaBuilder;

/**
 * Imports the Scommerce consent journal into the consent journal, or counts what an import would do
 *
 * The old journal is read in batches by its key, so memory stays flat however many rows it holds. In each batch,
 * a row of an unknown source is counted and skipped, a row whose key the journal already holds is counted as
 * already imported, and the rest are written through the journal's import, one call per source. The same reading
 * and counting runs on a dry run, which writes nothing. A run can be repeated: it adds only the rows no run added
 * before. A missing old journal table is reported, and nothing is read or written.
 *
 * @phpstan-import-type SourceCounts from ImportReport
 */
class JournalImport
{
    /**
     * @param LegacyJournal $legacy
     * @param RecordConverter $converter
     * @param ConsentRecordImportInterface $import
     * @param ConsentRecordRepositoryInterface $journal
     * @param SearchCriteriaBuilder $criteria
     * @param ImportReportFactory $reports
     * @param int $batchSize Rows read from the old journal at a time
     */
    public function __construct(
        private readonly LegacyJournal $legacy,
        private readonly RecordConverter $converter,
        private readonly ConsentRecordImportInterface $import,
        private readonly ConsentRecordRepositoryInterface $journal,
        private readonly SearchCriteriaBuilder $criteria,
        private readonly ImportReportFactory $reports,
        private readonly int $batchSize = 1000
    ) {
    }

    /**
     * Import the old journal, or count what an import would do
     *
     * @param bool $dryRun Count only, write nothing
     * @return ImportReport
     */
    public function run(bool $dryRun): ImportReport
    {
        if (!$this->legacy->exists()) {
            return $this->reports->create(['tableExists' => false, 'dryRun' => $dryRun, 'sources' => []]);
        }

        $sources = [];
        $afterConsentId = 0;
        while (($rows = $this->legacy->batchAfter($afterConsentId, $this->batchSize)) !== []) {
            $afterConsentId = $rows[array_key_last($rows)]->getConsentId();
            foreach ($this->importBatch($rows, $dryRun) as $source => $counts) {
                $sources[$source] = $this->sum($sources[$source] ?? $this->noCounts(), $counts);
            }
        }
        ksort($sources, SORT_STRING);

        return $this->reports->create(['tableExists' => true, 'dryRun' => $dryRun, 'sources' => $sources]);
    }

    /**
     * Import one batch, or count what importing it would do
     *
     * @param list<LegacyRow> $rows
     * @param bool $dryRun
     * @return array<array-key, SourceCounts> Counts by source
     */
    private function importBatch(array $rows, bool $dryRun): array
    {
        $counts = [];
        $pending = [];
        $refs = [];
        foreach ($rows as $row) {
            $source = $row->getSource();
            $counts[$source] ??= $this->noCounts();
            $record = $this->converter->convert($row);
            if ($record === null) {
                $counts[$source]['skipped']++;
                continue;
            }
            $counts[$source]['form'] = $record->getFormCode();
            $pending[$source][] = $record;
            $refs[] = $record->getImportRef();
        }

        $taken = $this->importedRefs($refs);
        foreach ($pending as $source => $records) {
            $new = array_values(array_filter(
                $records,
                static fn (ImportedRecordInterface $record): bool => !isset($taken[$record->getImportRef()])
            ));
            $added = $dryRun || $new === [] ? count($new) : $this->import->import($new);
            $sourceCounts = $counts[$source] ?? $this->noCounts();
            $sourceCounts['added'] += $added;
            $sourceCounts['imported'] += count($records) - $added;
            $counts[$source] = $sourceCounts;
        }

        return $counts;
    }

    /**
     * Get the refs among the given ones that the journal already holds from the old journal
     *
     * @param list<string> $refs
     * @return array<string, true>
     */
    private function importedRefs(array $refs): array
    {
        if ($refs === []) {
            return [];
        }
        $criteria = $this->criteria
            ->addFilter('import_source', RecordConverter::IMPORT_SOURCE)
            ->addFilter('import_ref', $refs, 'in')
            ->setPageSize(count($refs))
            ->setCurrentPage(1)
            ->create();

        $taken = [];
        foreach ($this->journal->getList($criteria)->getItems() as $record) {
            $taken[(string)$record->getImportRef()] = true;
        }

        return $taken;
    }

    /**
     * Add two counts of one source
     *
     * @param SourceCounts $counts
     * @param SourceCounts $more
     * @return SourceCounts
     */
    private function sum(array $counts, array $more): array
    {
        return [
            'form' => $more['form'] ?? $counts['form'],
            'added' => $counts['added'] + $more['added'],
            'imported' => $counts['imported'] + $more['imported'],
            'skipped' => $counts['skipped'] + $more['skipped'],
        ];
    }

    /**
     * Get the counts of a source nothing was counted for yet
     *
     * @return SourceCounts
     */
    private function noCounts(): array
    {
        return ['form' => null, 'added' => 0, 'imported' => 0, 'skipped' => 0];
    }
}
