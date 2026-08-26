<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Select extends AbstractAstNode implements
    StatementInterface
{
    /**
     * @param list<Cte> $ctes from WITH
     */
    public function __construct(
        public array $ctes,
        public bool $recursive,
        public SelectOpInterface $body,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $lines = [];
        if ($this->ctes !== []) {
            $lines[] =
                ($this->recursive ? 'WITH RECURSIVE' : 'WITH')
                . "\n"
                . $f->block($f->list($this->ctes));
        }
        $lines[] = $this->body->render($f);

        return \implode("\n", $lines);
    }
}
