<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionIn implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $end,
        public AbstractExpr $left,
        public bool $not,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_LEFT_PAREN) {
            return new ExpressionInParen(
                $this->stack,
                $this->stack->openInListFrame($start, $this->left, $this->not),
                $end,
            );
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new ExpressionInTable(
            $this->stack,
            $this->left,
            $this->not,
            ExpressionPath::name($kind, $text, $start, $end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
