<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Pragma extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $name,
        public ?Name $db,
        public ?AbstractExpr $value,
        public ?string $word,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $name =
            ($this->db === null ? '' : $this->db->render($f) . '.')
            . $this->name->render($f);
        if ($this->value !== null) {
            return 'PRAGMA ' . $name . ' = ' . $f->part($this->value);
        }

        return (
            'PRAGMA '
            . $name
            . ($this->word === null ? '' : ' = ' . $this->word)
        );
    }
}
