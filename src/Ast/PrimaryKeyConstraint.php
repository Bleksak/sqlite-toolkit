<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class PrimaryKeyConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        /** DESC (no order = false). */
        public bool $desc,
        public ?ConflictPolicy $onConflict,
        public bool $autoincrement,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part('PRIMARY KEY', $indent),
                $this->part($this->desc ? 'DESC' : '', $indent),
                $this->part(
                    $this->onConflict === null
                        ? ''
                        : 'ON CONFLICT '
                        . \strtoupper($this->onConflict->kind->value),
                    $indent,
                ),
                $this->part(
                    $this->autoincrement ? 'AUTOINCREMENT' : '',
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
