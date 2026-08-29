<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class NestedSelect implements StateInterface
{
    public function __construct(
        public SelectHostInterface $host,
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Select) {
            throw ParseError::unexpected($token);
        }

        return new SelectCoreStart(
            new SelectContext(
                start: $token->start,
                numbering: $this->numbering,
                host: $this->host,
            ),
            $token->end,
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
