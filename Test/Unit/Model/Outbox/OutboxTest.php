<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Outbox;

use Loyaltylion\Core\Model\Outbox\Outbox;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class OutboxTest extends TestCase
{
    /** @var AdapterInterface&MockObject */
    private $db;

    private Outbox $outbox;

    protected function setUp(): void
    {
        $this->db = $this->createMock(AdapterInterface::class);
        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($this->db);
        $resource->method('getTableName')->willReturnArgument(0);

        $this->outbox = new Outbox($resource);
    }

    public function testASentRowIsForgottenOnlyIfTheEntityHasNotChangedSince(): void
    {
        $this->db->expects($this->once())->method('delete')
            ->with('loyaltylion_outbox', ['id = ?' => 9, 'version = ?' => 3]);

        $this->outbox->sent(['id' => 9, 'version' => 3]);
    }

    public function testARefusalOfAnOlderStateLeavesARowTheEntityChangedSince(): void
    {
        $this->db->expects($this->once())->method('update')
            ->with('loyaltylion_outbox', $this->anything(), ['id = ?' => 9, 'version = ?' => 3]);

        $this->outbox->park(['id' => 9, 'version' => 3], '422 refused');
    }

    public function testParkedRowsOfOneWebsiteAreQueuedAgainAsNew(): void
    {
        $this->db->expects($this->once())->method('update')
            ->with(
                'loyaltylion_outbox',
                $this->callback(static fn (array $set) => $set['state'] === 'waiting' && $set['attempts'] === 0),
                ['state = ?' => 'parked', 'website_id = ?' => 2]
            )
            ->willReturn(5);

        $this->assertSame(5, $this->outbox->retryParked(2));
    }

    public function testRowsRefusedForTheirOwnOrderOrCustomerCanBeLeftParked(): void
    {
        $this->db->method('quoteInto')->willReturnCallback(
            static fn (string $text, string $value) => str_replace('?', "'" . $value . "'", $text)
        );

        $this->db->expects($this->once())->method('update')
            ->with('loyaltylion_outbox', $this->anything(), [
                'state = ?' => 'parked',
                'website_id = ?' => 2,
                "COALESCE(last_error, '') NOT LIKE '404 %'",
                "COALESCE(last_error, '') NOT LIKE '422 %'",
            ]);

        $this->outbox->retryParked(2, verdictsToo: false);
    }

    public function testBulkRowsAreSentAfterEveryOtherRowOfTheWebsite(): void
    {
        $select = $this->createMock(Select::class);
        foreach (['from', 'where', 'limit'] as $method) {
            $select->method($method)->willReturnSelf();
        }
        $this->db->method('select')->willReturn($select);
        $this->db->method('fetchAll')->willReturn([]);

        $select->expects($this->once())->method('order')->with(['bulk ASC', 'available_at ASC'])->willReturnSelf();

        $this->outbox->due(1, 200);
    }

    public function testARowAddedWithoutBulkStopsWaitingBehindOthersAndOneAddedWithBulkKeepsItsPlace(): void
    {
        $added = [];
        $this->db->method('quote')->willReturnArgument(0);
        $this->db->method('insertOnDuplicate')->willReturnCallback(
            static function ($table, array $row, array $update) use (&$added) {
                $added[] = [$row['bulk'], (string) $update['bulk']];

                return 1;
            }
        );

        $this->outbox->add(Outbox::CUSTOMER, 7, 1);
        $this->outbox->add(Outbox::CUSTOMER, 7, 1, null, true);

        // A merged row takes the lower of its own value and the one added, so normal (0) wins over bulk (1).
        $this->assertSame([[0, 'LEAST(bulk, VALUES(bulk))'], [1, 'LEAST(bulk, VALUES(bulk))']], $added);
    }

    /**
     * @dataProvider latestHolds
     */
    public function testAWebsiteIsRefusedWhileItsLatestHoldIsARefusal(string $reason, bool $refused): void
    {
        $select = $this->createMock(Select::class);
        foreach (['from', 'where', 'order', 'limit'] as $method) {
            $select->method($method)->willReturnSelf();
        }
        $this->db->method('select')->willReturn($select);
        $this->db->method('fetchOne')->with($select)->willReturn($reason);

        $this->assertSame($refused, $this->outbox->isRefused(1));
    }

    public static function latestHolds(): array
    {
        return [
            'site id refused' => ['403 This API key cannot write to that site', true],
            'program not launched' => ['The loyalty program has not launched', false],
        ];
    }
}
