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
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The expression grammar: precedence-climbing state machine and all atom forms.
 */
final class ExpressionParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    public function parseExpr(
        #[\SensitiveParameter]
        ?Token &$token,
    ): AbstractExpr {
        return $this->parseInfix($token, 1);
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
    private function parseInfix(
        #[\SensitiveParameter]
        ?Token &$token,
        int $minPrec,
    ): AbstractExpr {
        $left = $this->parseOperand($token, $minPrec);

        while (($op = $this->matchInfix($token, $minPrec)) !== null) {
            $left = $this->foldInfix($token, $left, $op);
        }

        return $left;
    }

    /**
     * Recognize the next infix operator binding at or above $minPrec
     * and consume its whole token sequence. NOT NULL, NOT IN,
     * NOT BETWEEN, NOT LIKE, NOT GLOB, NOT REGEXP and NOT MATCH are
     * single operators at the comparison level.
     */
    private function matchInfix(
        #[\SensitiveParameter]
        ?Token &$token,
        int $minPrec,
    ): ?InfixOperator {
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
                $consumed = $this->parser->next($token);
                $null = $this->parser->next($token);

                return new InfixOperator(InfixKind::IsNotNull, end: $null->end);
            }

            $negated = InfixKind::negatedForm($next->kind);

            if ($negated === null) {
                return null;
            }

            $this->parser->next($token);
            $consumed = $this->parser->next($token);

            return new InfixOperator($negated, not: true);
        }

        $kind = InfixKind::of($token->kind, $token->text);

        if ($kind === null || $kind->prec() < $minPrec) {
            return null;
        }

        $consumed = $this->parser->next($token);

        return new InfixOperator($kind, end: $consumed->end);
    }

    /**
     * Fold a recognized, already-consumed operator into $left: either a
     * uniform binary with its right-hand side parsed at one tighter
     * level, or a context-sensitive comparison form.
     *
     * @throws ParseError
     */
    private function foldInfix(
        #[\SensitiveParameter]
        ?Token &$token,
        AbstractExpr $left,
        InfixOperator $op,
    ): AbstractExpr {
        $binary = $op->kind->toBinaryOperator();

        if ($binary !== null) {
            return $this->binary(
                $left,
                $binary,
                $this->parseInfix($token, $op->kind->prec() + 1),
            );
        }

        return match ($op->kind) {
            InfixKind::Is => $this->parseIs($token, $left),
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
            InfixKind::In => $this->parseInExpr($token, $left, $op->not),
            InfixKind::Between => $this->parseBetweenExpr(
                $token,
                $left,
                $op->not,
            ),
            InfixKind::Like => $this->parseLikeExpr(
                $token,
                $left,
                LikeOp::Like,
                $op->not,
            ),
            InfixKind::Glob => $this->parseLikeExpr(
                $token,
                $left,
                LikeOp::Glob,
                $op->not,
            ),
            InfixKind::Regexp => $this->parseLikeExpr(
                $token,
                $left,
                LikeOp::Regexp,
                $op->not,
            ),
            InfixKind::Match => $this->parseLikeExpr(
                $token,
                $left,
                LikeOp::Match,
                $op->not,
            ),
            InfixKind::Collate => $this->parseCollateExpr($token, $left),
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
    private function parseOperand(
        #[\SensitiveParameter]
        ?Token &$token,
        int $minPrec,
    ): AbstractExpr {
        if ($minPrec <= InfixKind::CMP && $token?->kind === TokenKind::Not) {
            $not = $this->parser->next($token);
            $operand = $this->parseInfix($token, InfixKind::CMP);

            return new UnaryExpr(
                op: UnaryOperator::Not,
                operand: $operand,
                start: $not->start,
                end: $operand->end,
            );
        }

        return $this->parseUnary($token);
    }

    /** COLLATE is postfix: the right side is a collation name, not an expression. */
    private function parseCollateExpr(
        #[\SensitiveParameter]
        ?Token &$token,
        AbstractExpr $left,
    ): CollateExpr {
        $name = $this->parser->parseName($token);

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
    private function parseInExpr(
        #[\SensitiveParameter]
        ?Token &$token,
        AbstractExpr $left,
        bool $not,
    ): InExpr {
        $rhs = $this->parseInRhs($token);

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
        #[\SensitiveParameter]
        ?Token &$token,
        AbstractExpr $left,
        bool $not,
    ): BetweenExpr {
        $low = $this->parseInfix($token, InfixKind::COLLATE);
        $this->parser->eat($token, TokenKind::And);
        $high = $this->parseInfix($token, InfixKind::COLLATE);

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
        #[\SensitiveParameter]
        ?Token &$token,
        AbstractExpr $left,
        LikeOp $op,
        bool $not,
    ): LikeExpr {
        $right = $this->parseInfix($token, InfixKind::COLLATE);
        $escape = null;

        if ($token?->kind === TokenKind::Escape) {
            $this->parser->next($token);
            $escape = $this->parseInfix($token, InfixKind::COLLATE);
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
    private function parseIs(
        #[\SensitiveParameter]
        ?Token &$token,
        AbstractExpr $left,
    ): IsExpr {
        $not = $token?->kind === TokenKind::Not;

        if ($not) {
            $this->parser->next($token);
        }

        if ($token?->kind === TokenKind::Distinct) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::From);
            $right = $this->parseInfix($token, InfixKind::COLLATE);

            return new IsExpr(
                left: $left,
                right: $right,
                mode: $not ? IsMode::Is : IsMode::IsNot,
                start: $left->start,
                end: $right->end,
            );
        }

        if ($token?->kind === TokenKind::Null) {
            $null = $this->parser->next($token);

            return new IsExpr(
                left: $left,
                right: null,
                mode: $not ? IsMode::NotNull : IsMode::IsNull,
                start: $left->start,
                end: $null->end,
            );
        }

        $right = $this->parseInfix($token, InfixKind::COLLATE);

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
    public function parseUnary(
        #[\SensitiveParameter]
        ?Token &$token,
    ): AbstractExpr {
        if ($token !== null && $token->kind === TokenKind::Plus) {
            $consumed = $this->parser->next($token);
            $operand = $this->parseUnary($token);

            return new UnaryExpr(
                op: UnaryOperator::Plus,
                operand: $operand,
                start: $consumed->start,
                end: $operand->end,
            );
        }

        if ($token !== null && $token->kind === TokenKind::Minus) {
            $consumed = $this->parser->next($token);
            $operand = $this->parseUnary($token);

            return new UnaryExpr(
                op: UnaryOperator::Minus,
                operand: $operand,
                start: $consumed->start,
                end: $operand->end,
            );
        }

        if ($token !== null && $token->kind === TokenKind::BitNot) {
            $consumed = $this->parser->next($token);
            $operand = $this->parseUnary($token);

            return new UnaryExpr(
                op: UnaryOperator::BitNot,
                operand: $operand,
                start: $consumed->start,
                end: $operand->end,
            );
        }

        return $this->parseAtom($token);
    }

    /**
     * @throws ParseError
     */
    private function parseAtom(
        #[\SensitiveParameter]
        ?Token &$token,
    ): AbstractExpr {
        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($token->kind === TokenKind::LeftParen) {
            if ($this->parser->peekAt(1)?->kind === TokenKind::Select) {
                return $this->parseSubquery($token);
            }

            return $this->parseParen($token);
        }

        if ($token->kind === TokenKind::Integer) {
            return $this->parseInteger($token);
        }

        if ($token->kind === TokenKind::Real) {
            $consumed = $this->parser->next($token);

            return new FloatLiteral(
                value: $consumed->text,
                start: $consumed->start,
                end: $consumed->end,
            );
        }

        if ($token->kind === TokenKind::Blob) {
            $consumed = $this->parser->next($token);

            return new BlobLiteral(
                hex: $consumed->blobHex(),
                start: $consumed->start,
                end: $consumed->end,
            );
        }

        if ($token->kind === TokenKind::Null) {
            $consumed = $this->parser->next($token);

            return new NullLiteral(
                start: $consumed->start,
                end: $consumed->end,
            );
        }

        if ($token->kind === TokenKind::StringLiteral) {
            return $this->parseStringLiteral($token);
        }

        if (
            $token->kind === TokenKind::Case
            && (
                $this->parser->peekAt(1)?->kind === TokenKind::When
                || $this->parser->isName($this->parser->peekAt(1))
                && $this->parser->peekAt(2)?->kind === TokenKind::When
            )
        ) {
            return $this->parseCase($token);
        }

        if ($token->kind === TokenKind::Cast) {
            return $this->parseCast($token);
        }

        if ($token->kind === TokenKind::Exists) {
            $kw = $this->parser->next($token);
            $this->parser->eat($token, TokenKind::LeftParen);
            $select = $this->parser->select->parseSelect($token);
            $rp = $this->parser->eat($token, TokenKind::RightParen);

            return new Exists(
                select: $select,
                start: $kw->start,
                end: $rp->end,
            );
        }

        if ($token->kind->isCtimeKeyword()) {
            $consumed = $this->parser->next($token);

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
            $consumed = $this->parser->next($token);

            return $this->parser->parameter($consumed);
        }

        if ($this->parser->isExprName($token)) {
            if ($token->kind === TokenKind::Identifier) {
                $word = $token->word();

                if ($word === 'true' || $word === 'false') {
                    $consumed = $this->parser->next($token);

                    return new IntegerLiteral(
                        value: $word === 'true' ? '1' : '0',
                        start: $consumed->start,
                        end: $consumed->end,
                    );
                }
            }

            $name = $this->parser->parseName($token);

            if ($token?->kind === TokenKind::LeftParen) {
                return $this->parseCall($token, $name);
            }

            return $this->parseDotPath($token, $name);
        }

        throw $this->parser->error('expected expression', $token);
    }

    /**
     * Parenthesized expression: grouping for a single expression, a Vector
     * when comma-separated.
     *
     * @throws ParseError
     */
    private function parseParen(
        #[\SensitiveParameter]
        ?Token &$token,
    ): AbstractExpr {
        $lp = $this->parser->next($token);
        $first = $this->parseExpr($token);

        if ($token?->kind === TokenKind::Comma) {
            $items = [$first];

            while ($token?->kind === TokenKind::Comma) {
                $this->parser->next($token);
                $items[] = $this->parseExpr($token);
            }

            $rp = $this->parser->eat($token, TokenKind::RightParen);

            return new Vector(items: $items, start: $lp->start, end: $rp->end);
        }

        $this->parser->eat($token, TokenKind::RightParen);

        return $first;
    }

    /**
     * @throws ParseError
     */
    private function parseInRhs(
        #[\SensitiveParameter]
        ?Token &$token,
    ): InRhsInterface {
        if ($token !== null && $token->kind === TokenKind::LeftParen) {
            $consumed = $this->parser->next($token);

            if ($token?->kind === TokenKind::Select) {
                $select = $this->parser->select->parseSelect($token);
                $rp = $this->parser->eat($token, TokenKind::RightParen);

                return new InSelect(
                    select: $select,
                    start: $consumed->start,
                    end: $rp->end,
                );
            }

            $items = [];

            if ($token?->kind === TokenKind::RightParen) {
                // empty list: IN ()
            } else {
                $items[] = $this->parseExpr($token);

                while ($token?->kind === TokenKind::Comma) {
                    $consumed = $this->parser->next($token);
                    $items[] = $this->parseExpr($token);
                }
            }

            $rp = $this->parser->eat($token, TokenKind::RightParen);

            return new InList(
                items: $items,
                start: $consumed->start,
                end: $rp->end,
            );
        }

        // Table or table-valued function
        $name = $this->parser->parseName($token);
        $db = null;

        if (
            $token?->kind === TokenKind::Dot
            && $this->parser->isName($this->parser->peekAt(1))
        ) {
            $this->parser->next($token);
            $db = $name;
            $name = $this->parser->parseName($token);
        }

        $funcArgs = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $this->parser->next($token);

            if ($token?->kind === TokenKind::RightParen) {
                // f()
            } else {
                $funcArgs[] = $this->parseExpr($token);

                while ($token?->kind === TokenKind::Comma) {
                    $this->parser->next($token);
                    $funcArgs[] = $this->parseExpr($token);
                }
            }

            $this->parser->eat($token, TokenKind::RightParen);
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
    private function parseStringLiteral(
        #[\SensitiveParameter]
        ?Token &$token,
    ): StringLiteral {
        $consumed = $this->parser->next($token);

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
    private function parseDotPath(
        #[\SensitiveParameter]
        ?Token &$token,
        Name $first,
    ): DotPath {
        $parts = [$first];

        while (
            $token?->kind === TokenKind::Dot
            && $this->parser->isName($this->parser->peekAt(1))
        ) {
            if (\count($parts) >= 3) {
                throw $this->parser->error('too many dots in path');
            }

            $this->parser->next($token);
            $parts[] = $this->parser->parseName($token);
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
    private function parseCall(
        #[\SensitiveParameter]
        ?Token &$token,
        Name $name,
    ): Call {
        $this->parser->eat($token, TokenKind::LeftParen);
        $star = false;
        $distinct = null;
        $args = [];

        if (!($token?->kind === TokenKind::RightParen)) {
            if ($token?->kind === TokenKind::Distinct) {
                $this->parser->next($token);
                $distinct = Distinct::Distinct;
            } elseif ($token?->kind === TokenKind::All) {
                $this->parser->next($token);
                $distinct = Distinct::All;
            } else {
            }

            if ($token?->kind === TokenKind::Star) {
                $this->parser->next($token);
                $star = true;
            } else {
                $args[] = $this->parseExpr($token);

                while ($token?->kind === TokenKind::Comma) {
                    $this->parser->next($token);
                    $args[] = $this->parseExpr($token);
                }
            }
        }

        $orderBy = [];

        if ($token?->kind === TokenKind::Order) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::By);
            $orderBy = $this->parser->select->parseSortItems($token);
        }

        $rp = $this->parser->eat($token, TokenKind::RightParen);

        $filter = null;
        $window = null;

        if ($token?->kind === TokenKind::Filter) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::LeftParen);
            $this->parser->eat($token, TokenKind::Where);
            $filter = $this->parseExpr($token);
            $this->parser->eat($token, TokenKind::RightParen);
        }

        if ($token?->kind === TokenKind::Over) {
            $window = $this->parser->window->parseWindowRef($token);
        }

        $end = $rp->end;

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
    private function parseSubquery(
        #[\SensitiveParameter]
        ?Token &$token,
    ): Subquery {
        $lp = $this->parser->next($token);
        $select = $this->parser->select->parseSelect($token);
        $rp = $this->parser->eat($token, TokenKind::RightParen);

        return new Subquery(select: $select, start: $lp->start, end: $rp->end);
    }

    /**
     * @throws ParseError
     */
    private function parseCase(#[\SensitiveParameter] ?Token &$token): CaseExpr
    {
        $kw = $this->parser->next($token);
        $operand = null;

        if (!($token?->kind === TokenKind::When)) {
            $operand = $this->parseExpr($token);
        }

        $whens = [];

        while ($token !== null && $token->kind === TokenKind::When) {
            $consumed = $this->parser->next($token);
            $cond = $this->parseExpr($token);
            $this->parser->eat($token, TokenKind::Then);
            $result = $this->parseExpr($token);

            $whens[] = new When(
                cond: $cond,
                result: $result,
                start: $consumed->start,
                end: $result->end,
            );
        }

        $elseExpr = null;

        if ($token?->kind === TokenKind::Else) {
            $this->parser->next($token);
            $elseExpr = $this->parseExpr($token);
        }

        $endTok = $this->parser->eat($token, TokenKind::End);

        return new CaseExpr(
            operand: $operand,
            whens: $whens,
            elseExpr: $elseExpr,
            start: $kw->start,
            end: $endTok->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseCast(#[\SensitiveParameter] ?Token &$token): Cast
    {
        $kw = $this->parser->next($token);
        $this->parser->eat($token, TokenKind::LeftParen);
        $expr = $this->parseExpr($token);
        $this->parser->eat($token, TokenKind::As);
        $type = $this->parser->parseTypeName($token);
        $rp = $this->parser->eat($token, TokenKind::RightParen);

        return new Cast(
            expr: $expr,
            type: $type,
            start: $kw->start,
            end: $rp->end,
        );
    }

    /**
     * Integer literal, or a float when the lexer split a trailing dot
     * ('1.').
     *
     * @throws ParseError
     */
    private function parseInteger(
        #[\SensitiveParameter]
        ?Token &$token,
    ): AbstractExpr {
        $next = $this->parser->peekAt(1);

        if ($next !== null && $next->kind === TokenKind::Dot) {
            $consumed = $this->parser->next($token);
            $this->parser->next($token);

            return new FloatLiteral(
                value: $this->parser->sqlSpan($consumed->start, $next->end),
                start: $consumed->start,
                end: $next->end,
            );
        }

        return $this->parseIntegerLiteral($token);
    }

    /**
     * @throws ParseError
     */
    private function parseIntegerLiteral(
        #[\SensitiveParameter]
        ?Token &$token,
    ): AbstractExpr {
        $consumed = $this->parser->next($token);

        return new IntegerLiteral(
            value: $consumed->text,
            start: $consumed->start,
            end: $consumed->end,
        );
    }
}
