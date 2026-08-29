<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

final class NestedSelect implements StateInterface
{
    public function __construct(
        public SelectHostInterface $host,
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_SELECT) {
            throw ParseError::unexpected($text, $start);
        }

        return new SelectCoreStart(
            new SelectContext(
                start: $start,
                numbering: $this->numbering,
                host: $this->host,
            ),
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete(0);
    }

    public static function begin(
        SelectHostInterface $host,
        ParameterNumbering $numbering,
    ): self {
        return new self($host, $numbering);
    }
}
