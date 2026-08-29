<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\Subquery;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionSubquery implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public Select $select,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::RightParen) {
            throw ParseError::unexpected($token);
        }

        $frame = $this->stack->closeFrame(empty: true);

        $this->stack->pushOperand(new Subquery(
            select: $this->select,
            start: $frame->start,
            end: $token->end,
        ));

        return new ExpressionOperator($this->stack, $this->host, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->select->end);
    }
}
