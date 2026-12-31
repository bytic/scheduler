<?php

namespace Bytic\Scheduler\Tests\Pinger\Drivers\Traits;

use Bytic\Scheduler\Tests\AbstractTest;
use Bytic\Scheduler\Tests\Fixtures\Pinger\Drivers\GenericApiDriver;
use Http\Mock\Client;
use Nyholm\Psr7\Response;

/**
 * Class HasEndpointsTest
 * @package Bytic\Scheduler\Tests\Pinger\Drivers\Traits
 */
class HasEndpointsTest extends AbstractTest
{
    public function test_request_get()
    {
        $driver = $this->driver('{"data":{"id":2}}');
        $response = $driver->request('GET', '/api/users/2');

        self::assertIsArray($response);
        self::assertArrayHasKey('data', $response);

        $request = $driver->getClient()->getLastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://reqres.in/api/users/2', (string) $request->getUri());
    }

    public function test_request_post()
    {
        $driver = $this->driver('{"name":"John","job":"DEV"}');
        $response = $driver->request('POST', '/api/users', ["name" => "John", "job" => "DEV"]);

        self::assertIsArray($response);
        self::assertArrayHasKey('name', $response);
        self::assertSame('John', $response['name']);
    }

    /**
     * The API answers without the network, so that the tests do not depend on a public service.
     */
    private function driver(string $answer): GenericApiDriver
    {
        $client = new Client();
        $client->addResponse(new Response(200, ['Content-Type' => 'application/json'], $answer));
        $driver = new GenericApiDriver();
        $driver->setClient($client);

        return $driver;
    }
}
