<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api An expression parsed on its own is complete; only the end of
 * input is expected.
 */
final class BareExpressionComplete implements StateInterface
{
    public function __construct(
        /** The expression. */
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        throw StateMachine::unexpected($token);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->expr;
    }
}
