<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PrivacyConsentImportScommerce\Test\Unit\Model;

use Hryvinskyi\PrivacyConsentApi\Api\Data\ConsentAction;
use Hryvinskyi\PrivacyConsentApi\Api\Data\ImportedRecordInterface;
use Hryvinskyi\PrivacyConsentImportScommerce\Model\RecordConverter;
use Hryvinskyi\PrivacyConsentImportScommerce\Model\Source\LegacyRow;
use Hryvinskyi\PrivacyConsentImportScommerce\Test\Unit\Fake\DefaultStores;
use Hryvinskyi\PrivacyConsentImportScommerce\Test\Unit\Fake\ImportedRecords;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Turning one row of the old consent journal into the record the journal imports
 */
class RecordConverterTest extends TestCase
{
    /**
     * A row of a mapped source is a consent given through that source's form, stored under the form's code, in the
     * default store view of its website, at the moment the old journal stored (read in UTC), with the address as
     * the old journal stored it, keyed by its id
     *
     * @return void
     */
    public function testARowOfAMappedSourceIsAConsentGivenThroughItsForm(): void
    {
        $record = $this->converter()->convert(
            $this->row(42, 'Newsletter', null, null, 'guest@example.com', 2, '203.0.113.77')
        );

        self::assertNotNull($record);
        self::assertSame(
            [
                'source' => 'scommerce',
                'ref' => '42',
                'action' => ConsentAction::Given,
                'consent' => 'newsletter',
                'form' => 'newsletter',
                'store' => 5,
                'created' => '2023-04-05T06:07:08+00:00',
                'customer' => null,
                'email' => 'guest@example.com',
                'address' => '203.0.113.77',
                'unverified' => false,
            ],
            $this->values($record)
        );
    }

    /**
     * A source on the list of sources that prove no consent is imported marked unverified
     *
     * @return void
     */
    public function testARowOfASourceThatProvesNoConsentIsMarkedUnverified(): void
    {
        $record = $this->converter()->convert($this->row(7, 'Order', null, null, 'buyer@example.com', 2, null));

        self::assertNotNull($record);
        self::assertSame(['checkout', true], [$record->getFormCode(), $record->isUnverified()]);
    }

    /**
     * A row whose source has no form is not converted
     *
     * @return void
     */
    public function testARowOfAnUnknownSourceIsNotConverted(): void
    {
        self::assertNull(
            $this->converter()->convert($this->row(8, 'Phone', null, null, 'caller@example.com', 2, null))
        );
    }

    /**
     * The record names the customer only while the customer exists, and the customer's address only when the old
     * journal kept no address of its own
     *
     * @param int|null $customerId Customer id the old row names
     * @param string|null $customerEmail Address of that customer, null when the customer is gone
     * @param string $guestEmail Address the old row kept
     * @param array{int|null, string|null} $expected Customer id and address of the record
     * @return void
     */
    #[DataProvider('subjects')]
    public function testTheSubjectIsTheExistingCustomerAndTheAddressTheRowKeptFirst(
        ?int $customerId,
        ?string $customerEmail,
        string $guestEmail,
        array $expected
    ): void {
        $record = $this->converter()->convert(
            $this->row(9, 'Registration', $customerId, $customerEmail, $guestEmail, 2, null)
        );

        self::assertNotNull($record);
        self::assertSame($expected, [$record->getCustomerId(), $record->getEmail()]);
    }

    /**
     * @return array<string, array{int|null, string|null, string, array{int|null, string|null}}>
     */
    public static function subjects(): array
    {
        return [
            'a blank address of an existing customer reads as the customer\'s' => [
                12, 'jane@example.com', '   ', [12, 'jane@example.com'],
            ],
            'an address the row kept wins over the customer\'s' => [
                12, 'jane@example.com', 'kept@example.com', [12, 'kept@example.com'],
            ],
            'a customer who is gone is not named, and the address the row kept stays' => [
                12, null, 'kept@example.com', [null, 'kept@example.com'],
            ],
        ];
    }

    /**
     * Build the converter with a minimal map: one source per branch
     *
     * @return RecordConverter
     */
    private function converter(): RecordConverter
    {
        // A moment given without its zone would be read in a zone other than UTC, so a lost zone shows.
        $dates = $this->createStub(\DateTimeImmutableFactory::class);
        $dates->method('create')->willReturnCallback(
            static fn (array $data): \DateTimeImmutable => new \DateTimeImmutable(
                is_string($data['datetime'] ?? null) ? $data['datetime'] : 'invalid',
                new \DateTimeZone('Europe/Kyiv')
            )
        );

        return new RecordConverter(
            new ImportedRecords(),
            new DefaultStores([2 => 5]),
            $dates,
            ['Newsletter' => 'newsletter', 'Order' => 'checkout', 'Registration' => 'registration'],
            ['Order' => true]
        );
    }

    /**
     * Build a row of the old journal stored on 2023-04-05 06:07:08
     *
     * @param int $consentId
     * @param string $source
     * @param int|null $customerId
     * @param string|null $customerEmail
     * @param string $guestEmail
     * @param int $websiteId
     * @param string|null $remoteIp
     * @return LegacyRow
     */
    private function row(
        int $consentId,
        string $source,
        ?int $customerId,
        ?string $customerEmail,
        string $guestEmail,
        int $websiteId,
        ?string $remoteIp
    ): LegacyRow {
        return new LegacyRow(
            $consentId,
            $customerId,
            $customerEmail,
            $guestEmail,
            $websiteId,
            $source,
            $remoteIp,
            '2023-04-05 06:07:08'
        );
    }

    /**
     * Get every value of a record
     *
     * @param ImportedRecordInterface $record
     * @return array<string, mixed>
     */
    private function values(ImportedRecordInterface $record): array
    {
        return [
            'source' => $record->getImportSource(),
            'ref' => $record->getImportRef(),
            'action' => $record->getAction(),
            'consent' => $record->getConsentCode(),
            'form' => $record->getFormCode(),
            'store' => $record->getStoreId(),
            'created' => $record->getCreatedAt()->format(DATE_ATOM),
            'customer' => $record->getCustomerId(),
            'email' => $record->getEmail(),
            'address' => $record->getClientAddress(),
            'unverified' => $record->isUnverified(),
        ];
    }
}
