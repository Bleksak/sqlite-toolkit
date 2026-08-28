<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Lexer;

/**
 * @api Drives the parse: asks the lexer for tokens, feeds each one to
 * the state machine, and collects what the machine builds.
 */
final class Parser
{
    /**
     * Parses SQL and returns what it holds: the statements of a
     * script, a single statement, or a single bare expression — the
     * query builders parse fragments that way to turn them into nodes.
     *
     * Statements are separated by semicolons; empty ones are skipped
     * and the last one need not be terminated.
     *
     * @return list<AbstractAstNode>
     *
     * @throws ParseError
     */
    public function parse(string $sql): array
    {
        return StateMachine::run(new Lexer($sql)->tokenChunks());
    }
}
