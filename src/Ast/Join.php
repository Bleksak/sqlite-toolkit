<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\JoinType;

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
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part(
                    $this->on === null
                        ? ''
                        : 'ON ' . $this->part($this->on, $indent),
                    $indent,
                ),
                $this->part(
                    $this->using === []
                        ? ''
                        : 'USING ('
                        . \implode(', ', \array_map(
                            static fn(AbstractAstNode $n): string => $n->toQuery(
                                $indent,
                            ),
                            $this->using,
                        ))
                        . ')',
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
