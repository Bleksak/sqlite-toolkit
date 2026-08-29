<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionListItem implements StateInterface
{
    /** @param list<AbstractExpr> $items */
    public function __construct(
        public ExpressionListHostInterface $host,
        public array $items,
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Comma) {
            return ExpressionListItemHost::begin(
                $this->host,
                $this->items,
                $this->numbering,
                $token->end,
            );
        }

        return $this->finished()->next($token);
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
