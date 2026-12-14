<?php

declare(strict_types=1);

namespace OCA\DonationReceipts\Mcp;

/**
 * HTTP status and JSON body of one MCP answer (null body = 202 Accepted).
 */
final class McpReply {
    /**
     * @param array<string, mixed>|null $body
     */
    public function __construct(
        public readonly int $status,
        public readonly ?array $body,
    ) {
    }

    /** The same answer for the request with this id (errors built before the id was at hand). */
    public function withId(mixed $id): self {
        return $this->body === null ? $this : new self($this->status, ['id' => $id] + $this->body);
    }
}
