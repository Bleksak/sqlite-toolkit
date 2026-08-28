<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api An operand is expected: the start of an expression, the token
 * after a prefix or infix operator, or the token after an opening
 * parenthesis or a comma inside one.
 *
 * An expression can never end here, so a token this state does not
 * accept is a syntax error rather than the end of the expression.
 */
final class ExpressionOperand implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        // Much the commonest operand is a bare name, and it is the one
        // kind that misses every arm below on its way to the default:
        // it is not a term, so isTerm() scans its whole list to say so,
        // and then the match scans its own. Answered here in one
        // comparison instead.
        if ($token->kind === TokenKind::Identifier) {
            return new ExpressionName($this->stack, $this->host, $token);
        }

        if (ExpressionTerm::isTerm($token->kind)) {
            $this->stack->pushOperand(ExpressionTerm::of(
                $token,
                $this->stack->numbering,
            ));

            return new ExpressionOperator(
                $this->stack,
                $this->host,
                $token->end,
            );
        }

        return match ($token->kind) {
            TokenKind::Minus => $this->prefix(UnaryOperator::Minus, $token),
            TokenKind::Plus => $this->prefix(UnaryOperator::Plus, $token),
            TokenKind::BitNot => $this->prefix(UnaryOperator::BitNot, $token),
            TokenKind::Not => $this->prefix(UnaryOperator::Not, $token),
            TokenKind::LeftParen => $this->open($token),
            TokenKind::Star => $this->star($token),
            TokenKind::Exists => new ExpressionExists(
                $this->stack,
                $this->host,
                $token->start,
                $token->end,
            ),
            TokenKind::Select => NestedSelect::begin(
                new ExpressionSubqueryHost($this->stack, $this->host),
                $this->stack->numbering,
            )->next($token),
            TokenKind::Cast => new ExpressionCast(
                $this->stack,
                $this->host,
                $token->start,
                $token->end,
            ),
            TokenKind::Case => new ExpressionCase(
                $this->stack,
                $this->host,
                new CaseContext($token->start),
            ),
            default => $token->kind->isExpressionName()
                ? new ExpressionName($this->stack, $this->host, $token)
                : throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function prefix(UnaryOperator $op, Token $token): self
    {
        $this->stack->pushPrefix(new PendingUnary($op, $token->start));

        return new self($this->stack, $this->host, $token->end);
    }

    /**
     * A "*" here is the select-list star, but only where the host
     * allows it and only as the whole item — "a * b" reaches the
     * operator position instead, and "-*" is a syntax error.
     */
    private function star(Token $token): StateInterface
    {
        if (
            !$this->host instanceof StarHostInterface
            || !$this->stack->atStart()
        ) {
            throw ParseError::unexpected($token);
        }

        return $this->host->star($token);
    }

    private function open(Token $token): self
    {
        $this->stack->openFrame($token->start);

        return new self($this->stack, $this->host, $token->end);
    }
}
