<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The SET or DROP of an ALTER COLUMN has been consumed; NOT is
 * expected.
 */
final class AlterColumnNot implements StateInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The column name. */
        public Name $column,
        /** Whether this is SET NOT NULL rather than DROP. */
        public bool $notNull,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Not) {
            throw StateMachine::unexpected($token);
        }

        return new AlterColumnNotNull(
            $this->context,
            $token->end,
            $this->column,
            $this->notNull,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
