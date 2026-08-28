<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The name of a definition has been consumed; its column list or
 * AS is expected.
 */
final class CteNamed implements StateInterface
{
    public function __construct(
        /** The WITH clause read so far. */
        public CteContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The definition being read. */
        public CteDefinitionContext $definition,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::LeftParen) {
            return new CteColumns(
                $this->context,
                $token->end,
                $this->definition,
            );
        }

        if ($token->kind !== TokenKind::As) {
            throw StateMachine::unexpected($token);
        }

        return new CteAs($this->context, $token->end, $this->definition);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
