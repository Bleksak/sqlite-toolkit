<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class WindowSpecStart implements StateInterface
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
        if (
            $this->spec->base === null
            && $this->spec->partitionBy === []
            && $this->spec->orderBy === []
            && Token::isName($kind)
            && !WindowSpecPart::starts($kind, $text, $start, $end)
        ) {
            $this->spec->base = ExpressionPath::name(
                $kind,
                $text,
                $start,
                $end,
            );

            return new self($this->host, $this->spec);
        }

        return (
            WindowSpecPart::next(
                $this->host,
                $this->spec,
                $kind,
                $text,
                $start,
                $end,
            ) ?? throw ParseError::unexpected($text, $start)
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
