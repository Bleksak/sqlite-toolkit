<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class InsertUpsertUpdate implements StateInterface
{
    public function __construct(
        public InsertContext $context,
        public UpsertContext $upsert,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_SET) {
            throw ParseError::unexpected($text, $start);
        }

        return new SetListStart(
            new UpsertSetHost($this->context, $this->upsert, $end),
            $this->context->numbering,
            $end,
            [],
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
