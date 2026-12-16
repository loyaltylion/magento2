<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Test\Unit\Model\Api;

use GuzzleHttp\ClientFactory;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response as HttpResponse;
use Loyaltylion\Core\Model\Api\Client;
use Loyaltylion\Core\Model\Connection;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\Code\Generator\Io;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Module\PackageInfo;
use Magento\Framework\TestFramework\Unit\Autoloader\FactoryGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\GeneratedClassesAutoloader;
use PHPUnit\Framework\TestCase;

class ClientTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        // Magento generates ClientFactory in a store. Nothing does where the tests run without one, as in CI.
        if (!class_exists(ClientFactory::class)) {
            $generated = sys_get_temp_dir() . '/loyaltylion-generated-' . getmypid();
            (new GeneratedClassesAutoloader([new FactoryGenerator()], new Io(new File(), $generated)))
                ->load(ClientFactory::class);
        }
    }

    public function testACallNamesTheWebsiteItIsSentFor(): void
    {
        $this->assertSame(['2'], $this->headersSent(2)[Client::WEBSITE_HEADER] ?? null);
    }

    public function testACallForTheCurrentRequestsWebsiteNamesNone(): void
    {
        $this->assertArrayNotHasKey(Client::WEBSITE_HEADER, $this->headersSent(null));
    }

    private function headersSent(?int $websiteId): array
    {
        $sent = [];
        $http = $this->createMock(ClientInterface::class);
        $http->method('request')->willReturnCallback(
            function (string $method, string $uri, array $options) use (&$sent) {
                $sent = array_map(static fn ($value) => (array) $value, $options['headers']);

                return new HttpResponse(200, [], '{}');
            }
        );
        $factory = $this->createMock(ClientFactory::class);
        $factory->method('create')->willReturn($http);

        $client = new Client(
            $factory,
            $this->createMock(ProductMetadataInterface::class),
            $this->createMock(PackageInfo::class)
        );
        $client->send(
            new Connection(15, 'token', 'pat_key', 'secret', 'api', 'sdk', 'static', 'platform', websiteId: $websiteId),
            'POST',
            '/heartbeat',
            []
        );

        return $sent;
    }
}
