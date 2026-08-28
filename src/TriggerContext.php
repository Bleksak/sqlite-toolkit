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

    /**
     * The event the trigger fires on. Not nullable and not defaulted: it is
     * read only from states reached after it is set, and PHP will not
     * let it be read before then.
     */
    public TriggerEvent $event;

    /**
     * The table the trigger watches. Not nullable and not defaulted: it is
     * read only from states reached after it is set, and PHP will not
     * let it be read before then.
     */
    public Name $onTable;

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
