<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;
use Bleksak\SqliteParser\SqlFormatter;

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

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $lines = [
            \implode(' ', \array_filter([
                'CREATE',
                $this->temp ? 'TEMP' : '',
                'TRIGGER',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $f->block(
                ($this->db === null ? '' : $this->db->render($f) . '.')
                    . $this->name->render($f),
            ),
        ];
        $head =
            (
                $this->timing === null
                    ? ''
                    : \strtoupper($this->timing->value) . ' '
            ) . $this->event->render($f);
        $lines[] =
            $head
            . ' ON'
            . "\n"
            . $f->block(
                (
                    $this->onTableDb === null
                        ? ''
                        : $this->onTableDb->render($f) . '.'
                )
                    . $this->onTable->render($f),
            );
        if ($this->forEachRow) {
            $lines[] = 'FOR EACH ROW';
        }
        if ($this->when !== null) {
            $lines[] = $f->clause('WHEN', $this->when);
        }
        $lines[] =
            'BEGIN'
            . "\n"
            . $f->block(\implode("\n", \array_map(
                static fn(StatementInterface $stmt): string => (
                    \rtrim($stmt->render($f)) . ';'
                ),
                $this->body,
            )))
            . "\nEND";

        return \implode("\n", $lines);
    }
}
