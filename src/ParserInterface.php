<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

/**
 * @api Turns SQL into AST nodes.
 *
 * The Parser is the one that does it; this exists so that a caller can
 * put something in front of it, which in practice means a cache.
 */
interface ParserInterface
{
    /**
     * Parses SQL and returns what it holds: the statements of a
     * script, a single statement, or a single bare expression.
     *
     * @return list<AbstractAstNode>
     *
     * @throws ParseError
     */
    public function parse(string $sql): array;
}
