<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The REFERENCES of a table-level FOREIGN KEY has been consumed;
 * the clause itself follows.
 */
final class TableForeignTable implements StateInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after REFERENCES. */
        public int $end,
        /** Offset where the constraint starts. */
        public int $constraintStart,
        /** The constrained columns. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return new ReferencesStart(
            new TableReferencesHost(
                $this->body,
                $this->constraintStart,
                $this->columns,
            ),
            $this->end,
            $this->constraintStart,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
