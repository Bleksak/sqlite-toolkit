<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The select of a definition has been consumed; its closing
 * parenthesis is expected.
 */
final class CteBodyClose implements StateInterface
{
    public function __construct(
        /** The WITH clause read so far. */
        public CteContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset of the opening parenthesis. */
        public int $parenStart,
        /** The definition being read. */
        public CteDefinitionContext $definition,
        /** The definition select. */
        public Select $select,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return new CteDefined(
            $this->context->withDefinition($this->definition->toCte(
                $this->select,
                $token->end,
            )),
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
