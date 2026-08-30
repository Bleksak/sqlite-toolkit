<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\FrameExclude;
use Bleksak\SqliteToolkit\Lexer\Token;

final class WindowFrameExclude implements StateInterface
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
        if ($kind === Token::KIND_NO) {
            return new WindowFrameExcludeNo($this->host, $this->spec);
        }

        if ($kind === Token::KIND_CURRENT) {
            return new WindowFrameExcludeCurrent($this->host, $this->spec);
        }

        $this->spec->exclude = match ($kind) {
            Token::KIND_GROUP => FrameExclude::Group,
            Token::KIND_TIES => FrameExclude::Ties,
            default => throw ParseError::unexpected($text, $start),
        };

        return new WindowFrameComplete($this->host, $this->spec);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
