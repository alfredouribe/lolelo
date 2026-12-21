<?php

declare(strict_types=1);

namespace App\TemplateEngine;

use InvalidArgumentException;

/** A validated AST, stored in widgets.compiled_ast (AC-008-08). */
final readonly class CompiledTemplate
{
    /** Bump when the AST shape changes; stored templates are then recompiled. */
    public const FORMAT = 1;

    /** @param list<array<string, mixed>> $ast */
    public function __construct(public array $ast) {}

    /** @return array{format: int, ast: list<array<string, mixed>>} */
    public function toArray(): array
    {
        return ['format' => self::FORMAT, 'ast' => $this->ast];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        if (($data['format'] ?? null) !== self::FORMAT || ! is_array($data['ast'] ?? null)) {
            throw new InvalidArgumentException('Unsupported compiled template format.');
        }

        /** @var list<array<string, mixed>> $ast */
        $ast = $data['ast'];

        return new self($ast);
    }
}
