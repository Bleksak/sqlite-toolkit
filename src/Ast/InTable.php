<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class InTable extends AbstractAstNode implements InRhsInterface
{
    public function __construct(
        public ?Name $name,
        public ?Name $db,
        /** @var list<AbstractExpr> */
        public array $funcArgs,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        if ($this->name === null) {
            return '';
        }

        $name =
            ($this->db === null ? '' : $this->db->render($f) . '.')
            . $this->name->render($f);

        return $this->funcArgs === []
            ? $name
            : $name . $f->parens($f->list($this->funcArgs));
    }
}
