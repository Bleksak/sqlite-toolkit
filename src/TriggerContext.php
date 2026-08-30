<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\CreateTrigger;
use Bleksak\SqliteToolkit\Ast\Enum\TriggerTiming;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Ast\TriggerEvent;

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
