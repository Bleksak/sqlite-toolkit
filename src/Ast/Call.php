<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class Call extends AbstractExpr
{
    /**
     * @param list<AbstractExpr> $args
     * @param list<SortItem> $orderBy
     * @param WindowRef|null $window
     */
    public function __construct(
        public Name $name,
        public array $args,
        public bool $star,
        public ?Distinct $distinct,
        public array $orderBy,
        public ?AbstractExpr $filter,
        public ?AbstractAstNode $window,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $parts = [];
        if ($this->distinct !== null) {
            $parts[] = 'DISTINCT';
        }
        if ($this->star) {
            $parts[] = '*';
        } elseif ($this->args !== []) {
            $parts[] = $f->list($this->args);
        }
        if ($this->orderBy !== []) {
            $parts[] = 'ORDER BY ' . $f->inlineList($this->orderBy);
        }

        $out = $this->name->render($f) . $f->parens($f->inline(...$parts));
        if ($this->filter !== null) {
            $out .= 'FILTER ' . $f->parens('WHERE ' . $f->part($this->filter));
        }
        if ($this->window !== null) {
            $out .= ' OVER ' . $this->window->render($f);
        }

        return $out;
    }
}
