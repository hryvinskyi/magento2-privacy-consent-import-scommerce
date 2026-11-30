<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Test\Integration\Setup;

use Hryvinskyi\PrivacyConsentImportScommerce\Test\Integration\Fixture\LegacyJournal;
use PHPUnit\Framework\TestCase;

/**
 * The old Scommerce consent journal on an installation without the Scommerce module
 */
class LegacyJournalTableTest extends TestCase
{
    /**
     * The table stays while this module is enabled, so disabling the old module before the import keeps the journal
     * the import reads; this installation has no Scommerce module, so only this module's declaration keeps it
     *
     * @return void
     */
    public function testTheOldJournalOutlivesTheModuleThatWroteIt(): void
    {
        self::assertTrue(LegacyJournal::exists());
    }
}
