<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class IndexHint extends AbstractAstNode
{
    public function __construct(
        public bool $notIndexed,
        public ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $this->notIndexed || $this->name === null
            ? 'NOT INDEXED'
            : 'INDEXED BY ' . $this->name->render($f);
    }
}
