<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api EXISTS has been consumed; the opening parenthesis of its
 * select is expected.
 */
final class ExpressionExists implements StateInterface
{
    public function __construct(
        /** The stacks of the expression the EXISTS is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset of the EXISTS keyword. */
        public int $start,
        /** Offset just after EXISTS. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::LeftParen) {
            throw StateMachine::unexpected($token);
        }

        return new ExpressionExistsOpen(
            $this->stack,
            $this->host,
            $this->start,
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
