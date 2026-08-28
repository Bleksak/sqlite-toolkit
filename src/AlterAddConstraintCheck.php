<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The name of an added constraint has been consumed; CHECK is
 * expected. It is the only constraint ALTER TABLE can add.
 */
final class AlterAddConstraintCheck implements StateInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset just after the name. */
        public int $end,
        /** The constraint name. */
        public Name $name,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Check) {
            throw StateMachine::unexpected($token);
        }

        return new AlterAddCheck(
            $this->context,
            $token->end,
            $this->name->start,
            $this->name,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
