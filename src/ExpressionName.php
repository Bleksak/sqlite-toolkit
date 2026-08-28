<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A bare name has been consumed. A dot makes it the first part
 * of a qualified column reference; anything else makes it a column
 * reference of its own and continues in operator position.
 */
final class ExpressionName implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The name token. */
        public Token $name,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen) {
            $this->stack->openFrame(
                $token->start,
                ExpressionFrameKind::CallArguments,
                call: new CallContext($this->name),
            );

            return new ExpressionCallOpen(
                $this->stack,
                $this->host,
                $token->end,
            );
        }

        if ($token->kind === TokenKind::Dot) {
            return new ExpressionNameDot(
                $this->stack,
                $this->host,
                $this->name,
                $token->end,
            );
        }

        return $this->settled()->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->settled()->build($temporaryAst);
    }

    /** The operator-position state this name reaches on its own. */
    private function settled(): ExpressionOperator
    {
        $this->stack->pushOperand(ExpressionPath::name($this->name));

        return new ExpressionOperator(
            $this->stack,
            $this->host,
            $this->name->end,
        );
    }
}
