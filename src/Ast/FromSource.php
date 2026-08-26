<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class FromSource extends AbstractAstNode
{
    /**
     * Exactly one of: name / select / parenTerms.
     *
     * @param list<AbstractExpr> $funcArgs table-valued function args
     * @param list<FromTerm> $parenTerms
     */
    public function __construct(
        public ?Name $name,
        public ?Name $db,
        public array $funcArgs,
        public ?Select $select,
        public array $parenTerms,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        if ($this->select !== null) {
            return $f->parens($this->select);
        }
        if ($this->parenTerms !== []) {
            return $f->parens($f->from($this->parenTerms));
        }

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
