<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class AlterColumnNullAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $column,
        /** true = SET NOT NULL, false = DROP NOT NULL */
        public bool $notNull,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [
            'ALTER COLUMN'
                . "\n"
                . $this->indented($this->column->toQuery($indent), $indent),
        ];
        if ($this->notNull) {
            $lines[] =
                'SET NOT NULL'
                . (
                    $this->onConflict === null
                        ? ''
                        : ' ON CONFLICT '
                        . \strtoupper($this->onConflict->kind->value)
                );
        } else {
            $lines[] = 'DROP NOT NULL';
        }

        return \implode("\n", $lines);
    }
}
