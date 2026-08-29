<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class WindowFrameExclude implements StateInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::No) {
            return new WindowFrameExcludeNo($this->host, $this->spec);
        }

        if ($token->kind === TokenKind::Current) {
            return new WindowFrameExcludeCurrent($this->host, $this->spec);
        }

        $this->spec->exclude = match ($token->kind) {
            TokenKind::Group => FrameExclude::Group,
            TokenKind::Ties => FrameExclude::Ties,
            default => throw ParseError::unexpected($token),
        };

        return new WindowFrameComplete($this->host, $this->spec);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
