<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Vacuum extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public ?Name $db,
        public ?AbstractExpr $into,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline(
            'VACUUM',
            $this->db === null ? '' : $this->db->render($f),
            $this->into === null ? '' : 'INTO ' . $f->part($this->into),
        );
    }
}
