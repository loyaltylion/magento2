<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Model\Admin;

use Loyaltylion\Core\Model\IntegrationApproval;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Notification\MessageInterface;

/**
 * Tells an admin who may activate integrations that LoyaltyLion can't call the
 * store until its integration is approved, and how to approve it. It shows
 * after an install, and after an upgrade that changes the permissions the
 * integration asks for, until someone approves it.
 */
class IntegrationNotice implements MessageInterface
{
    private ?string $state = null;

    public function __construct(
        private readonly IntegrationApproval $approval,
        private readonly AuthorizationInterface $authorization
    ) {
    }

    public function getIdentity()
    {
        return 'loyaltylion_integration_not_approved';
    }

    public function isDisplayed()
    {
        return $this->authorization->isAllowed('Magento_Integration::integrations')
            && in_array($this->state(), ['needs_reapproval', 'not_approved'], true);
    }

    public function getText()
    {
        $text = [__(
            'LoyaltyLion can\'t reach your store, so it can\'t create reward codes or update members\' tier discounts.'
        )];
        if ($this->state() === 'needs_reapproval') {
            $text[] = __(
                'An update to the LoyaltyLion module changed what its integration may access, and Magento needs '
                . 'you to approve it again.'
            );
        }
        $text[] = __(
            'Go to System > Extensions > Integrations, select Activate next to LoyaltyLion and allow access. Then '
            . 'connect your store in the LoyaltyLion window that opens.'
        );

        return implode(' ', array_map('strval', $text));
    }

    public function getSeverity()
    {
        return self::SEVERITY_MAJOR;
    }

    /**
     * Read once a request: Magento asks whether to show the notice on every
     * admin page.
     */
    private function state(): string
    {
        return $this->state ??= $this->approval->state();
    }
}
