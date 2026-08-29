<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

/** @api */
interface ParserInterface
{
    /**
     * @return list<AbstractAstNode>
     * @throws ParseError
     */
    public function parse(string $sql): array;
}
