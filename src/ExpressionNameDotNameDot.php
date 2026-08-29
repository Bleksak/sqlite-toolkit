<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionNameDotNameDot implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public Token $first,
        public Token $second,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        $this->stack->pushOperand(ExpressionPath::path(
            $this->first,
            $this->second,
            $token,
        ));

        return new ExpressionOperator($this->stack, $this->host, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
