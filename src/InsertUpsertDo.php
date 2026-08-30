<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\DoNothing;
use Bleksak\SqliteToolkit\Ast\Upsert;
use Bleksak\SqliteToolkit\Lexer\Token;

final class InsertUpsertDo implements StateInterface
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
        if ($kind === Token::KIND_NOTHING) {
            $this->context->upserts[] = new Upsert(
                target: $this->upsert->target,
                targetWhere: $this->upsert->targetWhere,
                action: new DoNothing(start: $this->end, end: $end),
                start: $this->upsert->start,
                end: $end,
            );

            return new InsertUpsertDone(
                $this->context,
                $this->upsert->targeted,
                $end,
            );
        }

        if ($kind !== Token::KIND_UPDATE) {
            throw ParseError::unexpected($text, $start);
        }

        return new InsertUpsertUpdate($this->context, $this->upsert, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
