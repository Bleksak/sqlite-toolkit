<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api DELETE has been consumed; FROM is expected.
 */
final class DeleteStart implements StateInterface
{
    public function __construct(
        /** The clauses of the DELETE read so far. */
        public DeleteContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::From) {
            throw StateMachine::unexpected($token);
        }

        return new TargetTableStart(
            new DeleteTargetHost($this->context),
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
