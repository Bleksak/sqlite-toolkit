<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;

final readonly class CreateTrigger extends AbstractAstNode implements
    StatementInterface
{
    /** @param list<StatementInterface> $body */
    public function __construct(
        public ?Name $db,
        public Name $name,
        public bool $temp,
        public bool $ifNotExists,
        public ?TriggerTiming $timing,
        public TriggerEvent $event,
        public Name $onTable,
        public ?Name $onTableDb,
        public bool $forEachRow,
        public ?AbstractExpr $when,
        public array $body,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
