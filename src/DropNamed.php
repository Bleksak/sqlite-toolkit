<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Drop;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The name of a DROP has been consumed. A dot makes what was read
 * the database and the next name the object; anything else settles
 * the statement.
 */
final class DropNamed extends AbstractStatement
{
    public function __construct(
        /** Offset of the first keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** What is being dropped. */
        public DropKind $kind,
        /** Whether IF EXISTS was given. */
        public bool $ifExists,
        /** The object name. */
        public Name $name,
        /** The database name, once a dot qualified it. */
        public ?Name $db = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Dot && $this->db === null) {
            return new DropDot(
                $this->start,
                $token->end,
                $this->kind,
                $this->ifExists,
                $this->name,
            );
        }

        if ($token->kind !== TokenKind::Semicolon) {
            throw StateMachine::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Drop(
            kind: $this->kind,
            name: $this->name,
            db: $this->db,
            ifExists: $this->ifExists,
            start: $this->start,
            end: $this->end,
        );
    }
}
