<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api IS has been consumed. NULL makes it the IS NULL postfix form,
 * NOT and DISTINCT start their own spellings, anything else is the
 * right operand of "IS".
 */
final class ExpressionIs implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset just after IS. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Null => $this->isNull($token),
            TokenKind::Not => new ExpressionIsNot(
                $this->stack,
                $this->host,
                $token->end,
            ),
            TokenKind::Distinct => new ExpressionIsDistinct(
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

    private function isNull(Token $token): ExpressionOperator
    {
        $this->stack->pushPostfixIs(IsMode::IsNull, $token->end);

        return new ExpressionOperator($this->stack, $this->host, $token->end);
    }

    private function operand(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $this->stack->pushOperator(new PendingIs(IsMode::Is));

        return new ExpressionOperand(
            $this->stack,
            $this->host,
            $this->end,
        )->next($token, $temporaryAst);
    }
}
