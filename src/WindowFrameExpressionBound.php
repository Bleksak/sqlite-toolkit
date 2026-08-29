<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Lexer\Token;

final class WindowFrameExpressionBound implements StateInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
        public bool $between,
        public bool $second,
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $kind = match ($kind) {
            Token::KIND_PRECEDING => FrameBoundKind::ExprPreceding,
            Token::KIND_FOLLOWING => FrameBoundKind::ExprFollowing,
            default => throw ParseError::unexpected($text, $start),
        };

        return WindowSpecPart::bound(
            $this->host,
            $this->spec,
            new FrameBound(
                kind: $kind,
                expr: $this->expr,
                start: $this->expr->start,
                end: $end,
            ),
            $this->between,
            $this->second,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
