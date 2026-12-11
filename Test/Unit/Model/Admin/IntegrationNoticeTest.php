<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Admin;

use Loyaltylion\Core\Model\Admin\IntegrationNotice;
use Loyaltylion\Core\Model\IntegrationApproval;
use Magento\Framework\AuthorizationInterface;
use PHPUnit\Framework\TestCase;

class IntegrationNoticeTest extends TestCase
{
    public function testAfterAnUpgradeItSaysToActivateTheIntegrationAgainAndReconnect(): void
    {
        $notice = $this->notice('needs_reapproval');

        $this->assertTrue($notice->isDisplayed());
        $text = (string) $notice->getText();
        $this->assertStringContainsString('approve it again', $text);
        $this->assertStringContainsString('select Activate next to LoyaltyLion', $text);
        $this->assertStringContainsString('connect your store', $text);
    }

    public function testAnIntegrationNeverActivatedIsShownWithoutMentioningAnUpdate(): void
    {
        $notice = $this->notice('not_approved');

        $this->assertTrue($notice->isDisplayed());
        $this->assertStringNotContainsString('approve it again', (string) $notice->getText());
    }

    /**
     * @dataProvider statesWithoutNotice
     */
    public function testNothingIsShownUnlessThereIsAnIntegrationToActivate(string $state): void
    {
        $this->assertFalse($this->notice($state)->isDisplayed());
    }

    public static function statesWithoutNotice(): array
    {
        return [
            'approved' => ['approved'],
            // Nothing to activate until setup:upgrade registers it again.
            'missing' => ['missing'],
        ];
    }

    private function notice(string $state): IntegrationNotice
    {
        $approval = $this->createMock(IntegrationApproval::class);
        $approval->method('state')->willReturn($state);
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->with('Magento_Integration::integrations')->willReturn(true);

        return new IntegrationNotice($approval, $authorization);
    }
}
