<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\DropKind;

final readonly class Drop extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public DropKind $kind,
        public Name $name,
        public ?Name $db,
        public bool $ifExists,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
