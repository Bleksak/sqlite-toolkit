<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api LIMIT has been consumed; the limit expression is expected.
 */
final class SelectLimit implements StateInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** Offset just after LIMIT. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return new ExpressionOperand(
            new ExpressionStack($this->context->numbering),
            new SelectLimitHost($this->context),
            $this->end,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
