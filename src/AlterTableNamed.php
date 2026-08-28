<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The table of an ALTER TABLE has been consumed. A dot makes it
 * the database and the next name the table; anything else is the
 * action.
 */
final class AlterTableNamed implements StateInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Dot && $this->context->db === null) {
            $this->context->db = $this->context->table;
            $this->context->table = null;

            return new AlterTableDot($this->context, $token->end);
        }

        return match ($token->kind) {
            TokenKind::Rename => new AlterRename($this->context, $token->end),
            TokenKind::Add => new AlterAdd($this->context, $token->end),
            TokenKind::Drop => new AlterDrop($this->context, $token->end),
            TokenKind::Alter => new AlterColumn($this->context, $token->end),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
