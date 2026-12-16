<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Storefront;

use Magento\Cms\Model\ResourceModel\Page as CmsPages;
use Magento\Framework\App\Area;
use Magento\Framework\App\Route\ConfigInterface as RouteConfig;
use Magento\Store\Model\Website;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;

/**
 * Whether something in the store already answers at an address the loyalty
 * page could have. The loyalty page's router runs after the standard, CMS and
 * URL rewrite routers, so whatever they find there is what shoppers get.
 */
class TakenAddresses
{
    public function __construct(
        private readonly CmsPages $cmsPages,
        private readonly UrlFinderInterface $urlFinder,
        private readonly RouteConfig $routes
    ) {
    }

    /**
     * Whether a module's route has the address's first part, or, in one of
     * the website's store views, an active CMS page or a URL rewrite has the
     * address itself.
     */
    public function has(Website $website, string $urlKey): bool
    {
        $frontName = explode('/', $urlKey)[0];
        if ($this->routes->getRouteByFrontName($frontName, Area::AREA_FRONTEND)) {
            return true;
        }

        foreach ($website->getStoreIds() as $storeId) {
            if ($this->cmsPages->checkIdentifier($urlKey, (int) $storeId)) {
                return true;
            }
            $rewrite = $this->urlFinder->findOneByData([
                UrlRewrite::REQUEST_PATH => $urlKey,
                UrlRewrite::STORE_ID => (int) $storeId,
            ]);
            if ($rewrite !== null) {
                return true;
            }
        }

        return false;
    }
}
