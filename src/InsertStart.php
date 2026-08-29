<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class InsertStart implements StateInterface
{
    public function __construct(
        public InsertContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_OR) {
            return new InsertOr($this->context, $token->end);
        }

        if ($token->kind !== Token::KIND_INTO) {
            throw ParseError::unexpected($token);
        }

        return new TargetTableStart(
            new InsertTargetHost($this->context),
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
