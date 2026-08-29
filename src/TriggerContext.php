<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\CreateTrigger;
use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\TriggerEvent;

/** @internal */
final class TriggerContext
{
    public ?TriggerTiming $timing = null;

    public TriggerEvent $event;

    public Name $onTable;

    public ?Name $onTableDb = null;

    public bool $forEachRow = true;

    public ?AbstractExpr $when = null;

    /** @var list<AbstractAstNode&StatementInterface> */
    public array $body = [];

    public function __construct(
        public CreateContext $create,
    ) {}

    public function toCreateTrigger(int $end): CreateTrigger
    {
        return new CreateTrigger(
            db: $this->create->db,
            name: $this->create->name,
            temp: $this->create->temp,
            ifNotExists: $this->create->ifNotExists,
            timing: $this->timing,
            event: $this->event,
            onTable: $this->onTable,
            onTableDb: $this->onTableDb,
            forEachRow: $this->forEachRow,
            when: $this->when,
            body: $this->body,
            start: $this->create->start,
            end: $end,
        );
    }
}
