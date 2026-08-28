<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The column of an ALTER COLUMN has been consumed; SET or DROP is
 * expected.
 */
final class AlterColumnAction implements StateInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The column name. */
        public Name $column,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (
            $token->kind !== TokenKind::Set
            && $token->kind !== TokenKind::Drop
        ) {
            throw StateMachine::unexpected($token);
        }

        return new AlterColumnNot(
            $this->context,
            $token->end,
            $this->column,
            $token->kind === TokenKind::Set,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
