<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Model\Store;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The default store view of a website's default store group, as the store manager knows them
 */
class DefaultStoreOfWebsite implements DefaultStoreOfWebsiteInterface
{
    /**
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @inheritDoc
     */
    public function storeIdOf(int $websiteId): ?int
    {
        try {
            $website = $this->storeManager->getWebsite($websiteId);

            return (int)$this->storeManager->getGroup((string)$website->getDefaultGroupId())->getDefaultStoreId();
        } catch (NoSuchEntityException) {
            return null;
        }
    }
}
