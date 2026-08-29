<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionOperand implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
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
