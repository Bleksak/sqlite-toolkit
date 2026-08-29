<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class AlterTable extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $table,
        public ?Name $db,
        public AlterActionInterface $action,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|Name $table,
        AlterActionInterface $action,
        string|Name|null $db = null,
    ): self {
        return new self(
            table: Coerce::name($table),
            action: $action,
            db: Coerce::nameOrNull($db),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode("\n", [
            'ALTER TABLE'
                . "\n"
                . $this->indented(
                    (
                        $this->db === null
                            ? ''
                            : $this->db->toQuery($indent) . '.'
                    )
                        . $this->table->toQuery($indent),
                    $indent,
                ),
            $this->action->toQuery($indent),
        ]);
    }
}
