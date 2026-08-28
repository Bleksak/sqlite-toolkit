<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The INITIALLY of a table-level FOREIGN KEY has been consumed;
 * DEFERRED or IMMEDIATE is expected.
 */
final class TableForeignInitially implements StateInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after INITIALLY. */
        public int $end,
        /** Offset where the constraint starts. */
        public int $constraintStart,
        /** The constrained columns. */
        public array $columns,
        /** The REFERENCES clause. */
        public ForeignKeyContext $key,
        /** Whether the key is deferrable. */
        public bool $deferrable,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (
            $token->kind !== TokenKind::Deferred
            && $token->kind !== TokenKind::Immediate
        ) {
            throw StateMachine::unexpected($token);
        }

        return new TableForeignComplete(
            $this->body,
            $token->end,
            $this->constraintStart,
            $this->columns,
            $this->key,
            $this->deferrable,
            $token->kind === TokenKind::Deferred,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
