<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Rollback extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline(
            'ROLLBACK',
            $this->name === null ? '' : $this->name->render($f),
        );
    }
}
