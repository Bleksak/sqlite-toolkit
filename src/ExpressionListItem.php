<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionListItem implements StateInterface
{
    /** @param list<AbstractExpr> $items */
    public function __construct(
        public ExpressionListHostInterface $host,
        public array $items,
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return ExpressionListItemHost::begin(
                $this->host,
                $this->items,
                $this->numbering,
                $end,
            );
        }

        return $this->finished()->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->finished()->build();
    }

    private function finished(): StateInterface
    {
        return $this->host->completeExpressionList($this->items);
    }
}
