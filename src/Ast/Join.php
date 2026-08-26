<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class Join extends AbstractAstNode
{
    public function __construct(
        public JoinType $type,
        public ?AbstractExpr $on,
        /** @var list<Name> */
        public array $using,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /** The join keyword for this type, e.g. "LEFT JOIN"; '' for comma joins. */
    public function keyword(): string
    {
        return match ($this->type) {
            JoinType::Comma => '',
            JoinType::Inner => 'INNER JOIN',
            JoinType::Cross => 'CROSS JOIN',
            JoinType::Natural => 'NATURAL JOIN',
            JoinType::Left => 'LEFT JOIN',
            JoinType::Right => 'RIGHT JOIN',
            JoinType::Full => 'FULL JOIN',
        };
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline(
            $this->on === null ? '' : 'ON ' . $f->part($this->on),
            $this->using === []
                ? ''
                : 'USING (' . $f->inlineList($this->using) . ')',
        );
    }
}
