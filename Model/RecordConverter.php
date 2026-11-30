<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Model;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ImportedRecordInterface;
use Hryvinskyi\PrivacyConsentApi\Api\ImportedRecordFactoryInterface;
use Hryvinskyi\PrivacyConsentImportScommerce\Model\Store\DefaultStoreOfWebsiteInterface;
use Hryvinskyi\PrivacyConsentImportScommerce\Model\Source\LegacyRow;

/**
 * Turns a row of the Scommerce consent journal into the record the journal imports
 *
 * The old module kept one consent per form, so a row becomes a consent given through the form its source maps to,
 * stored under that form's code; a source with no form is not converted. A source listed as unverified is one the
 * old journal wrote a row for without showing a box, so its records are marked as claiming a consent without proof.
 * The record names the customer only while the customer exists, and takes the customer's address only when the row
 * kept no address of its own. The address of the client is passed on as stored: the journal decides how much of it
 * a store view keeps.
 */
class RecordConverter
{
    /**
     * Name the journal stores the old journal's records under
     */
    public const IMPORT_SOURCE = 'scommerce';

    /**
     * @param ImportedRecordFactoryInterface $records
     * @param DefaultStoreOfWebsiteInterface $stores
     * @param \DateTimeImmutableFactory $dates
     * @param array<string,string> $formCodes Form code by source
     * @param array<string,bool> $unverifiedSources Sources whose rows prove no consent
     */
    public function __construct(
        private readonly ImportedRecordFactoryInterface $records,
        private readonly DefaultStoreOfWebsiteInterface $stores,
        private readonly \DateTimeImmutableFactory $dates,
        private readonly array $formCodes = [],
        private readonly array $unverifiedSources = []
    ) {
    }

    /**
     * Convert one row
     *
     * @param LegacyRow $row
     * @return ImportedRecordInterface|null Null for a row whose source maps to no form
     * @throws \InvalidArgumentException When a value does not fit the journal
     */
    public function convert(LegacyRow $row): ?ImportedRecordInterface
    {
        $formCode = $this->formCodes[$row->getSource()] ?? null;
        if ($formCode === null) {
            return null;
        }
        $customerExists = $row->getCustomerEmail() !== null;
        $guestEmail = trim($row->getGuestEmail());

        return $this->records->create(
            self::IMPORT_SOURCE,
            (string)$row->getConsentId(),
            ConsentAction::Given,
            $formCode,
            $formCode,
            $this->stores->storeIdOf($row->getWebsiteId()),
            $this->dates->create(['datetime' => $row->getCreatedAt() . ' +00:00']),
            $customerExists ? $row->getCustomerId() : null,
            $guestEmail === '' && $customerExists ? $row->getCustomerEmail() : $guestEmail,
            $row->getRemoteIp(),
            $this->unverifiedSources[$row->getSource()] ?? false
        );
    }
}
