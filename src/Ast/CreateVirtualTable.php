<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Lexer\Token\TokenInterface;

final readonly class CreateVirtualTable extends AbstractAstNode implements
    StatementInterface
{
    /** @param list<TokenInterface> $args opaque argument tokens, as written */
    public function __construct(
        public ?Name $db,
        public Name $name,
        public bool $temp,
        public bool $ifNotExists,
        public Name $module,
        public array $args,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
