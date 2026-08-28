<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Lexer;

/**
 * @api Runs the states over the input and collects what they build.
 *
 * A state holds the accumulated parse for its position in the grammar
 * and answers each token with the state that follows it, so parsing is
 * that loop and nothing else. The state is a local for the length of
 * it: a token reaches the state that consumes it without a method call
 * and a property read on the way.
 */
final class Parser implements ParserInterface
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
    #[\Override]
    public function parse(string $sql): array
    {
        $nodes = [];
        /** @var StateInterface $state */
        $state = new EmptyQuery();

        // A chunk at a time from the lexer, a token at a time to the
        // states: the inner loop is the parse, and the outer one only
        // spares the generator a suspend per token.
        foreach (new Lexer($sql)->tokenChunks() as $chunk) {
            foreach ($chunk as $token) {
                if ($token->kind !== TokenKind::Semicolon) {
                    $state = $state->next($token);

                    continue;
                }

                // A statement can only end at a semicolon, so this is
                // the one token worth asking about — and the state, not
                // a flag beside it, is what knows whether the semicolon
                // ended anything. One inside a trigger body ends a
                // statement of the body, not the CREATE TRIGGER around
                // it.
                if ($state instanceof EmptyQuery) {
                    continue;
                }

                $state = $state->next($token);

                if (!$state instanceof StatementEndInterface) {
                    continue;
                }

                $nodes[] = $state->build();
                $state = new EmptyQuery();
            }
        }

        if (!$state instanceof EmptyQuery) {
            $nodes[] = $state->build();
        }

        return $nodes;
    }
}
