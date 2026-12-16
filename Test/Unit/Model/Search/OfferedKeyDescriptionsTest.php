<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Test\Unit\Model\Search;

use Hryvinskyi\ActivityLog\Api\Search\SearchKeyDescriptionInterface;
use Hryvinskyi\ActivityLog\Model\Search\KeyDescription\KeyDescription;
use Hryvinskyi\ActivityLog\Model\Search\KeyDescriptionPool;
use Hryvinskyi\ActivityLog\Model\Search\OfferedKeyDescriptions;
use Magento\Framework\AuthorizationInterface;
use PHPUnit\Framework\TestCase;

/**
 * The keys an admin is offered leave out a key whose permission the admin lacks, and ask about no other key
 */
class OfferedKeyDescriptionsTest extends TestCase
{
    public function testAKeyIsOfferedUnlessItRequiresAPermissionTheAdminLacks(): void
    {
        $plain = $this->createStub(SearchKeyDescriptionInterface::class);
        $plain->method('getKey')->willReturn('plain');
        $plain->method('getSortOrder')->willReturn(20);
        $pool = new KeyDescriptionPool([
            'open' => new KeyDescription('open', 'Open', '', sortOrder: 10),
            'plain' => $plain,
            'allowed' => new KeyDescription('allowed', 'Allowed', '', sortOrder: 30, aclResource: 'Acme::allowed'),
            'denied' => new KeyDescription('denied', 'Denied', '', sortOrder: 40, aclResource: 'Acme::denied'),
        ]);
        $offered = new OfferedKeyDescriptions($pool, $this->onlyAllowing('Acme::allowed'));

        self::assertSame(
            ['open', 'plain', 'allowed'],
            array_map(static fn (SearchKeyDescriptionInterface $key): string => $key->getKey(), $offered->all()),
            'A key that names no permission is offered even to a role allowed nothing else'
        );
    }

    /**
     * An authorization that allows one resource and refuses every other, the empty name included
     *
     * @param string $resource
     * @return AuthorizationInterface
     */
    private function onlyAllowing(string $resource): AuthorizationInterface
    {
        return new class ($resource) implements AuthorizationInterface {
            /**
             * @param string $allowed
             */
            public function __construct(private readonly string $allowed)
            {
            }

            /**
             * @inheritDoc
             */
            public function isAllowed($resource, $privilege = null)
            {
                return $resource === $this->allowed;
            }
        };
    }
}
