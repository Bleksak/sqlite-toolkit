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
        $over = $this->parser->advance();
        $spec = null;
        $name = null;

        if ($this->parser->peek()?->kind === TokenKind::LeftParen) {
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
        $lp = $this->parser->expect(TokenKind::LeftParen);
        $base = null;
        $partitionBy = [];
        $orderBy = [];
        $frame = null;

        $first = $this->parser->peek();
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
            $token = $this->parser->peek();

            if ($token?->kind === TokenKind::Partition) {
                $this->parser->advance();
                $this->parser->expect(TokenKind::By);
                $partitionBy[] = $this->parser->expression->parseExpr();

                while ($this->parser->peek()?->kind === TokenKind::Comma) {
                    $this->parser->advance();
                    $partitionBy[] = $this->parser->expression->parseExpr();
                }
            } elseif ($token?->kind === TokenKind::Order) {
                $this->parser->advance();
                $this->parser->expect(TokenKind::By);
                $orderBy = $this->parser->select->parseSortItems();
            } elseif ($token?->kind === TokenKind::RightParen) {
                break;
            } else {
                $frame = $this->parseFrame();
                break;
            }
        }

        $rp = $this->parser->expect(TokenKind::RightParen);

        return new WindowSpec(
            base: $base,
            partitionBy: $partitionBy,
            orderBy: $orderBy,
            frame: $frame,
            start: $lp->start,
            end: $rp->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseFrame(): Frame
    {
        $startTok = $this->parser->peek();

        if ($startTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $kind = null;

        if ($startTok->kind === TokenKind::Range) {
            $this->parser->advance();
            $kind = FrameKind::Range;
        } elseif ($startTok->kind === TokenKind::Rows) {
            $this->parser->advance();
            $kind = FrameKind::Rows;
        } elseif ($startTok->kind === TokenKind::Groups) {
            $this->parser->advance();
            $kind = FrameKind::Groups;
        }

        if ($this->parser->peek()?->kind === TokenKind::Between) {
            $this->parser->advance();
            $bound = $this->parseFrameBound();
            $this->parser->expect(TokenKind::And);
            $end = $this->parseFrameBound();
        } else {
            $bound = $this->parseFrameBound();
            $end = null;
        }

        $exclude = null;
        $excludeEnd = null;

        if ($this->parser->peek()?->kind === TokenKind::Exclude) {
            $this->parser->advance();
            $token = $this->parser->advance();
            $excludeEnd = $token->end;

            if ($token->kind === TokenKind::No) {
                $excludeEnd = $this->parser->expect(TokenKind::Others)->end;
                $exclude = FrameExclude::NoOthers;
            } elseif ($token->kind === TokenKind::All) {
                $exclude = FrameExclude::NoOthers;
            } elseif ($token->kind === TokenKind::Current) {
                $excludeEnd = $this->parser->expect(TokenKind::Row)->end;
                $exclude = FrameExclude::CurrentRow;
            } elseif ($token->kind === TokenKind::Group) {
                $exclude = FrameExclude::Group;
            } elseif ($token->kind === TokenKind::Ties) {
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
        $token = $this->parser->peek();

        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($token->kind === TokenKind::Unbounded) {
            $this->parser->advance();
            $dir = $this->parser->advance();
            $last = $dir;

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
                end: $last->end,
            );
        }

        if ($token->kind === TokenKind::Current) {
            $this->parser->advance();
            $last = $this->parser->expect(TokenKind::Row);

            return new FrameBound(
                kind: FrameBoundKind::CurrentRow,
                expr: null,
                start: $token->start,
                end: $last->end,
            );
        }

        $expr = $this->parser->expression->parseExpr();
        $dir = $this->parser->advance();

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
