<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class AddCheckAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public ?Name $name,
        public AbstractExpr $expr,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $out = $this->name === null
            ? 'ADD CHECK ' . $f->parens($this->expr)
            : 'ADD CONSTRAINT '
            . $this->name->render($f)
            . ' CHECK '
            . $f->parens($this->expr);
        if ($this->onConflict !== null) {
            $out .=
                ' ON CONFLICT ' . \strtoupper($this->onConflict->kind->value);
        }

        return $out;
    }
}
