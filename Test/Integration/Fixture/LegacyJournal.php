<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Test\Integration\Fixture;

use Hryvinskyi\PrivacyConsentApi\Api\ConsentRecordRepositoryInterface;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentRecordInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Console\CommandListInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The old Scommerce consent journal table with its real columns, the import command as the console finds it, and
 * the records the import wrote, read through the journal's published repository
 */
class LegacyJournal
{
    /**
     * Name of the old journal table
     */
    public const TABLE = 'scommerce_gdpr_consent';

    /**
     * Name of the import command
     */
    public const COMMAND = 'privacy-consent:import:scommerce';

    /**
     * Columns of the old journal table, as its module declares them (without its foreign keys, so a row can name a
     * website that no longer exists)
     */
    private const COLUMNS = 'consent_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        customer_id INT UNSIGNED NULL, website_id SMALLINT UNSIGNED NOT NULL, guest_email VARCHAR(50) NOT NULL,
        source VARCHAR(255) NOT NULL, remote_ip VARCHAR(50) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';

    /**
     * Create the old journal table; call outside the test's transaction, since DDL commits
     *
     * @return void
     */
    public static function create(): void
    {
        $connection = self::connection();
        $connection->dropTable(self::table());
        $connection->query(sprintf(
            'CREATE TABLE %s (%s) ENGINE=InnoDB',
            $connection->quoteIdentifier(self::table()),
            self::COLUMNS
        ));
    }

    /**
     * Drop the old journal table, through the adapter, which then forgets that it existed
     *
     * @return void
     */
    public static function drop(): void
    {
        self::connection()->dropTable(self::table());
    }

    /**
     * Whether the old journal table exists
     *
     * @return bool
     */
    public static function exists(): bool
    {
        return self::connection()->isTableExists(self::table());
    }

    /**
     * Insert a row of the old journal
     *
     * @param int $consentId
     * @param string $source
     * @param int $websiteId
     * @param string $guestEmail
     * @param int|null $customerId
     * @param string $remoteIp
     * @param string $createdAt UTC Y-m-d H:i:s
     * @return void
     */
    public static function insert(
        int $consentId,
        string $source,
        int $websiteId,
        string $guestEmail,
        ?int $customerId = null,
        string $remoteIp = '203.0.113.77',
        string $createdAt = '2023-04-05 06:07:08'
    ): void {
        self::connection()->insert(self::table(), [
            'consent_id' => $consentId,
            'customer_id' => $customerId,
            'website_id' => $websiteId,
            'guest_email' => $guestEmail,
            'source' => $source,
            'remote_ip' => $remoteIp,
            'created_at' => $createdAt,
        ]);
    }

    /**
     * Run the import command the console lists
     *
     * @param bool $dryRun
     * @return array{int, string} Exit code and output
     */
    public static function runCommand(bool $dryRun = false): array
    {
        $commands = self::get(CommandListInterface::class)->getCommands();
        $found = array_values(array_filter(
            $commands,
            static fn (Command $command): bool => $command->getName() === self::COMMAND
        ));
        $command = $found[0] ?? null;
        if (!$command instanceof Command) {
            throw new \RuntimeException(sprintf('The console lists no command "%s".', self::COMMAND));
        }
        $tester = new CommandTester($command);
        $exitCode = $tester->execute($dryRun ? ['--dry-run' => true] : []);

        return [$exitCode, $tester->getDisplay()];
    }

    /**
     * Get the records imported from the old journal, in the order the journal wrote them
     *
     * @return list<ConsentRecordInterface>
     */
    public static function imported(): array
    {
        $criteria = self::get(SearchCriteriaBuilder::class)
            ->addFilter('import_source', 'scommerce')
            ->create();

        return array_values(self::get(ConsentRecordRepositoryInterface::class)->getList($criteria)->getItems());
    }

    /**
     * Get the old journal's refs of the imported records, in the order the journal wrote them
     *
     * @return list<string|null>
     */
    public static function importedRefs(): array
    {
        return array_map(
            static fn (ConsentRecordInterface $record): ?string => $record->getImportRef(),
            self::imported()
        );
    }

    /**
     * Count every record of the journal
     *
     * @return int
     */
    public static function journalSize(): int
    {
        $connection = self::connection();

        return (int)$connection->fetchOne(
            $connection->select()->from(self::tableName('hryvinskyi_privacy_consent_record'), ['COUNT(*)'])
        );
    }

    /**
     * Get a service from the container
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    public static function get(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        if (!$service instanceof $type) {
            throw new \RuntimeException(sprintf('The container gave no %s.', $type));
        }

        return $service;
    }

    /**
     * @return AdapterInterface
     */
    private static function connection(): AdapterInterface
    {
        return self::get(ResourceConnection::class)->getConnection();
    }

    /**
     * @return string
     */
    private static function table(): string
    {
        return self::tableName(self::TABLE);
    }

    /**
     * @param string $name
     * @return string
     */
    private static function tableName(string $name): string
    {
        return self::get(ResourceConnection::class)->getTableName($name);
    }
}
