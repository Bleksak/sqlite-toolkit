<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class WindowFrameUnbounded implements StateInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
        public bool $between,
        public bool $second,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $kind = match ($token->kind) {
            TokenKind::Preceding => FrameBoundKind::UnboundedPreceding,
            TokenKind::Following => FrameBoundKind::UnboundedFollowing,
            default => throw ParseError::unexpected($token),
        };

        return WindowSpecPart::bound(
            $this->host,
            $this->spec,
            new FrameBound(
                kind: $kind,
                expr: null,
                start: $token->start,
                end: $token->end,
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
