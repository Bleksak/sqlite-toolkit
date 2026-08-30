<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Call;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCallFilterClose implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Call $call,
        public AbstractExpr $filter,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return new ExpressionCallClosed($this->stack, $this->call)->withFilter(
            $this->filter,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->filter->end);
    }
}
