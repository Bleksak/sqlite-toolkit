<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The AS of a definition has been consumed; a materialization
 * hint or the opening parenthesis of its select is expected.
 */
final class CteAs implements StateInterface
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
        if ($token->kind === TokenKind::Materialized) {
            return new CteMaterializedHint(
                $this->context,
                $token->end,
                $this->definition->withMaterialized(CteMaterialized::Yes),
            );
        }

        if ($token->kind === TokenKind::Not) {
            return new CteNotMaterialized(
                $this->context,
                $token->end,
                $this->definition,
            );
        }

        if ($token->kind !== TokenKind::LeftParen) {
            throw StateMachine::unexpected($token);
        }

        return NestedSelect::begin(
            new CteBodyHost($this->context, $token->start, $this->definition),
            $this->context->numbering,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
