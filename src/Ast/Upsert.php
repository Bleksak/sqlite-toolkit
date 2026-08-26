<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Upsert extends AbstractAstNode
{
    /**
     * @param list<SortItem> $target
     */
    public function __construct(
        public array $target,
        public ?AbstractExpr $targetWhere,
        public UpsertActionInterface $action,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $head =
            'ON CONFLICT'
            . (
                $this->target === []
                    ? ''
                    : ' (' . $f->inlineList($this->target) . ')'
            )
            . (
                $this->targetWhere === null
                    ? ''
                    : ' WHERE ' . $f->part($this->targetWhere)
            );

        return $head . "\n" . $this->action->render($f);
    }
}
