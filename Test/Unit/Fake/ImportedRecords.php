<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Test\Unit\Fake;

use Hryvinskyi\PrivacyConsent\Model\Data\ImportedRecord;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ImportedRecordInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ImportedRecordFactoryInterface;

/**
 * Builds the journal's own imported record, as the container does, without the container
 */
class ImportedRecords implements ImportedRecordFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function create(
        string $importSource,
        string $importRef,
        ConsentAction $action,
        string $consentCode,
        string $formCode,
        ?int $storeId,
        \DateTimeImmutable $createdAt,
        ?int $customerId,
        ?string $email,
        ?string $clientAddress,
        bool $unverified
    ): ImportedRecordInterface {
        return new ImportedRecord(
            $importSource,
            $importRef,
            $action,
            $consentCode,
            $formCode,
            $storeId,
            $createdAt,
            $customerId,
            $email,
            $clientAddress,
            $unverified
        );
    }
}
