<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return \implode("\n", [
            'ALTER TABLE'
                . "\n"
                . $f->block(
                    ($this->db === null ? '' : $this->db->render($f) . '.')
                        . $this->table->render($f),
                ),
            $this->action->render($f),
        ]);
    }
}
