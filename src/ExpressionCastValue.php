<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The expression being cast has been consumed; AS is expected.
 */
final class ExpressionCastValue implements StateInterface
{
    public function __construct(
        /** The stacks of the expression the CAST is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset of the CAST keyword. */
        public int $start,
        /** The expression being cast. */
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::As) {
            throw StateMachine::unexpected($token);
        }

        return new TypeNameStart(
            new ExpressionCastTypeHost(
                $this->stack,
                $this->host,
                $this->start,
                $this->expr,
            ),
            new TypeNameContext($token->end, end: $token->end),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->expr->end);
    }
}
