<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class WindowOrder implements StateInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::By) {
            throw ParseError::unexpected($token);
        }

        return SortItemHost::begin(
            new WindowOrderHost($this->host, $this->spec),
            [],
            $this->spec->numbering,
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
