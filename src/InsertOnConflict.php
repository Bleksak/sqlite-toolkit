<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class InsertOnConflict implements StateInterface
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
        if ($kind === Token::KIND_LEFT_PAREN) {
            return SortItemHost::begin(
                new UpsertTargetHost($this->context, $this->upsert),
                [],
                $this->context->numbering,
                $end,
            );
        }

        if ($kind !== Token::KIND_DO) {
            throw ParseError::unexpected($text, $start);
        }

        return new InsertUpsertDo($this->context, $this->upsert, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
