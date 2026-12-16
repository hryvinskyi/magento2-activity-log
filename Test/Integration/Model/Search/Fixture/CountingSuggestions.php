<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Test\Integration\Model\Search\Fixture;

use Hryvinskyi\ActivityLog\Api\Data\Search\SuggestionInterfaceFactory;
use Hryvinskyi\ActivityLog\Api\Search\SuggestionProviderInterface;

/**
 * A provider for tests that offers one value for one key and counts how often it is asked
 */
class CountingSuggestions implements SuggestionProviderInterface
{
    /**
     * @var int
     */
    public int $calls = 0;

    /**
     * @param SuggestionInterfaceFactory $suggestionFactory
     * @param string $value
     * @param string $key
     */
    public function __construct(
        private readonly SuggestionInterfaceFactory $suggestionFactory,
        private readonly string $value = 'counted',
        private readonly string $key = 'tagged'
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * @inheritDoc
     */
    public function suggestions(): array
    {
        $this->calls++;

        return [$this->suggestionFactory->create()->withValue($this->value)->withCount($this->calls)];
    }
}
