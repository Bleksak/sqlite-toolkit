<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;
use Bleksak\SqliteParser\Ast\Frame;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Ast\WindowRef;
use Bleksak\SqliteParser\Ast\WindowSpec;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Window clauses: OVER references, window specifications and frames.
 */
final class WindowParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    /**
     * @throws ParseError
     */
    public function parseWindowRef(): WindowRef
    {
        $over = $this->parser->take();
        $spec = null;
        $name = null;

        if ($this->parser->current()?->kind === TokenKind::LeftParen) {
            $spec = $this->parseWindowSpec();
        } else {
            $name = $this->parser->parseName();
        }

        return new WindowRef(
            spec: $spec,
            name: $name,
            start: $over->start,
            end: $spec->end ?? $name->end ?? $over->end,
        );
    }

    /**
     * @throws ParseError
     */
    public function parseWindowSpec(): WindowSpec
    {
        $lp = $this->parser->eat(TokenKind::LeftParen)->start;
        $base = null;
        $partitionBy = [];
        $orderBy = [];
        $frame = null;

        $first = $this->parser->current();
        $second = $this->parser->peekAt(1);

        if (
            $first?->kind === TokenKind::Identifier
            && (
                $second?->kind === TokenKind::Partition
                || $second?->kind === TokenKind::Order
                || $second?->kind === TokenKind::Rows
                || $second?->kind === TokenKind::Range
                || $second?->kind === TokenKind::Groups
                || $second?->kind === TokenKind::Between
                || $second?->kind === TokenKind::Exclude
                || $second?->kind === TokenKind::RightParen
            )
        ) {
            $base = $this->parser->parseName();
        }

        while (true) {
            if ($this->parser->current()?->kind === TokenKind::Partition) {
                $this->parser->next();
                $this->parser->eat(TokenKind::By);
                $partitionBy[] = $this->parser->expression->parseExpr();

                while ($this->parser->current()?->kind === TokenKind::Comma) {
                    $this->parser->next();
                    $partitionBy[] = $this->parser->expression->parseExpr();
                }
            } elseif ($this->parser->current()?->kind === TokenKind::Order) {
                $this->parser->next();
                $this->parser->eat(TokenKind::By);
                $orderBy = $this->parser->select->parseSortItems();
            } elseif (
                $this->parser->current()?->kind === TokenKind::RightParen
            ) {
                break;
            } else {
                $frame = $this->parseFrame();
                break;
            }
        }

        $rp = $this->parser->eat(TokenKind::RightParen)->end;

        return new WindowSpec(
            base: $base,
            partitionBy: $partitionBy,
            orderBy: $orderBy,
            frame: $frame,
            start: $lp,
            end: $rp,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseFrame(): Frame
    {
        $startTok = $this->parser->current();

        if ($startTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $kind = null;

        if ($startTok->kind === TokenKind::Range) {
            $this->parser->next();
            $kind = FrameKind::Range;
        } elseif ($startTok->kind === TokenKind::Rows) {
            $this->parser->next();
            $kind = FrameKind::Rows;
        } elseif ($startTok->kind === TokenKind::Groups) {
            $this->parser->next();
            $kind = FrameKind::Groups;
        }

        if ($this->parser->current()?->kind === TokenKind::Between) {
            $this->parser->next();
            $bound = $this->parseFrameBound();
            $this->parser->eat(TokenKind::And);
            $end = $this->parseFrameBound();
        } else {
            $bound = $this->parseFrameBound();
            $end = null;
        }

        $exclude = null;
        $excludeEnd = null;

        if ($this->parser->current()?->kind === TokenKind::Exclude) {
            $this->parser->next();
            $consumed = $this->parser->take();
            $excludeEnd = $consumed->end;

            if ($consumed->kind === TokenKind::No) {
                $next = $this->parser->current();
                \assert($next instanceof Token);
                $excludeEnd = $next->end;
                $this->parser->eat(TokenKind::Others);
                $exclude = FrameExclude::NoOthers;
            } elseif ($consumed->kind === TokenKind::All) {
                $exclude = FrameExclude::NoOthers;
            } elseif ($consumed->kind === TokenKind::Current) {
                $next = $this->parser->current();
                \assert($next instanceof Token);
                $excludeEnd = $next->end;
                $this->parser->eat(TokenKind::Row);
                $exclude = FrameExclude::CurrentRow;
            } elseif ($consumed->kind === TokenKind::Group) {
                $exclude = FrameExclude::Group;
            } elseif ($consumed->kind === TokenKind::Ties) {
                $exclude = FrameExclude::Ties;
            }
        }

        $endOffset = $bound->end;

        if ($end !== null) {
            $endOffset = $end->end;
        }

        if ($excludeEnd !== null) {
            $endOffset = $excludeEnd;
        }

        return new Frame(
            kind: $kind,
            start: $bound,
            end: $end,
            exclude: $exclude,
            startOffset: $startTok->start,
            endOffset: $endOffset,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseFrameBound(): FrameBound
    {
        $token = $this->parser->current();

        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($token->kind === TokenKind::Unbounded) {
            $this->parser->next();
            $dir = $this->parser->take();

            $kind = match (true) {
                $dir->kind === TokenKind::Following
                    => FrameBoundKind::UnboundedFollowing,
                $dir->kind === TokenKind::Preceding
                    => FrameBoundKind::UnboundedPreceding,
                default => throw $this->parser->error(
                    'expected PRECEDING or FOLLOWING',
                    $dir,
                ),
            };

            return new FrameBound(
                kind: $kind,
                expr: null,
                start: $token->start,
                end: $dir->end,
            );
        }

        if ($token->kind === TokenKind::Current) {
            $this->parser->next();

            $last = $this->parser->eat(TokenKind::Row)->end;

            return new FrameBound(
                kind: FrameBoundKind::CurrentRow,
                expr: null,
                start: $token->start,
                end: $last,
            );
        }

        $expr = $this->parser->expression->parseExpr();
        $dir = $this->parser->take();

        $kind = match (true) {
            $dir->kind === TokenKind::Following
                => FrameBoundKind::ExprFollowing,
            $dir->kind === TokenKind::Preceding
                => FrameBoundKind::ExprPreceding,
            default => throw $this->parser->error(
                'expected PRECEDING or FOLLOWING',
                $dir,
            ),
        };

        return new FrameBound(
            kind: $kind,
            expr: $expr,
            start: $expr->start,
            end: $dir->end,
        );
    }
}
