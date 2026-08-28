<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The NOT of an ALTER COLUMN … NOT NULL has been consumed; NULL
 * is expected.
 */
final class AlterColumnNotNull implements StateInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset just after NOT. */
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
        if ($token->kind !== TokenKind::Null) {
            throw StateMachine::unexpected($token);
        }

        return new AlterColumnNullComplete(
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
