<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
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
        $nodes = [];
        $machine = new StateMachine();

        foreach (new Lexer($sql)->tokens() as $token) {
            if ($token->kind !== TokenKind::Semicolon) {
                $machine->accept($token);

                continue;
            }

            // A statement can only end at a semicolon, so this is the
            // one token worth asking about — and the machine, not a
            // flag here, is what knows whether the semicolon ended
            // anything. One inside a trigger body ends a statement of
            // the body, not the CREATE TRIGGER around it.
            if ($machine->atStart()) {
                continue;
            }

            $machine->accept($token);

            if (!$machine->terminated()) {
                continue;
            }

            $nodes[] = $machine->build();
            $machine = new StateMachine();
        }

        if (!$machine->atStart()) {
            $nodes[] = $machine->build();
        }

        return $nodes;
    }
}
