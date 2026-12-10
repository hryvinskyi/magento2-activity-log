<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Test\Unit\Model\Origin;

use Hryvinskyi\ActivityLog\Api\Data\OriginInterface;
use Hryvinskyi\ActivityLog\Api\Data\OriginInterfaceFactory;
use Hryvinskyi\ActivityLog\Model\Data\Origin;
use Hryvinskyi\ActivityLog\Model\Origin\RequestOriginResolver;
use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An activity's address is the visitor's address the store's client-address reader answers, cut to what the journal
 * stores; a request whose address is not known has none
 */
class RequestOriginResolverTest extends TestCase
{
    /**
     * @param string $clientAddress
     * @param string|null $expected
     * @return void
     */
    #[DataProvider('addresses')]
    public function testTheAddressIsTheOneTheClientAddressReaderAnswers(string $clientAddress, ?string $expected): void
    {
        self::assertSame($expected, $this->resolver($clientAddress)->current()->getIp());
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function addresses(): array
    {
        return [
            'known' => ['203.0.113.77', '203.0.113.77'],
            'longer than the journal stores' => [
                str_repeat('a', OriginInterface::IP_MAX_LENGTH + 5),
                str_repeat('a', OriginInterface::IP_MAX_LENGTH),
            ],
            'not known' => ['', null],
        ];
    }

    /**
     * The resolver of a request outside HTTP, whose visitor's address is the one given
     *
     * @param string $clientAddress
     * @return RequestOriginResolver
     */
    private function resolver(string $clientAddress): RequestOriginResolver
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);
        $address = $this->createStub(ClientAddressInterface::class);
        $address->method('current')->willReturn($clientAddress);

        return new RequestOriginResolver(
            $stores,
            $address,
            $this->createStub(RequestInterface::class),
            $this->factory()
        );
    }

    /**
     * Stands in for the generated factory
     *
     * @return OriginInterfaceFactory
     */
    private function factory(): OriginInterfaceFactory
    {
        $factory = $this->createStub(OriginInterfaceFactory::class);
        $factory->method('create')->willReturnCallback(
            static function (array $data): OriginInterface {
                self::assertIsInt($data['storeId']);
                $ip = $data['ip'];
                if ($ip !== null) {
                    self::assertIsString($ip);
                }

                return new Origin($data['storeId'], $ip);
            }
        );

        return $factory;
    }
}
