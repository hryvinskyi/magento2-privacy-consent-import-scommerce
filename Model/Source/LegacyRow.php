<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Model\Source;

/**
 * One row of the Scommerce consent journal, with the address of the customer it names when that customer exists
 */
class LegacyRow
{
    /**
     * @param int $consentId The row's key in the old journal
     * @param int|null $customerId Customer id the row names, whether or not that customer still exists
     * @param string|null $customerEmail Address of that customer, or null when there is no such customer
     * @param string $guestEmail Address the row kept; may be blank for a customer's row
     * @param int $websiteId
     * @param string $source How the old module named the form
     * @param string|null $remoteIp Address of the client as the old journal stored it
     * @param string $createdAt UTC Y-m-d H:i:s
     */
    public function __construct(
        private readonly int $consentId,
        private readonly ?int $customerId,
        private readonly ?string $customerEmail,
        private readonly string $guestEmail,
        private readonly int $websiteId,
        private readonly string $source,
        private readonly ?string $remoteIp,
        private readonly string $createdAt
    ) {
    }

    /**
     * Get the row's key in the old journal
     *
     * @return int
     */
    public function getConsentId(): int
    {
        return $this->consentId;
    }

    /**
     * Get the customer id the row names, whether or not that customer still exists
     *
     * @return int|null
     */
    public function getCustomerId(): ?int
    {
        return $this->customerId;
    }

    /**
     * Get the address of the customer the row names, or null when there is no such customer
     *
     * @return string|null
     */
    public function getCustomerEmail(): ?string
    {
        return $this->customerEmail;
    }

    /**
     * Get the address the row kept
     *
     * @return string
     */
    public function getGuestEmail(): string
    {
        return $this->guestEmail;
    }

    /**
     * Get the website the row was written in
     *
     * @return int
     */
    public function getWebsiteId(): int
    {
        return $this->websiteId;
    }

    /**
     * Get how the old module named the form
     *
     * @return string
     */
    public function getSource(): string
    {
        return $this->source;
    }

    /**
     * Get the client's address as the old journal stored it
     *
     * @return string|null
     */
    public function getRemoteIp(): ?string
    {
        return $this->remoteIp;
    }

    /**
     * Get the moment the old journal stored the row, UTC Y-m-d H:i:s
     *
     * @return string
     */
    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }
}
