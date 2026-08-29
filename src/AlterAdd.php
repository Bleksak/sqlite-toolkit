<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class AlterAdd implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_CONSTRAINT) {
            return new AlterAddConstraint($this->context, $token->end);
        }

        if ($token->kind === Token::KIND_CHECK) {
            return new AlterAddCheck(
                $this->context,
                $token->end,
                $token->start,
                null,
            );
        }

        if ($token->kind === Token::KIND_COLUMN) {
            return new AlterAddColumn($this->context, $token->end);
        }

        return new AlterAddColumn($this->context, $this->end)->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
