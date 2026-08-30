<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class WindowFrameAnd implements StateInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_AND) {
            throw ParseError::unexpected($text, $start);
        }

        return new WindowFrameBound($this->host, $this->spec, true, true);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
