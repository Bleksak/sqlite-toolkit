<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCastValue implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $start,
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::As) {
            throw ParseError::unexpected($token);
        }

        return new TypeNameStart(
            new ExpressionCastTypeHost(
                $this->stack,
                $this->host,
                $this->start,
                $this->expr,
            ),
            new TypeNameContext($token->end, end: $token->end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->expr->end);
    }
}
