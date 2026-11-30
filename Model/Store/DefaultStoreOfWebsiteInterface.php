<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Model\Store;

/**
 * Finds the store view an imported record of a website is stored under
 */
interface DefaultStoreOfWebsiteInterface
{
    /**
     * Get the default store view of a website
     *
     * @param int $websiteId
     * @return int|null Store view id, or null when the website no longer exists
     */
    public function storeIdOf(int $websiteId): ?int;
}
