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

/**
 * A CREATE TRIGGER as it is being assembled.
 *
 * @internal
 */
final class TriggerContext
{
    public ?TriggerTiming $timing = null;

    public ?TriggerEvent $event = null;

    public ?Name $onTable = null;

    public ?Name $onTableDb = null;

    /** FOR EACH ROW is the default and the only form. */
    public bool $forEachRow = true;

    public ?AbstractExpr $when = null;

    /** @var list<AbstractAstNode&StatementInterface> */
    public array $body = [];

    public function __construct(
        /** The head of the CREATE. */
        public CreateContext $create,
    ) {}

    public function toCreateTrigger(int $end): CreateTrigger
    {
        $event = Invariant::present($this->event, 'the trigger event');
        $onTable = Invariant::present($this->onTable, 'the trigger table');

        return new CreateTrigger(
            db: $this->create->db,
            name: $this->create->name(),
            temp: $this->create->temp,
            ifNotExists: $this->create->ifNotExists,
            timing: $this->timing,
            event: $event,
            onTable: $onTable,
            onTableDb: $this->onTableDb,
            forEachRow: $this->forEachRow,
            when: $this->when,
            body: $this->body,
            start: $this->create->start,
            end: $end,
        );
    }
}
