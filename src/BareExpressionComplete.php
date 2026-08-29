<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;

final class BareExpressionComplete implements StateInterface
{
    public function __construct(
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        throw ParseError::unexpected($text, $start);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->expr;
    }
}
