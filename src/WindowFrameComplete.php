<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class WindowFrameComplete implements StateInterface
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
        if ($kind === Token::KIND_EXCLUDE) {
            return new WindowFrameExclude($this->host, $this->spec);
        }

        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->host->completeWindowSpec($this->spec->toWindowSpec($end));
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
