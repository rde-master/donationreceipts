<?php

declare(strict_types=1);

namespace OCA\DonationReceipts\Mcp;

/**
 * Typed access to the arguments of a tool call; wrong types become a
 * tool error the model can correct.
 */
final class McpArguments {
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        private array $values,
    ) {
    }

    public function int(string $name): ?int {
        $value = $this->values[$name] ?? null;
        if ($value === null) {
            return null;
        }
        // some clients send whole numbers as 3.0 or "3"
        if (is_float($value) && floor($value) === $value) {
            return (int)$value;
        }
        if (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) {
            return (int)$value;
        }
        if (!is_int($value)) {
            throw new McpToolException("„{$name}“ muss eine ganze Zahl sein.");
        }
        return $value;
    }

    public function requireInt(string $name): int {
        return $this->int($name) ?? throw new McpToolException("„{$name}“ fehlt.");
    }

    public function string(string $name): ?string {
        $value = $this->values[$name] ?? null;
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            throw new McpToolException("„{$name}“ muss Text sein.");
        }
        return $value;
    }

    public function requireString(string $name): string {
        $value = trim($this->string($name) ?? '');
        return $value !== '' ? $value : throw new McpToolException("„{$name}“ fehlt.");
    }

    public function bool(string $name): ?bool {
        $value = $this->values[$name] ?? null;
        if ($value !== null && !is_bool($value)) {
            throw new McpToolException("„{$name}“ muss true oder false sein.");
        }
        return $value;
    }

    /**
     * @param list<string> $allowed
     */
    public function enum(string $name, array $allowed): ?string {
        $value = $this->string($name);
        if ($value !== null && !in_array($value, $allowed, true)) {
            throw new McpToolException("„{$name}“ muss einer dieser Werte sein: " . implode(', ', $allowed) . '.');
        }
        return $value;
    }
}
