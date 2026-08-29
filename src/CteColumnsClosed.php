<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CteColumnsClosed implements StateInterface
{
    public function __construct(
        public CteContext $context,
        public int $end,
        public CteDefinitionContext $definition,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::As) {
            throw ParseError::unexpected($token);
        }

        return new CteAs($this->context, $token->end, $this->definition);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
