<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\DoUpdate;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\Upsert;
use Bleksak\SqliteParser\Lexer\Token;

final class InsertUpsertSet extends AbstractStatement
{
    /** @param list<SetItem> $sets */
    public function __construct(
        public InsertContext $context,
        public UpsertContext $upsert,
        public array $sets,
        public int $setEnd,
        public int $end,
        public ?AbstractExpr $where = null,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_WHERE && $this->where === null) {
            return ExpressionState::operand(
                new ExpressionStack(
                    new UpsertUpdateWhereHost(
                        $this->context,
                        $this->upsert,
                        $this->sets,
                        $this->setEnd,
                    ),
                    $this->context->numbering,
                ),
                $end,
            );
        }

        return $this->done()->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->done()->statement();
    }

    private function done(): InsertUpsertDone
    {
        $this->context->upserts[] = new Upsert(
            target: $this->upsert->target,
            targetWhere: $this->upsert->targetWhere,
            action: new DoUpdate(
                sets: $this->sets,
                where: $this->where,
                start: $this->setEnd,
                end: $this->end,
            ),
            start: $this->upsert->start,
            end: $this->end,
        );

        return new InsertUpsertDone(
            $this->context,
            $this->upsert->targeted,
            $this->end,
        );
    }
}
