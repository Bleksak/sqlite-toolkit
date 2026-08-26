<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Attach extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public AbstractExpr $filename,
        public Name $alias,
        public ?AbstractExpr $key,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline(
            'ATTACH DATABASE',
            $this->filename,
            'AS ' . $this->alias->render($f),
            $this->key === null ? '' : 'KEY ' . $f->part($this->key),
        );
    }
}
