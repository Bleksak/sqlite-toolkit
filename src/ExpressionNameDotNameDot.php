<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionNameDotNameDot implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Name $first,
        public Name $second,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        $this->stack->operands[] = ExpressionPath::path(
            $this->first,
            $this->second,
            ExpressionPath::name($kind, $text, $start, $end),
        );

        return new ExpressionOperator($this->stack, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
