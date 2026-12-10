<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ActivityLog\Model\Origin;

use Hryvinskyi\ActivityLog\Api\Data\OriginInterface;
use Hryvinskyi\ActivityLog\Api\Data\OriginInterfaceFactory;
use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\HTTP\PhpEnvironment\Request;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Store, visitor's address and user agent of the current request; outside HTTP only the store is known
 *
 * The address is the one the store's client-address reader answers, so a store behind a proxy records the address
 * the proxy sets, not one the visitor wrote into a forwarding header.
 */
class RequestOriginResolver implements OriginResolverInterface
{
    /**
     * @param StoreManagerInterface $storeManager
     * @param ClientAddressInterface $clientAddress
     * @param RequestInterface $request
     * @param OriginInterfaceFactory $originFactory
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly ClientAddressInterface $clientAddress,
        private readonly RequestInterface $request,
        private readonly OriginInterfaceFactory $originFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function current(): OriginInterface
    {
        return $this->originFactory->create([
            'storeId' => $this->storeId(),
            'ip' => $this->ip(),
            'userAgent' => $this->userAgent(),
        ]);
    }

    /**
     * Current store id, or null before the store is resolved
     *
     * @return int|null
     */
    private function storeId(): ?int
    {
        try {
            return (int) $this->storeManager->getStore()->getId();
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    /**
     * The visitor's address, cut to what the journal stores; null when it is not known
     *
     * @return string|null
     */
    private function ip(): ?string
    {
        $ip = $this->clientAddress->current();

        return $ip !== '' ? substr($ip, 0, OriginInterface::IP_MAX_LENGTH) : null;
    }

    /**
     * User agent, cut to what the journal stores
     *
     * @return string|null
     */
    private function userAgent(): ?string
    {
        if (!$this->request instanceof Request) {
            return null;
        }

        $userAgent = (string) $this->request->getHeader('User-Agent');

        return $userAgent !== ''
            ? mb_substr($userAgent, 0, OriginInterface::USER_AGENT_MAX_LENGTH)
            : null;
    }
}
