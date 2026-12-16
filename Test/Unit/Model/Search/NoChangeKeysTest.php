<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Test\Unit\Model\Search;

use Hryvinskyi\ActivityLog\Model\Search\NoChangeKeys;
use PHPUnit\Framework\TestCase;

class NoChangeKeysTest extends TestCase
{
    public function testKeepsEachKeyOnceInTheOrderModulesListThem(): void
    {
        $keys = new NoChangeKeys(['request' => 'request', 'zz_nochange' => 'zz_nochange', 'again' => 'request']);

        self::assertSame(['request', 'zz_nochange'], $keys->keys());
    }

    public function testAnItemThatIsNotASearchKeyFailsAtConstructionNamingTheItem(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"zz_broken"');

        new NoChangeKeys(['request' => 'request', 'zz_broken' => 'Not A Key']);
    }
}
