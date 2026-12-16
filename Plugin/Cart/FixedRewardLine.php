<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Plugin\Cart;

use Loyaltylion\Core\Model\Reward\FreeProduct;
use Magento\Checkout\Block\Cart\Item\Renderer;
use Magento\Checkout\Block\Cart\Item\Renderer\Actions;
use Magento\Checkout\Block\Cart\Item\Renderer\Actions\Remove;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Draws a claimed free product's row on the cart page with nothing to change
 * but its removal: its quantity stays at one whatever is entered, it has no
 * options to edit, and moving it to the wish list would drop the claim.
 */
class FixedRewardLine
{
    public function __construct(private readonly FreeProduct $freeProduct)
    {
    }

    /**
     * Only the theme's own remove action, of the actions the row would show.
     */
    public function aroundGetActions(Renderer $subject, callable $proceed, AbstractItem $item)
    {
        if (!$this->isRewardLine($item)) {
            return $proceed($item);
        }

        $actions = $subject->getChildBlock('actions');
        if (!$actions instanceof Actions) {
            return '';
        }

        $layout = $actions->getLayout();
        $html = '';
        foreach ($actions->getChildNames() as $child) {
            $block = $layout->getBlock($child);
            if ($block instanceof Remove) {
                $block->setItem($item);
                $html .= $layout->renderElement($child, false);
            }
        }

        return $html;
    }

    /**
     * The row without its quantity field, which Luma's and Hyvä's templates
     * both name `cart[<item id>][qty]`. Hyvä's label around the field shows
     * nothing else, and Hyvä shows no quantity of one as text, so it goes
     * whole, leaving an empty element that keeps the row's remove button at
     * the end of its row. Luma's cell sits under its Qty heading, so there the
     * quantity stays as text. Updating the cart leaves a line the form doesn't
     * send as it is.
     */
    public function afterToHtml(Renderer $subject, $html)
    {
        $item = $subject->getItem();
        if (!$this->isRewardLine($item)) {
            return $html;
        }

        $html = (string) $html;
        $name = 'name="cart\\[' . preg_quote((string) $item->getId(), '/') . '\\]\\[qty\\]"';
        $hyvaLabel = '/<label\\b(?![^>]*\\bfor=)[^>]*\\bclass="control qty\\b[^"]*"[^>]*>'
            . '(?:(?!<\\/label>).)*' . $name . '(?:(?!<\\/label>).)*<\\/label>/s';
        $placeholder = '<span class="loyaltylion-reward-qty" aria-hidden="true"></span>';
        $withoutLabel = preg_replace($hyvaLabel, $placeholder, $html, 1, $count);
        if ($withoutLabel !== null && $count > 0) {
            return $withoutLabel;
        }

        $field = '/<input\\b[^>]*\\b' . $name . '[^>]*>/';
        $quantity = '<span class="loyaltylion-reward-qty">' . (int) $item->getQty() . '</span>';

        return preg_replace($field, $quantity, $html, 1) ?? $html;
    }

    private function isRewardLine($item): bool
    {
        return $item instanceof Item && $this->freeProduct->isLine($item);
    }
}
