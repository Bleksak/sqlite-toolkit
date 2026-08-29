<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCallFilterWhere implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public Call $call,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Where) {
            throw ParseError::unexpected($token);
        }

        return new ExpressionOperand(
            new ExpressionStack($this->stack->numbering),
            new ExpressionCallFilterHost(
                $this->stack,
                $this->host,
                $this->call,
            ),
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->call->end);
    }
}
