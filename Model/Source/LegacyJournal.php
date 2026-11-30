<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Model\Source;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads the Scommerce consent journal table in batches by its key
 *
 * Each row comes with the address of the customer it names, read in the same query, or none when that customer no
 * longer exists. The connection reads in UTC, so the journal's timestamp column comes back as the UTC moment it
 * stored.
 */
class LegacyJournal
{
    /**
     * Name of the old journal table
     */
    public const TABLE = 'scommerce_gdpr_consent';

    /**
     * @param ResourceConnection $resource
     * @param LegacyRowFactory $rows
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly LegacyRowFactory $rows
    ) {
    }

    /**
     * Whether the old journal table exists
     *
     * @return bool
     */
    public function exists(): bool
    {
        return $this->connection()->isTableExists($this->resource->getTableName(self::TABLE));
    }

    /**
     * Get the rows whose key follows the given one, lowest key first
     *
     * @param int $afterConsentId Key of the last row already read, 0 for the first batch
     * @param int $size Largest number of rows to read
     * @return list<LegacyRow>
     */
    public function batchAfter(int $afterConsentId, int $size): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                ['legacy' => $this->resource->getTableName(self::TABLE)],
                ['consent_id', 'customer_id', 'website_id', 'guest_email', 'source', 'remote_ip', 'created_at']
            )
            ->joinLeft(
                ['customer' => $this->resource->getTableName('customer_entity')],
                'customer.entity_id = legacy.customer_id',
                ['customer_email' => 'email']
            )
            ->where('legacy.consent_id > ?', $afterConsentId)
            ->order('legacy.consent_id ASC')
            ->limit($size);

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[] = $this->rows->create([
                'consentId' => $this->int($row, 'consent_id'),
                'customerId' => $this->optionalInt($row, 'customer_id'),
                'customerEmail' => $this->optionalString($row, 'customer_email'),
                'guestEmail' => (string)$this->optionalString($row, 'guest_email'),
                'websiteId' => $this->int($row, 'website_id'),
                'source' => (string)$this->optionalString($row, 'source'),
                'remoteIp' => $this->optionalString($row, 'remote_ip'),
                'createdAt' => (string)$this->optionalString($row, 'created_at'),
            ]);
        }

        return $rows;
    }

    /**
     * Get the default connection
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * Get a column that always holds an integer
     *
     * @param array<mixed> $row
     * @param string $column
     * @return int
     * @throws \UnexpectedValueException When the column holds no integer
     */
    private function int(array $row, string $column): int
    {
        return $this->optionalInt($row, $column)
            ?? throw new \UnexpectedValueException(sprintf('The column "%s" holds no integer.', $column));
    }

    /**
     * Get a column that holds an integer or nothing
     *
     * @param array<mixed> $row
     * @param string $column
     * @return int|null
     */
    private function optionalInt(array $row, string $column): ?int
    {
        $value = $row[$column] ?? null;

        return is_numeric($value) ? (int)$value : null;
    }

    /**
     * Get a column that holds text or nothing
     *
     * @param array<mixed> $row
     * @param string $column
     * @return string|null
     */
    private function optionalString(array $row, string $column): ?string
    {
        $value = $row[$column] ?? null;

        return is_scalar($value) ? (string)$value : null;
    }
}
