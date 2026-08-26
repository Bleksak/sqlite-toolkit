<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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
    public function toQuery(string $indent = '    '): string
    {
        $out = $this->name === null
            ? 'ADD CHECK '
            . $this->parens($this->part($this->expr, $indent), $indent)
            : 'ADD CONSTRAINT '
            . $this->name->toQuery($indent)
            . ' CHECK '
            . $this->parens($this->part($this->expr, $indent), $indent);
        if ($this->onConflict !== null) {
            $out .=
                ' ON CONFLICT ' . \strtoupper($this->onConflict->kind->value);
        }

        return $out;
    }
}
