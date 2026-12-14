<?php

declare(strict_types=1);

namespace OCA\DonationReceipts\Mcp;

/**
 * A tool could not do what was asked (bad input, not found, duplicate):
 * returned to the model as a tool result with isError, not as a protocol error.
 */
class McpToolException extends \RuntimeException {
}
