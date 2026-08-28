<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The column list of a PRIMARY KEY or UNIQUE table constraint has
 * been read; AUTOINCREMENT or the closing parenthesis is expected.
 * AUTOINCREMENT goes inside the parentheses here.
 */
final class TableKeyColumnsClose implements StateInterface
{
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where this constraint starts. */
        public int $constraintStart,
        /** Whether this is a PRIMARY KEY rather than UNIQUE. */
        public bool $primary,
        /** @var list<SortItem> The constrained columns. */
        public array $columns,
        /** Whether AUTOINCREMENT was given. */
        public bool $autoincrement = false,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Autoincrement && $this->primary) {
            return new self(
                $this->body,
                $token->end,
                $this->constraintStart,
                true,
                $this->columns,
                true,
            );
        }

        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return new TableKeyComplete(
            $this->body,
            $token->end,
            $this->constraintStart,
            $this->primary,
            $this->columns,
            $this->autoincrement,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
