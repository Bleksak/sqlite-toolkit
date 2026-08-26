<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class IsExpr extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $left,
        /** null for the ISNULL / NOTNULL / IS [NOT] NULL forms */
        public ?AbstractExpr $right,
        public IsMode $mode,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return match ($this->mode) {
            IsMode::Is => $f->inline($this->left, 'IS', $this->right),
            IsMode::IsNot => $f->inline($this->left, 'IS NOT', $this->right),
            IsMode::IsNull => $f->inline($this->left, 'IS NULL'),
            IsMode::NotNull => $f->inline($this->left, 'IS NOT NULL'),
        };
    }
}
