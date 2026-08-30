<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\DoUpdate;
use Bleksak\SqliteToolkit\Ast\SetItem;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Ast\Upsert;
use Bleksak\SqliteToolkit\Lexer\Token;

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
