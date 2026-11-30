<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Test\Integration\Console;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentRecordInterface;
use Hryvinskyi\PrivacyConsentImportScommerce\Model\JournalImport;
use Hryvinskyi\PrivacyConsentImportScommerce\Test\Integration\Fixture\LegacyJournal;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\DataObject;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The import of the old Scommerce consent journal, run as the console runs it, on a database that holds the old
 * journal table
 *
 * The table is created with its real columns before the class runs and dropped after it, outside the transaction
 * each test runs in, because DDL commits.
 */
class ImportCommandTest extends TestCase
{
    /**
     * @return void
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        LegacyJournal::create();
    }

    /**
     * @return void
     */
    public static function tearDownAfterClass(): void
    {
        LegacyJournal::drop();
        parent::tearDownAfterClass();
    }

    /**
     * Each row of a known source becomes one record of its form: given, in its website's default store view (none
     * for a website that is gone), at its stored moment, with its address anonymised under the default address
     * mode, naming the customer and the customer's address when the row kept none, no consent and no version,
     * imported; the order row alone is unverified; a row of an unknown source is reported and not imported; the
     * report names counts only, never an address
     *
     * @return void
     */
    #[
        DbIsolation(true),
        DataFixture(CustomerFixture::class, as: 'customer')
    ]
    public function testEachRowOfAKnownSourceBecomesOneRecordOfItsForm(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        self::assertInstanceOf(DataObject::class, $customer);
        $customerId = $customer->getData('entity_id');
        $customerEmail = $customer->getData('email');
        self::assertIsNumeric($customerId);
        self::assertIsString($customerEmail);
        $customerId = (int)$customerId;
        $customerEmail = strtolower($customerEmail);
        $store = (int)LegacyJournal::get(StoreManagerInterface::class)->getStore('default')->getId();

        LegacyJournal::insert(101, 'Contact Us', 1, 'writer@example.com');
        LegacyJournal::insert(102, 'Newsletter', 1, 'reader@example.com', null, '2001:db8:1:2:3::4');
        LegacyJournal::insert(103, 'Order', 1, '', $customerId, '203.0.113.77', '2025-09-10 23:59:59');
        LegacyJournal::insert(104, 'Registration', 1, '', $customerId);
        LegacyJournal::insert(105, 'Newsletter', 999, 'orphan@example.com');
        LegacyJournal::insert(106, 'Phone', 1, 'caller@example.com');

        [$exitCode, $output] = LegacyJournal::runCommand();

        self::assertSame(0, $exitCode);
        self::assertSame(
            [
                '101' => ['contact', 'contact', $store, '2023-04-05T06:07:08+00:00', null, 'writer@example.com',
                    '203.0.113.0', false],
                '102' => ['newsletter', 'newsletter', $store, '2023-04-05T06:07:08+00:00', null, 'reader@example.com',
                    '2001:db8:1::', false],
                '103' => ['checkout', 'checkout', $store, '2025-09-10T23:59:59+00:00', $customerId, $customerEmail,
                    '203.0.113.0', true],
                '104' => ['registration', 'registration', $store, '2023-04-05T06:07:08+00:00', $customerId,
                    $customerEmail, '203.0.113.0', false],
                '105' => ['newsletter', 'newsletter', null, '2023-04-05T06:07:08+00:00', null, 'orphan@example.com',
                    '203.0.113.0', false],
            ],
            $this->byRef(static fn (ConsentRecordInterface $record): array => [
                $record->getFormCode(),
                $record->getConsentCode(),
                $record->getStoreId(),
                $record->getCreatedAt()->format(DATE_ATOM),
                $record->getCustomerId(),
                $record->getEmail(),
                $record->getIp(),
                $record->isUnverified(),
            ])
        );
        self::assertSame(
            array_fill_keys(['101', '102', '103', '104', '105'], ['given', null, null, true]),
            $this->byRef(static fn (ConsentRecordInterface $record): array => [
                $record->getAction()->value,
                $record->getConsentId(),
                $record->getVersionId(),
                $record->isImported(),
            ])
        );
        foreach ([
            '"Contact Us" (form contact): 1 added, 0 already imported.',
            '"Newsletter" (form newsletter): 2 added, 0 already imported.',
            '"Order" (form checkout): 1 added, 0 already imported.',
            '"Phone": 1 skipped, the source is unknown.',
            '"Registration" (form registration): 1 added, 0 already imported.',
            'Total: 5 added, 0 already imported, 1 skipped.',
        ] as $line) {
            self::assertStringContainsString($line, $output);
        }
        self::assertDoesNotMatchRegularExpression('/@|203\.0\.113|2001:db8/', $output, 'No address is printed');
    }

    /**
     * A second run adds nothing the first run added, and a row added to the old journal in between is imported by
     * the next run; the runs read the old journal in batches smaller than it
     *
     * @return void
     */
    #[DbIsolation(true)]
    public function testARunAddsOnlyTheRowsNoRunAddedBefore(): void
    {
        $import = Bootstrap::getObjectManager()->create(JournalImport::class, ['batchSize' => 2]);
        self::assertInstanceOf(JournalImport::class, $import);
        LegacyJournal::insert(201, 'Contact Us', 1, 'one@example.com');
        LegacyJournal::insert(202, 'Newsletter', 1, 'two@example.com');
        LegacyJournal::insert(203, 'Registration', 1, 'three@example.com');

        $first = $import->run(false);
        $second = $import->run(false);
        LegacyJournal::insert(204, 'Newsletter', 1, 'four@example.com');
        $third = $import->run(false);

        self::assertSame(
            [[3, 0], [0, 3], [1, 3]],
            [
                [$first->getAdded(), $first->getAlreadyImported()],
                [$second->getAdded(), $second->getAlreadyImported()],
                [$third->getAdded(), $third->getAlreadyImported()],
            ]
        );
        $refs = LegacyJournal::importedRefs();
        sort($refs, SORT_STRING);
        self::assertSame(['201', '202', '203', '204'], $refs);
    }

    /**
     * A dry run writes nothing and reports, per source, the rows it would add and the rows already imported
     *
     * @return void
     */
    #[DbIsolation(true)]
    public function testADryRunWritesNothingAndCountsEachSource(): void
    {
        LegacyJournal::insert(301, 'Contact Us', 1, 'one@example.com');
        LegacyJournal::runCommand();
        LegacyJournal::insert(302, 'Newsletter', 1, 'two@example.com');
        LegacyJournal::insert(303, 'Newsletter', 1, 'three@example.com');
        $journalSize = LegacyJournal::journalSize();

        [$exitCode, $output] = LegacyJournal::runCommand(true);

        self::assertSame([0, $journalSize], [$exitCode, LegacyJournal::journalSize()]);
        foreach ([
            'Dry run: nothing is written.',
            '"Contact Us" (form contact): 0 to add, 1 already imported.',
            '"Newsletter" (form newsletter): 2 to add, 0 already imported.',
            'Total: 2 to add, 1 already imported, 0 skipped.',
        ] as $line) {
            self::assertStringContainsString($line, $output);
        }
    }

    /**
     * Map each imported record by its ref in the old journal, in the order of the refs
     *
     * @param callable(ConsentRecordInterface): array<mixed> $values
     * @return array<string, array<mixed>>
     */
    private function byRef(callable $values): array
    {
        $mapped = [];
        foreach (LegacyJournal::imported() as $record) {
            $mapped[(string)$record->getImportRef()] = $values($record);
        }
        ksort($mapped, SORT_STRING);

        return $mapped;
    }
}
