<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteToolkit\Ast\FrameBound;
use Bleksak\SqliteToolkit\Lexer\Token;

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_ROW) {
            throw ParseError::unexpected($text, $start);
        }

        return WindowSpecPart::bound(
            $this->host,
            $this->spec,
            new FrameBound(
                kind: FrameBoundKind::CurrentRow,
                expr: null,
                start: $this->boundStart,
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
