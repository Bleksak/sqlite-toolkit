<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\BetweenExpr;
use Bleksak\SqliteParser\Ast\BinaryExpr;
use Bleksak\SqliteParser\Ast\BlobLiteral;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\CaseExpr;
use Bleksak\SqliteParser\Ast\Cast;
use Bleksak\SqliteParser\Ast\CollateExpr;
use Bleksak\SqliteParser\Ast\CurrentTime;
use Bleksak\SqliteParser\Ast\DotPath;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Enum\CurrentTimeKind;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\Exists;
use Bleksak\SqliteParser\Ast\FloatLiteral;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InList;
use Bleksak\SqliteParser\Ast\InRhsInterface;
use Bleksak\SqliteParser\Ast\InSelect;
use Bleksak\SqliteParser\Ast\InTable;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\IsExpr;
use Bleksak\SqliteParser\Ast\LikeExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\NullLiteral;
use Bleksak\SqliteParser\Ast\StringLiteral;
use Bleksak\SqliteParser\Ast\Subquery;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Ast\Vector;
use Bleksak\SqliteParser\Ast\When;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;

/**
 * The expression grammar: precedence-climbing state machine and all atom forms.
 */
final class ExpressionParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    public function parseExpr(): AbstractExpr
    {
        return $this->parseInfix(1);
    }

    /**
     * Expression state machine: state is ($minPrec, $left). Each
     * transition: matchInfix() recognizes the next operator binding at
     * or above $minPrec, foldInfix() folds its right-hand side into
     * $left. The right-hand side is parsed at one tighter level, which
     * makes every operator left-associative.
     *
     * @throws ParseError
     */
    private function parseInfix(int $minPrec): AbstractExpr
    {
        $left = $this->parseOperand($minPrec);

        while (($op = $this->matchInfix($minPrec)) !== null) {
            $left = $this->foldInfix($left, $op);
        }

        return $left;
    }

    /**
     * Recognize the next infix operator binding at or above $minPrec
     * and consume its whole token sequence. NOT NULL, NOT IN,
     * NOT BETWEEN, NOT LIKE, NOT GLOB, NOT REGEXP and NOT MATCH are
     * single operators at the comparison level.
     */
    private function matchInfix(int $minPrec): ?InfixOperator
    {
        $token = $this->parser->current();

        if ($token === null) {
            return null;
        }

        if ($token->kind === TokenKind::Not) {
            if (InfixKind::CMP < $minPrec) {
                return null;
            }

            $next = $this->parser->peekAt(1);

            if ($next === null) {
                return null;
            }

            if ($next->kind === TokenKind::Null) {
                $this->parser->next();
                $null = $this->parser->take()->end;

                return new InfixOperator(InfixKind::IsNotNull, end: $null);
            }

            $negated = InfixKind::negatedForm($next->kind);

            if ($negated === null) {
                return null;
            }

            $this->parser->next();
            $this->parser->next();

            return new InfixOperator($negated, not: true);
        }

        $kind = InfixKind::of($token->kind, $token->text);

        if ($kind === null || $kind->prec() < $minPrec) {
            return null;
        }

        $consumed = $this->parser->take()->end;

        return new InfixOperator($kind, end: $consumed);
    }

    /**
     * Fold a recognized, already-consumed operator into $left: either a
     * uniform binary with its right-hand side parsed at one tighter
     * level, or a context-sensitive comparison form.
     *
     * @throws ParseError
     */
    private function foldInfix(
        AbstractExpr $left,
        InfixOperator $op,
    ): AbstractExpr {
        $binary = $op->kind->toBinaryOperator();

        if ($binary !== null) {
            return $this->binary(
                $left,
                $binary,
                $this->parseInfix($op->kind->prec() + 1),
            );
        }

        return match ($op->kind) {
            InfixKind::Is => $this->parseIs($left),
            InfixKind::IsNull => $this->isNullExpr(
                $left,
                IsMode::IsNull,
                $op->end,
            ),
            InfixKind::IsNotNull => $this->isNullExpr(
                $left,
                IsMode::NotNull,
                $op->end,
            ),
            InfixKind::In => $this->parseInExpr($left, $op->not),
            InfixKind::Between => $this->parseBetweenExpr($left, $op->not),
            InfixKind::Like => $this->parseLikeExpr(
                $left,
                LikeOp::Like,
                $op->not,
            ),
            InfixKind::Glob => $this->parseLikeExpr(
                $left,
                LikeOp::Glob,
                $op->not,
            ),
            InfixKind::Regexp => $this->parseLikeExpr(
                $left,
                LikeOp::Regexp,
                $op->not,
            ),
            InfixKind::Match => $this->parseLikeExpr(
                $left,
                LikeOp::Match,
                $op->not,
            ),
            InfixKind::Collate => $this->parseCollateExpr($left),
            default => throw new \LogicException(\sprintf(
                'no fold for %s',
                $op->kind->name,
            )),
        };
    }

    /**
     * The left operand of the infix loop. NOT may start an operand at
     * the OR/AND/comparison levels, and its operand is the comparison
     * level (NOT 1 = 2 parses as NOT(1 = 2)).
     *
     * @throws ParseError
     */
    private function parseOperand(int $minPrec): AbstractExpr
    {
        if (
            $minPrec <= InfixKind::CMP
            && $this->parser->current()?->kind === TokenKind::Not
        ) {
            $not = $this->parser->take()->start;
            $operand = $this->parseInfix(InfixKind::CMP);

            return new UnaryExpr(
                op: UnaryOperator::Not,
                operand: $operand,
                start: $not,
                end: $operand->end,
            );
        }

        return $this->parseUnary();
    }

    /** COLLATE is postfix: the right side is a collation name, not an expression. */
    private function parseCollateExpr(AbstractExpr $left): CollateExpr
    {
        $name = $this->parser->parseName();

        return new CollateExpr(
            expr: $left,
            collation: $name,
            start: $left->start,
            end: $name->end,
        );
    }

    private function isNullExpr(
        AbstractExpr $left,
        IsMode $mode,
        int $end,
    ): IsExpr {
        return new IsExpr(
            left: $left,
            right: null,
            mode: $mode,
            start: $left->start,
            end: $end,
        );
    }

    /**
     * IN (list | SELECT ...) | IN table.
     *
     * @throws ParseError
     */
    private function parseInExpr(AbstractExpr $left, bool $not): InExpr
    {
        $rhs = $this->parseInRhs();

        return new InExpr(
            expr: $left,
            rhs: $rhs,
            not: $not,
            start: $left->start,
            end: $rhs instanceof AbstractAstNode ? $rhs->end : $left->end,
        );
    }

    /**
     * BETWEEN low AND high; the inner AND belongs to BETWEEN, not the
     * boolean tier.
     *
     * @throws ParseError
     */
    private function parseBetweenExpr(
        AbstractExpr $left,
        bool $not,
    ): BetweenExpr {
        $low = $this->parseInfix(InfixKind::COLLATE);
        $this->parser->eat(TokenKind::And);
        $high = $this->parseInfix(InfixKind::COLLATE);

        return new BetweenExpr(
            expr: $left,
            low: $low,
            high: $high,
            not: $not,
            start: $left->start,
            end: $high->end,
        );
    }

    /**
     * LIKE / GLOB / REGEXP / MATCH right [ESCAPE right].
     *
     * @throws ParseError
     */
    private function parseLikeExpr(
        AbstractExpr $left,
        LikeOp $op,
        bool $not,
    ): LikeExpr {
        $right = $this->parseInfix(InfixKind::COLLATE);
        $escape = null;

        if ($this->parser->current()?->kind === TokenKind::Escape) {
            $this->parser->next();
            $escape = $this->parseInfix(InfixKind::COLLATE);
        }

        return new LikeExpr(
            left: $left,
            right: $right,
            op: $op,
            not: $not,
            escape: $escape,
            start: $left->start,
            end: ($escape ?? $right)->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseIs(AbstractExpr $left): IsExpr
    {
        $not = $this->parser->current()?->kind === TokenKind::Not;

        if ($not) {
            $this->parser->next();
        }

        if ($this->parser->current()?->kind === TokenKind::Distinct) {
            $this->parser->next();
            $this->parser->eat(TokenKind::From);
            $right = $this->parseInfix(InfixKind::COLLATE);

            return new IsExpr(
                left: $left,
                right: $right,
                mode: $not ? IsMode::Is : IsMode::IsNot,
                start: $left->start,
                end: $right->end,
            );
        }

        if ($this->parser->current()?->kind === TokenKind::Null) {
            $null = $this->parser->take()->end;

            return new IsExpr(
                left: $left,
                right: null,
                mode: $not ? IsMode::NotNull : IsMode::IsNull,
                start: $left->start,
                end: $null,
            );
        }

        $right = $this->parseInfix(InfixKind::COLLATE);

        return new IsExpr(
            left: $left,
            right: $right,
            mode: $not ? IsMode::IsNot : IsMode::Is,
            start: $left->start,
            end: $right->end,
        );
    }

    /**
     * @throws ParseError
     */
    public function parseUnary(): AbstractExpr
    {
        $token = $this->parser->current();

        if ($token !== null && $token->kind === TokenKind::Plus) {
            $consumed = $this->parser->take()->start;
            $operand = $this->parseUnary();

            return new UnaryExpr(
                op: UnaryOperator::Plus,
                operand: $operand,
                start: $consumed,
                end: $operand->end,
            );
        }

        if ($token !== null && $token->kind === TokenKind::Minus) {
            $consumed = $this->parser->take()->start;
            $operand = $this->parseUnary();

            return new UnaryExpr(
                op: UnaryOperator::Minus,
                operand: $operand,
                start: $consumed,
                end: $operand->end,
            );
        }

        if ($token !== null && $token->kind === TokenKind::BitNot) {
            $consumed = $this->parser->take()->start;
            $operand = $this->parseUnary();

            return new UnaryExpr(
                op: UnaryOperator::BitNot,
                operand: $operand,
                start: $consumed,
                end: $operand->end,
            );
        }

        return $this->parseAtom();
    }

    /**
     * @throws ParseError
     */
    private function parseAtom(): AbstractExpr
    {
        $token = $this->parser->current();

        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($token->kind === TokenKind::LeftParen) {
            if ($this->parser->peekAt(1)?->kind === TokenKind::Select) {
                return $this->parseSubquery();
            }

            return $this->parseParen();
        }

        if ($token->kind === TokenKind::Integer) {
            return $this->parseInteger();
        }

        if ($token->kind === TokenKind::Real) {
            $consumed = $this->parser->take();

            return new FloatLiteral(
                value: $consumed->text,
                start: $consumed->start,
                end: $consumed->end,
            );
        }

        if ($token->kind === TokenKind::Blob) {
            $consumed = $this->parser->take();

            return new BlobLiteral(
                hex: $consumed->blobHex(),
                start: $consumed->start,
                end: $consumed->end,
            );
        }

        if ($token->kind === TokenKind::Null) {
            $consumed = $this->parser->take();

            return new NullLiteral(
                start: $consumed->start,
                end: $consumed->end,
            );
        }

        if ($token->kind === TokenKind::StringLiteral) {
            return $this->parseStringLiteral();
        }

        if (
            $token->kind === TokenKind::Case
            && (
                $this->parser->peekAt(1)?->kind === TokenKind::When
                || $this->parser->isName($this->parser->peekAt(1))
                && $this->parser->peekAt(2)?->kind === TokenKind::When
            )
        ) {
            return $this->parseCase();
        }

        if ($token->kind === TokenKind::Cast) {
            return $this->parseCast();
        }

        if ($token->kind === TokenKind::Exists) {
            $kw = $this->parser->take()->start;
            $this->parser->eat(TokenKind::LeftParen);
            $select = $this->parser->select->parseSelect();

            $rp = $this->parser->eat(TokenKind::RightParen)->end;

            return new Exists(select: $select, start: $kw, end: $rp);
        }

        if ($token->kind->isCtimeKeyword()) {
            $consumed = $this->parser->take();

            $kind = match ($consumed->kind) {
                TokenKind::CurrentDate => CurrentTimeKind::Date,
                TokenKind::CurrentTime => CurrentTimeKind::Time,
                TokenKind::CurrentTimestamp => CurrentTimeKind::Timestamp,
                default => throw $this->parser->error(
                    'unknown CURRENT keyword',
                    $consumed,
                ),
            };

            return new CurrentTime(
                kind: $kind,
                start: $consumed->start,
                end: $consumed->end,
            );
        }

        if ($token->kind === TokenKind::Variable) {
            return $this->parser->parameter($this->parser->take());
        }

        if ($this->parser->isExprName($token)) {
            if ($token->kind === TokenKind::Identifier) {
                $word = $token->word();

                if ($word === 'true' || $word === 'false') {
                    $consumed = $this->parser->take();

                    return new IntegerLiteral(
                        value: $word === 'true' ? '1' : '0',
                        start: $consumed->start,
                        end: $consumed->end,
                    );
                }
            }

            $name = $this->parser->parseName();

            if ($this->parser->current()?->kind === TokenKind::LeftParen) {
                return $this->parseCall($name);
            }

            return $this->parseDotPath($name);
        }

        throw $this->parser->error('expected expression', $token);
    }

    /**
     * Parenthesized expression: grouping for a single expression, a Vector
     * when comma-separated.
     *
     * @throws ParseError
     */
    private function parseParen(): AbstractExpr
    {
        $lp = $this->parser->take()->start;
        $first = $this->parseExpr();

        if ($this->parser->current()?->kind === TokenKind::Comma) {
            $items = [$first];

            while ($this->parser->current()?->kind === TokenKind::Comma) {
                $this->parser->next();
                $items[] = $this->parseExpr();
            }

            $rp = $this->parser->eat(TokenKind::RightParen)->end;

            return new Vector(items: $items, start: $lp, end: $rp);
        }

        $this->parser->eat(TokenKind::RightParen);

        return $first;
    }

    /**
     * @throws ParseError
     */
    private function parseInRhs(): InRhsInterface
    {
        if ($this->parser->current()?->kind === TokenKind::LeftParen) {
            $consumed = $this->parser->take()->start;

            if ($this->parser->current()?->kind === TokenKind::Select) {
                $select = $this->parser->select->parseSelect();

                $rp = $this->parser->eat(TokenKind::RightParen)->end;

                return new InSelect(
                    select: $select,
                    start: $consumed,
                    end: $rp,
                );
            }

            $items = [];

            if ($this->parser->current()?->kind !== TokenKind::RightParen) {
                $items[] = $this->parseExpr();

                while ($this->parser->current()?->kind === TokenKind::Comma) {
                    $this->parser->next();
                    $items[] = $this->parseExpr();
                }
            }

            $rp = $this->parser->eat(TokenKind::RightParen)->end;

            return new InList(items: $items, start: $consumed, end: $rp);
        }

        // Table or table-valued function
        $name = $this->parser->parseName();
        $db = null;

        if (
            $this->parser->current()?->kind === TokenKind::Dot
            && $this->parser->isName($this->parser->peekAt(1))
        ) {
            $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName();
        }

        $funcArgs = [];

        if ($this->parser->current()?->kind === TokenKind::LeftParen) {
            $this->parser->next();

            if ($this->parser->current()?->kind !== TokenKind::RightParen) {
                $funcArgs[] = $this->parseExpr();

                while ($this->parser->current()?->kind === TokenKind::Comma) {
                    $this->parser->next();
                    $funcArgs[] = $this->parseExpr();
                }
            }

            $this->parser->eat(TokenKind::RightParen);
        }

        return new InTable(
            name: $name,
            db: $db,
            funcArgs: $funcArgs,
            start: ($db ?? $name)->start,
            end: $name->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseStringLiteral(): StringLiteral
    {
        $consumed = $this->parser->take();

        return new StringLiteral(
            value: $consumed->unquoted(),
            start: $consumed->start,
            end: $consumed->end,
        );
    }

    private function binary(
        AbstractExpr $left,
        BinaryOperator $op,
        AbstractExpr $right,
    ): BinaryExpr {
        return new BinaryExpr(
            op: $op,
            left: $left,
            right: $right,
            start: $left->start,
            end: $right->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseDotPath(Name $first): DotPath
    {
        $parts = [$first];

        while (
            $this->parser->current()?->kind === TokenKind::Dot
            && $this->parser->isName($this->parser->peekAt(1))
        ) {
            if (\count($parts) >= 3) {
                throw $this->parser->error('too many dots in path');
            }

            $this->parser->next();
            $parts[] = $this->parser->parseName();
        }

        $last = $parts[\count($parts) - 1];

        return new DotPath(
            parts: $parts,
            start: $first->start,
            end: $last->end,
        );
    }

    /**
     * Function call: name ( [DISTINCT|ALL] ( expr, ... | * ) [ORDER BY …] ).
     *
     * @throws ParseError
     */
    private function parseCall(Name $name): Call
    {
        $this->parser->eat(TokenKind::LeftParen);
        $star = false;
        $distinct = null;
        $args = [];

        if (!($this->parser->current()?->kind === TokenKind::RightParen)) {
            if ($this->parser->current()?->kind === TokenKind::Distinct) {
                $this->parser->next();
                $distinct = Distinct::Distinct;
            } elseif ($this->parser->current()?->kind === TokenKind::All) {
                $this->parser->next();
                $distinct = Distinct::All;
            }

            if ($this->parser->current()?->kind === TokenKind::Star) {
                $this->parser->next();
                $star = true;
            } else {
                $args[] = $this->parseExpr();

                while ($this->parser->current()?->kind === TokenKind::Comma) {
                    $this->parser->next();
                    $args[] = $this->parseExpr();
                }
            }
        }

        $orderBy = [];

        if ($this->parser->current()?->kind === TokenKind::Order) {
            $this->parser->next();
            $this->parser->eat(TokenKind::By);
            $orderBy = $this->parser->select->parseSortItems();
        }

        $rp = $this->parser->eat(TokenKind::RightParen)->end;

        $filter = null;
        $window = null;

        if ($this->parser->current()?->kind === TokenKind::Filter) {
            $this->parser->next();
            $this->parser->eat(TokenKind::LeftParen);
            $this->parser->eat(TokenKind::Where);
            $filter = $this->parseExpr();
            $this->parser->eat(TokenKind::RightParen);
        }

        if ($this->parser->current()?->kind === TokenKind::Over) {
            $window = $this->parser->window->parseWindowRef();
        }

        $end = $rp;

        if ($filter !== null) {
            $end = $filter->end;
        }

        if ($window !== null) {
            $end = $window->end;
        }

        return new Call(
            name: $name,
            args: $args,
            star: $star,
            distinct: $distinct,
            orderBy: $orderBy,
            filter: $filter,
            window: $window,
            start: $name->start,
            end: $end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseSubquery(): Subquery
    {
        $lp = $this->parser->take()->start;
        $select = $this->parser->select->parseSelect();

        $rp = $this->parser->eat(TokenKind::RightParen)->end;

        return new Subquery(select: $select, start: $lp, end: $rp);
    }

    /**
     * @throws ParseError
     */
    private function parseCase(): CaseExpr
    {
        $kw = $this->parser->take()->start;
        $operand = null;

        if (!($this->parser->current()?->kind === TokenKind::When)) {
            $operand = $this->parseExpr();
        }

        $whens = [];

        while ($this->parser->current()?->kind === TokenKind::When) {
            $consumed = $this->parser->take()->start;
            $cond = $this->parseExpr();
            $this->parser->eat(TokenKind::Then);
            $result = $this->parseExpr();

            $whens[] = new When(
                cond: $cond,
                result: $result,
                start: $consumed,
                end: $result->end,
            );
        }

        $elseExpr = null;

        if ($this->parser->current()?->kind === TokenKind::Else) {
            $this->parser->next();
            $elseExpr = $this->parseExpr();
        }

        $endTok = $this->parser->eat(TokenKind::End)->end;

        return new CaseExpr(
            operand: $operand,
            whens: $whens,
            elseExpr: $elseExpr,
            start: $kw,
            end: $endTok,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseCast(): Cast
    {
        $kw = $this->parser->take()->start;
        $this->parser->eat(TokenKind::LeftParen);
        $expr = $this->parseExpr();
        $this->parser->eat(TokenKind::As);
        $type = $this->parser->parseTypeName();

        $rp = $this->parser->eat(TokenKind::RightParen)->end;

        return new Cast(expr: $expr, type: $type, start: $kw, end: $rp);
    }

    /**
     * Integer literal, or a float when the lexer split a trailing dot
     * ('1.').
     *
     * @throws ParseError
     */
    private function parseInteger(): AbstractExpr
    {
        $next = $this->parser->peekAt(1);

        if ($next !== null && $next->kind === TokenKind::Dot) {
            $consumed = $this->parser->take()->start;
            $this->parser->next();

            return new FloatLiteral(
                value: $this->parser->sqlSpan($consumed, $next->end),
                start: $consumed,
                end: $next->end,
            );
        }

        return $this->parseIntegerLiteral();
    }

    /**
     * @throws ParseError
     */
    private function parseIntegerLiteral(): AbstractExpr
    {
        $consumed = $this->parser->take();

        return new IntegerLiteral(
            value: $consumed->text,
            start: $consumed->start,
            end: $consumed->end,
        );
    }
}
