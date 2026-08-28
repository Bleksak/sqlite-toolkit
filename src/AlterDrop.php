<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The DROP of an ALTER TABLE has been consumed; CONSTRAINT,
 * COLUMN, or the column name is expected. The COLUMN keyword is
 * optional, the CONSTRAINT keyword required.
 */
final class AlterDrop implements StateInterface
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
        if ($token->kind === TokenKind::Constraint) {
            return new AlterDropConstraint($this->context, $token->end);
        }

        if ($token->kind === TokenKind::Column) {
            return new AlterDropColumn($this->context, $token->end);
        }

        return new AlterDropColumn($this->context, $this->end)->next(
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
