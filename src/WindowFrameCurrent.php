<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class WindowFrameCurrent implements StateInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
        public bool $between,
        public bool $second,
        public int $boundStart,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Row) {
            throw ParseError::unexpected($token);
        }

        return WindowSpecPart::bound(
            $this->host,
            $this->spec,
            new FrameBound(
                kind: FrameBoundKind::CurrentRow,
                expr: null,
                start: $this->boundStart,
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
