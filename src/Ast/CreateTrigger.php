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

    /**
     * @param list<string|StatementInterface> $body
     */
    public static function create(
        string|Name $name,
        TriggerEvent $event,
        string|Name $onTable,
        string|Name|null $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
        string|TriggerTiming|null $timing = null,
        string|Name|null $onTableDb = null,
        bool $forEachRow = false,
        string|int|float|AbstractExpr|null $when = null,
        array $body = [],
    ): self {
        return new self(
            name: Coerce::name($name),
            event: $event,
            onTable: Coerce::name($onTable),
            db: Coerce::nameOrNull($db),
            temp: $temp,
            ifNotExists: $ifNotExists,
            timing: Coerce::enumOrNull($timing, TriggerTiming::class),
            onTableDb: Coerce::nameOrNull($onTableDb),
            forEachRow: $forEachRow,
            when: Coerce::exprOrNull($when),
            body: Coerce::statements($body),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [
            \implode(' ', \array_filter([
                'CREATE',
                $this->temp ? 'TEMP' : '',
                'TRIGGER',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $this->indented(
                ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
                    . $this->name->toQuery($indent),
                $indent,
            ),
        ];
        $head =
            (
                $this->timing === null
                    ? ''
                    : \strtoupper($this->timing->value) . ' '
            ) . $this->event->toQuery($indent);
        $lines[] =
            $head
            . ' ON'
            . "\n"
            . $this->indented(
                (
                    $this->onTableDb === null
                        ? ''
                        : $this->onTableDb->toQuery($indent) . '.'
                )
                    . $this->onTable->toQuery($indent),
                $indent,
            );
        if ($this->forEachRow) {
            $lines[] = 'FOR EACH ROW';
        }
        if ($this->when !== null) {
            $lines[] =
                'WHEN'
                . "\n"
                . $this->indented($this->when->toQuery($indent), $indent);
        }
        $lines[] =
            'BEGIN'
            . "\n"
            . $this->indented(
                \implode("\n", \array_map(
                    static fn(StatementInterface $stmt): string => (
                        \rtrim($stmt->toQuery($indent)) . ';'
                    ),
                    $this->body,
                )),
                $indent,
            )
            . "\nEND";

        return \implode("\n", $lines);
    }
}
