<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\RenameTableAction;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api ALTER TABLE … RENAME TO has been consumed; the new table name
 * is expected.
 */
final class AlterRenameTo implements StateInterface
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
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new AlterComplete(
            $this->context,
            $token->end,
            new RenameTableAction(
                newName: ExpressionPath::name($token),
                start: $this->end,
                end: $token->end,
            ),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
