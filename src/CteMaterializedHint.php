<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A materialization hint has been consumed; the opening
 * parenthesis of the definition select is expected.
 */
final class CteMaterializedHint implements StateInterface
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
