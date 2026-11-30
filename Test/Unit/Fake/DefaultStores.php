<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsentImportScommerce\Model\Store\DefaultStoreOfWebsiteInterface;

/**
 * Default store views of the websites a test names; any other website has none
 */
class DefaultStores implements DefaultStoreOfWebsiteInterface
{
    /**
     * @param array<int, int> $storeIdsByWebsite
     */
    public function __construct(
        private readonly array $storeIdsByWebsite
    ) {
    }

    /**
     * @inheritDoc
     */
    public function storeIdOf(int $websiteId): ?int
    {
        return $this->storeIdsByWebsite[$websiteId] ?? null;
    }
}
