<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The opening parenthesis after EXISTS has been consumed; the
 * select is expected.
 */
final class ExpressionExistsOpen implements StateInterface
{
    public function __construct(
        /** The stacks of the expression the EXISTS is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset of the EXISTS keyword. */
        public int $start,
        /** Offset just after the opening parenthesis. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return NestedSelect::begin(
            new ExpressionExistsHost($this->stack, $this->host, $this->start),
            $this->stack->numbering,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
