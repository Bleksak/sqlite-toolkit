<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionOperand implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $end,
    ) {}

    private const int OPENS_NAME = 1;
    private const int OPENS_PREFIX_MINUS = 2;
    private const int OPENS_PREFIX_PLUS = 3;
    private const int OPENS_PREFIX_BIT_NOT = 4;
    private const int OPENS_PREFIX_NOT = 5;
    private const int OPENS_GROUP = 6;
    private const int OPENS_STAR = 7;
    private const int OPENS_EXISTS = 8;
    private const int OPENS_SUBQUERY = 9;
    private const int OPENS_CAST = 10;
    private const int OPENS_CASE = 11;

    /**
     * What each token kind opens an operand with. Matching a kind against
     * constants from another class costs one comparison per arm, because
     * the compiler cannot fold them; a lookup here and a match over the
     * branches above, which it can fold, is a jump table. Term kinds are
     * not in here - they are their own set, asked for in operand().
     *
     * @var array<Token::KIND_*, int>
     */
    private const array OPENS = [
        Token::KIND_IDENTIFIER => self::OPENS_NAME,
        Token::KIND_MINUS => self::OPENS_PREFIX_MINUS,
        Token::KIND_PLUS => self::OPENS_PREFIX_PLUS,
        Token::KIND_BIT_NOT => self::OPENS_PREFIX_BIT_NOT,
        Token::KIND_NOT => self::OPENS_PREFIX_NOT,
        Token::KIND_LEFT_PAREN => self::OPENS_GROUP,
        Token::KIND_STAR => self::OPENS_STAR,
        Token::KIND_EXISTS => self::OPENS_EXISTS,
        Token::KIND_SELECT => self::OPENS_SUBQUERY,
        Token::KIND_CAST => self::OPENS_CAST,
        Token::KIND_CASE => self::OPENS_CASE,
    ];

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match (self::OPENS[$token->kind] ?? 0) {
            self::OPENS_NAME => new ExpressionName(
                $this->stack,
                $this->host,
                $token,
            ),
            self::OPENS_PREFIX_MINUS => $this->prefix(
                UnaryOperator::Minus,
                $token,
            ),
            self::OPENS_PREFIX_PLUS => $this->prefix(
                UnaryOperator::Plus,
                $token,
            ),
            self::OPENS_PREFIX_BIT_NOT => $this->prefix(
                UnaryOperator::BitNot,
                $token,
            ),
            self::OPENS_PREFIX_NOT => $this->prefix(UnaryOperator::Not, $token),
            self::OPENS_GROUP => $this->open($token),
            self::OPENS_STAR => $this->star($token),
            self::OPENS_EXISTS => new ExpressionExists(
                $this->stack,
                $this->host,
                $token->start,
                $token->end,
            ),
            self::OPENS_SUBQUERY => NestedSelect::begin(
                new ExpressionSubqueryHost($this->stack, $this->host),
                $this->stack->numbering,
            )->next($token),
            self::OPENS_CAST => new ExpressionCast(
                $this->stack,
                $this->host,
                $token->start,
                $token->end,
            ),
            self::OPENS_CASE => new ExpressionCase(
                $this->stack,
                $this->host,
                new CaseContext($token->start),
            ),
            default => $this->operand($token),
        };
    }

    private function operand(Token $token): StateInterface
    {
        if (ExpressionTerm::isTerm($token->kind)) {
            return $this->term($token);
        }

        return Token::isExpressionName($token->kind)
            ? new ExpressionName($this->stack, $this->host, $token)
            : throw ParseError::unexpected($token);
    }

    private function term(Token $token): ExpressionOperator
    {
        $this->stack->pushOperand(ExpressionTerm::of(
            $token,
            $this->stack->numbering,
        ));

        return new ExpressionOperator($this->stack, $this->host, $token->end);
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
