<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Model;

/**
 * What one run of the import did, or would do on a dry run, per source of the old journal
 *
 * It holds counts and source names only, never an address.
 *
 * @phpstan-type SourceCounts array{form: string|null, added: int, imported: int, skipped: int}
 */
class ImportReport
{
    /**
     * @param bool $tableExists Whether the old journal table exists
     * @param bool $dryRun Whether the run wrote nothing
     * @param array<array-key,SourceCounts> $sources Counts by source, sorted by source: the form a known source maps
     *     to, rows added (or to add on a dry run), rows already imported, rows skipped because their source is
     *     unknown; a numeric source is an integer key, as PHP keys it
     */
    public function __construct(
        private readonly bool $tableExists,
        private readonly bool $dryRun,
        private readonly array $sources
    ) {
    }

    /**
     * Whether the old journal table exists
     *
     * @return bool
     */
    public function tableExists(): bool
    {
        return $this->tableExists;
    }

    /**
     * Whether the run wrote nothing
     *
     * @return bool
     */
    public function isDryRun(): bool
    {
        return $this->dryRun;
    }

    /**
     * Get the counts by source, sorted by source
     *
     * @return array<array-key, SourceCounts>
     */
    public function getSources(): array
    {
        return $this->sources;
    }

    /**
     * Get the rows added, or to add on a dry run, of every source
     *
     * @return int
     */
    public function getAdded(): int
    {
        return $this->total('added');
    }

    /**
     * Get the rows of every source that an earlier run already imported
     *
     * @return int
     */
    public function getAlreadyImported(): int
    {
        return $this->total('imported');
    }

    /**
     * Get the rows skipped because their source is unknown
     *
     * @return int
     */
    public function getSkipped(): int
    {
        return $this->total('skipped');
    }

    /**
     * Sum one count over every source
     *
     * @param 'added'|'imported'|'skipped' $count
     * @return int
     */
    private function total(string $count): int
    {
        return array_sum(array_column($this->sources, $count));
    }
}
