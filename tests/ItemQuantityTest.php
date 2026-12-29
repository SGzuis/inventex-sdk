<?php

declare(strict_types=1);

namespace Bootstech\InventexSdk\Tests;

use Bootstech\InventexSdk\Config;
use Bootstech\InventexSdk\Http\Connector;
use Bootstech\InventexSdk\Resources\InventoryBuilder;
use Bootstech\InventexSdk\Resources\Item;
use Bootstech\InventexSdk\Resources\ItemBuilder;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

/**
 * A API recusa decimal em texto: a quantidade sai sempre como número JSON,
 * mesmo quando o projeto passa string (assinatura antiga).
 */
class ItemQuantityTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function sentPayload(callable $send): array
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], json_encode(['success' => true, 'message' => 'ok', 'data' => []]))]));
        $stack->push(Middleware::history($history));

        $send(new Connector(new Config('https://app.inventex.test/api', 'token', null), new Client(['handler' => $stack])));

        return json_decode((string) $history[0]['request']->getBody(), true);
    }

    /**
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    public static function quantities(): array
    {
        return [
            'decimal' => [7.5, 7.5],
            'inteiro' => [10, 10],
            'decimal em texto' => ['7.5', 7.5],
            'inteiro em texto' => ['10', 10],
            'zero em texto' => ['0', 0],
            'vírgula segue para a API recusar' => ['7,5', '7,5'],
        ];
    }

    public function test_quantity_is_sent_as_a_json_number_in_every_call(): void
    {
        foreach (self::quantities() as $case => $values) {
            list($quantity, $expected) = $values;
            $raw = ['position' => 'A1', 'product' => 'P1', 'product_quantity' => $quantity];

            $batch = $this->sentPayload(static function (Connector $connector) use ($quantity, $raw) {
                (new ItemBuilder($connector, 'inv'))->item('A1', 'P1', null, $quantity)->addMany([$raw])->send();
            });
            $creation = $this->sentPayload(static function (Connector $connector) use ($quantity, $raw) {
                (new InventoryBuilder($connector))->item('A1', 'P1', $quantity)->addMany([$raw])->send();
            });
            $update = $this->sentPayload(static function (Connector $connector) use ($quantity) {
                (new Item($connector, 'inv', 'item'))->update('A1', 'P1', null, $quantity);
            });

            $this->assertSame([$expected, $expected], array_column($batch['items'], 'product_quantity'), $case);
            $this->assertSame([$expected, $expected], array_column($creation['items'], 'product_quantity'), $case);
            $this->assertSame($expected, $update['product_quantity'], $case);
        }
    }

    public function test_omitted_quantity_is_not_sent(): void
    {
        $payload = $this->sentPayload(static function (Connector $connector) {
            (new ItemBuilder($connector, 'inv'))->item('A1')->addMany([['position' => 'A2']])->send();
        });

        $this->assertSame([['position' => 'A1'], ['position' => 'A2']], $payload['items']);
    }
}
