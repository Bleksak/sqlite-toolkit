<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A definition column list is open; the next column name is
 * expected.
 */
final class CteColumns implements StateInterface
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
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new CteColumn(
            $this->context,
            $token->end,
            $this->definition->withColumn(ExpressionPath::name($token)),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
