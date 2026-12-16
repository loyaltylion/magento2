<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Api\Data;

/**
 * A website's loyalty page as the module serves it, and whether shoppers get it.
 */
interface LoyaltyPageInterface
{
    /** Shoppers get the page at its address */
    public const STATUS_ON = 'on';

    /** The page is turned off for the website */
    public const STATUS_OFF = 'off';

    /** A CMS page, a URL rewrite or a route has the address, and shoppers get that instead */
    public const STATUS_ADDRESS_TAKEN = 'address_taken';

    /** A file under app/etc sets the page, so the change asked for did not take */
    public const STATUS_LOCKED = 'locked';

    /**
     * Whether the page is turned on for the website.
     *
     * @return bool
     */
    public function getEnabled(): bool;

    /**
     * What comes after the store's address, such as loyalty.
     *
     * @return string
     */
    public function getUrlKey(): string;

    /**
     * The page's address in the website's default store view.
     *
     * @return string
     */
    public function getUrl(): string;

    /**
     * One of on, off, address_taken or locked.
     *
     * @return string
     */
    public function getStatus(): string;
}
