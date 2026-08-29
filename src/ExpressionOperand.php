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
     * What each token kind opens an operand with. Every operand in a
     * statement passes through here, so the choice costs one lookup
     * rather than a walk down a dozen enum comparisons. Term kinds are
     * not in here; they are their own set, asked for below.
     *
     * @var array<string, int>
     */
    private const array OPENS = [
        TokenKind::Identifier->value => self::OPENS_NAME,
        TokenKind::Minus->value => self::OPENS_PREFIX_MINUS,
        TokenKind::Plus->value => self::OPENS_PREFIX_PLUS,
        TokenKind::BitNot->value => self::OPENS_PREFIX_BIT_NOT,
        TokenKind::Not->value => self::OPENS_PREFIX_NOT,
        TokenKind::LeftParen->value => self::OPENS_GROUP,
        TokenKind::Star->value => self::OPENS_STAR,
        TokenKind::Exists->value => self::OPENS_EXISTS,
        TokenKind::Select->value => self::OPENS_SUBQUERY,
        TokenKind::Cast->value => self::OPENS_CAST,
        TokenKind::Case->value => self::OPENS_CASE,
    ];

    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $opens = self::OPENS[$token->kind->value] ?? null;

        if ($opens === null) {
            if (ExpressionTerm::isTerm($token->kind)) {
                return $this->term($token);
            }

            return $token->kind->isExpressionName()
                ? new ExpressionName($this->stack, $this->host, $token)
                : throw ParseError::unexpected($token);
        }

        return match ($opens) {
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
            default => new ExpressionCase(
                $this->stack,
                $this->host,
                new CaseContext($token->start),
            ),
        };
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
