<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part('VACUUM', $indent),
                $this->part(
                    $this->db === null ? '' : $this->db->toQuery($indent),
                    $indent,
                ),
                $this->part(
                    $this->into === null
                        ? ''
                        : 'INTO ' . $this->part($this->into, $indent),
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
