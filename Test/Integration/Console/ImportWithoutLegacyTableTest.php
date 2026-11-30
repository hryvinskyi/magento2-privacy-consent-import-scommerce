<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Test\Integration\Console;

use Hryvinskyi\PrivacyConsentImportScommerce\Test\Integration\Fixture\LegacyJournal;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The import on a database that holds no old Scommerce consent journal
 *
 * The table this module declares is moved aside before the class runs and put back after it, outside the
 * transaction each test runs in, because DDL commits.
 */
class ImportWithoutLegacyTableTest extends TestCase
{
    /**
     * @return void
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        LegacyJournal::hide();
    }

    /**
     * @return void
     */
    public static function tearDownAfterClass(): void
    {
        LegacyJournal::restore();
        parent::tearDownAfterClass();
    }

    /**
     * The command says the table is missing and succeeds, rather than failing on the missing table
     *
     * @return void
     */
    #[DbIsolation(true)]
    public function testAMissingTableIsReportedAndTheRunSucceeds(): void
    {
        self::assertFalse(LegacyJournal::exists(), 'The database holds no old journal table');

        [$exitCode, $output] = LegacyJournal::runCommand();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString(
            'The table scommerce_gdpr_consent does not exist. Nothing to import.',
            $output
        );
    }
}
