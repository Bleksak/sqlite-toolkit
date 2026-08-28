<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A table constraint name has been consumed; the constraint it
 * names, or the end of the entry, is expected. A bare
 * "CONSTRAINT nm" entry is grammatically valid and does nothing.
 */
final class TableConstraintNamed implements StateInterface
{
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return (
            TableConstraint::next($this->body, $token) ?? new CreateTableEntry(
                $this->body,
                $this->end,
            )->next($token, $temporaryAst)
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
