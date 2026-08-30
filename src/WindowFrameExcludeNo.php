<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\FrameExclude;
use Bleksak\SqliteToolkit\Lexer\Token;

final class WindowFrameExcludeNo implements StateInterface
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
        if ($kind !== Token::KIND_OTHERS) {
            throw ParseError::unexpected($text, $start);
        }

        $this->spec->exclude = FrameExclude::NoOthers;

        return new WindowFrameComplete($this->host, $this->spec);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
