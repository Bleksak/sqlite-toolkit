<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The ADD of an ALTER TABLE has been consumed; a CONSTRAINT or
 * CHECK entry, COLUMN, or the new column's name is expected. The
 * COLUMN keyword is optional, the CONSTRAINT keyword required.
 */
final class AlterAdd implements StateInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset just after ADD. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Constraint) {
            return new AlterAddConstraint($this->context, $token->end);
        }

        if ($token->kind === TokenKind::Check) {
            return new AlterAddCheck(
                $this->context,
                $token->end,
                $token->start,
                null,
            );
        }

        if ($token->kind === TokenKind::Column) {
            return new AlterAddColumn($this->context, $token->end);
        }

        return new AlterAddColumn($this->context, $this->end)->next(
            $token,
            $temporaryAst,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
