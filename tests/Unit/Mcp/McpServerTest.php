<?php

declare(strict_types=1);

namespace OCA\DonationReceipts\Tests\Unit\Mcp;

use OCA\DonationReceipts\Mcp\McpServer;
use OCA\DonationReceipts\Mcp\McpToolException;
use OCA\DonationReceipts\Mcp\McpTools;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class McpServerTest extends TestCase {
    private McpTools&MockObject $tools;
    private McpServer $server;

    protected function setUp(): void {
        $this->tools = $this->createMock(McpTools::class);
        $this->tools->method('definitions')->willReturn([['name' => 'search_sponsors', 'inputSchema' => ['type' => 'object']]]);
        $this->tools->method('has')->willReturnCallback(static fn (string $name) => $name === 'search_sponsors');
        $this->server = new McpServer($this->tools, '0.22.0');
    }

    /**
     * @param array<string, mixed> $message
     * @param array<string, string> $headers
     */
    private function send(array $message, array $headers = []): array {
        $lower = array_change_key_case($headers);
        $reply = $this->server->handle(json_encode($message), static fn (string $n) => $lower[strtolower($n)] ?? '', 'kasse');
        return [$reply->status, $reply->body];
    }

    private static function modern(string $method, array $params = []): array {
        return ['jsonrpc' => '2.0', 'id' => 7, 'method' => $method, 'params' => $params + ['_meta' => [
            'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
            'io.modelcontextprotocol/clientCapabilities' => [],
        ]]];
    }

    public function testLegacyInitializeEchoesKnownVersion(): void {
        [$status, $body] = $this->send(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => [
            'protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 'x', 'version' => '1'],
        ]]);
        $this->assertSame(200, $status);
        $this->assertSame('2025-06-18', $body['result']['protocolVersion']);
        $this->assertSame('donationreceipts', $body['result']['serverInfo']['name']);
        $this->assertArrayHasKey('tools', $body['result']['capabilities']);
    }

    public function testLegacyInitializeWithUnknownVersionGetsNewestLegacy(): void {
        [, $body] = $this->send(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2099-01-01']]);
        $this->assertSame('2025-11-25', $body['result']['protocolVersion']);
    }

    public function testNotificationIsAccepted(): void {
        [$status, $body] = $this->send(['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], ['MCP-Protocol-Version' => '2025-11-25']);
        $this->assertSame(202, $status);
        $this->assertNull($body);
    }

    public function testLegacyToolCallReturnsJsonText(): void {
        $this->tools->expects($this->once())->method('call')->with('search_sponsors', ['query' => 'Korn'], 'kasse')->willReturn(['sponsors' => [['name' => 'Bäckerei Korn']]]);
        [$status, $body] = $this->send(['jsonrpc' => '2.0', 'id' => 'a', 'method' => 'tools/call',
            'params' => ['name' => 'search_sponsors', 'arguments' => ['query' => 'Korn']]], ['MCP-Protocol-Version' => '2025-11-25']);
        $this->assertSame(200, $status);
        $this->assertSame('a', $body['id']);
        $this->assertFalse($body['result']['isError']);
        $this->assertStringContainsString('Bäckerei Korn', $body['result']['content'][0]['text']);
    }

    public function testToolErrorIsResultWithIsError(): void {
        $this->tools->method('call')->willThrowException(new McpToolException('Nicht gefunden'));
        [, $body] = $this->send(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'search_sponsors']]);
        $this->assertTrue($body['result']['isError']);
        $this->assertSame('Nicht gefunden', $body['result']['content'][0]['text']);
    }

    public function testUnknownToolIsProtocolError(): void {
        [, $body] = $this->send(['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => ['name' => 'delete_everything']]);
        $this->assertSame(-32602, $body['error']['code']);
        $this->assertSame(3, $body['id']);
    }

    public function testModernToolsListNeedsMatchingHeaders(): void {
        [$status, $body] = $this->send(self::modern('tools/list'), ['MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'tools/list']);
        $this->assertSame(200, $status);
        $this->assertSame('complete', $body['result']['resultType']);
        $this->assertSame('search_sponsors', $body['result']['tools'][0]['name']);
        $this->assertSame('donationreceipts', $body['result']['_meta']['io.modelcontextprotocol/serverInfo']['name']);

        [$status, $body] = $this->send(self::modern('tools/list'), ['MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'tools/call']);
        $this->assertSame(400, $status);
        $this->assertSame(-32020, $body['error']['code']);
    }

    public function testModernToolCallChecksEncodedName(): void {
        $this->tools->method('call')->willReturn([]);
        $headers = ['MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'tools/call', 'Mcp-Name' => '=?base64?' . base64_encode('search_sponsors') . '?='];
        [$status] = $this->send(self::modern('tools/call', ['name' => 'search_sponsors', 'arguments' => []]), $headers);
        $this->assertSame(200, $status);

        $headers['Mcp-Name'] = 'other';
        [$status, $body] = $this->send(self::modern('tools/call', ['name' => 'search_sponsors']), $headers);
        $this->assertSame(400, $status);
        $this->assertSame(-32020, $body['error']['code']);
    }

    public function testModernUnsupportedVersionListsSupported(): void {
        $message = self::modern('tools/list');
        $message['params']['_meta']['io.modelcontextprotocol/protocolVersion'] = '2030-01-01';
        [$status, $body] = $this->send($message, ['MCP-Protocol-Version' => '2030-01-01', 'Mcp-Method' => 'tools/list']);
        $this->assertSame(400, $status);
        $this->assertSame(-32022, $body['error']['code']);
        $this->assertContains('2026-07-28', $body['error']['data']['supported']);
        $this->assertContains('2025-11-25', $body['error']['data']['supported']);
    }

    public function testModernDiscoverAndUnknownMethod(): void {
        [, $body] = $this->send(self::modern('server/discover'), ['MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'server/discover']);
        $this->assertContains('2026-07-28', $body['result']['supportedVersions']);
        $this->assertNotEmpty($body['result']['instructions']);

        [$status, $body] = $this->send(self::modern('resources/list'), ['MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'resources/list']);
        $this->assertSame(404, $status);
        $this->assertSame(-32601, $body['error']['code']);
    }

    public function testInvalidJsonAndBatchesAreRejected(): void {
        $reply = $this->server->handle('{nope', static fn () => '', 'kasse');
        $this->assertSame(400, $reply->status);
        $this->assertSame(-32700, $reply->body['error']['code']);

        [$status, $body] = $this->send([['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']]);
        $this->assertSame(400, $status);
        $this->assertSame(-32600, $body['error']['code']);
    }

    public function testEmptyResultIsJsonObject(): void {
        $reply = $this->server->handle('{"jsonrpc":"2.0","id":1,"method":"ping"}', static fn () => '', 'kasse');
        $this->assertSame('{"jsonrpc":"2.0","id":1,"result":{}}', json_encode($reply->body));
    }
}
