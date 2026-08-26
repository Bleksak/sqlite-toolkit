<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api The * select item (expr form).
 */
final readonly class Star extends AbstractExpr
{
    public function __construct(int $start, int $end)
    {
        parent::__construct($start, $end);
    }

    public static function create(): self
    {
        return new self(0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return '*';
    }
}
