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
    public function parseWindowRef(
        #[\SensitiveParameter]
        ?Token &$token,
    ): WindowRef {
        $over = $this->parser->next($token);
        $spec = null;
        $name = null;

        if ($token?->kind === TokenKind::LeftParen) {
            $spec = $this->parseWindowSpec($token);
        } else {
            $name = $this->parser->parseName($token);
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
    public function parseWindowSpec(
        #[\SensitiveParameter]
        ?Token &$token,
    ): WindowSpec {
        $lp = $this->parser->eat($token, TokenKind::LeftParen);
        $base = null;
        $partitionBy = [];
        $orderBy = [];
        $frame = null;

        $first = $token;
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
            $base = $this->parser->parseName($token);
        }

        while (true) {
            if ($token?->kind === TokenKind::Partition) {
                $consumed = $this->parser->next($token);
                $this->parser->eat($token, TokenKind::By);
                $partitionBy[] = $this->parser->expression->parseExpr($token);

                while ($token?->kind === TokenKind::Comma) {
                    $consumed = $this->parser->next($token);
                    $partitionBy[] =
                        $this->parser->expression->parseExpr($token);
                }
            } elseif ($token?->kind === TokenKind::Order) {
                $this->parser->next($token);
                $this->parser->eat($token, TokenKind::By);
                $orderBy = $this->parser->select->parseSortItems($token);
            } elseif ($token?->kind === TokenKind::RightParen) {
                break;
            } else {
                $frame = $this->parseFrame($token);
                break;
            }
        }

        $rp = $this->parser->eat($token, TokenKind::RightParen);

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
    private function parseFrame(#[\SensitiveParameter] ?Token &$token): Frame
    {
        $startTok = $token;

        if ($startTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $kind = null;

        if ($startTok->kind === TokenKind::Range) {
            $this->parser->next($token);
            $kind = FrameKind::Range;
        } elseif ($startTok->kind === TokenKind::Rows) {
            $this->parser->next($token);
            $kind = FrameKind::Rows;
        } elseif ($startTok->kind === TokenKind::Groups) {
            $this->parser->next($token);
            $kind = FrameKind::Groups;
        }

        if ($token?->kind === TokenKind::Between) {
            $this->parser->next($token);
            $bound = $this->parseFrameBound($token);
            $this->parser->eat($token, TokenKind::And);
            $end = $this->parseFrameBound($token);
        } else {
            $bound = $this->parseFrameBound($token);
            $end = null;
        }

        $exclude = null;
        $excludeEnd = null;

        if ($token?->kind === TokenKind::Exclude) {
            $this->parser->next($token);
            $consumed = $this->parser->next($token);
            $excludeEnd = $consumed->end;

            if ($consumed->kind === TokenKind::No) {
                $excludeEnd = $this->parser->eat(
                    $token,
                    TokenKind::Others,
                )->end;
                $exclude = FrameExclude::NoOthers;
            } elseif ($consumed->kind === TokenKind::All) {
                $exclude = FrameExclude::NoOthers;
            } elseif ($consumed->kind === TokenKind::Current) {
                $excludeEnd = $this->parser->eat($token, TokenKind::Row)->end;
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
    private function parseFrameBound(
        #[\SensitiveParameter]
        ?Token &$token,
    ): FrameBound {
        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        if ($token->kind === TokenKind::Unbounded) {
            $consumed = $this->parser->next($token);
            $dir = $this->parser->next($token);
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
                start: $consumed->start,
                end: $last->end,
            );
        }

        if ($token->kind === TokenKind::Current) {
            $consumed = $this->parser->next($token);
            $last = $this->parser->eat($token, TokenKind::Row);

            return new FrameBound(
                kind: FrameBoundKind::CurrentRow,
                expr: null,
                start: $consumed->start,
                end: $last->end,
            );
        }

        $expr = $this->parser->expression->parseExpr($token);
        $dir = $this->parser->next($token);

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
