<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api ALTER TABLE … ADD [COLUMN] has been consumed; the new
 * column's definition is expected.
 */
final class AlterAddColumn implements StateInterface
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

        return new TypeNameStart(
            new AlterAddColumnHost(
                $this->context,
                new ColumnDefContext(
                    ExpressionPath::name($token),
                    $this->context->numbering,
                ),
                $this->end,
            ),
            new TypeNameContext($token->end, end: $token->end),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
