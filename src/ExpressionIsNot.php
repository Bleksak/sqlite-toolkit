<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api IS NOT has been consumed. NULL makes it the IS NOT NULL
 * postfix form, DISTINCT starts "IS NOT DISTINCT FROM", anything
 * else is the right operand of "IS NOT".
 */
final class ExpressionIsNot implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset just after NOT. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Null => $this->notNull($token),
            TokenKind::Distinct => new ExpressionIsNotDistinct(
                $this->stack,
                $this->host,
                $token->end,
            ),
            default => $this->operand($token, $temporaryAst),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }

    private function notNull(Token $token): ExpressionOperator
    {
        $this->stack->pushPostfixIs(IsMode::NotNull, $token->end);

        return new ExpressionOperator($this->stack, $this->host, $token->end);
    }

    private function operand(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $this->stack->pushOperator(new PendingIs(IsMode::IsNot));

        return new ExpressionOperand(
            $this->stack,
            $this->host,
            $this->end,
        )->next($token, $temporaryAst);
    }
}
