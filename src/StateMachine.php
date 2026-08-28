<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Runs the states over a token stream and returns what they build.
 *
 * A state holds the accumulated parse for its position in the grammar
 * and answers each token with the state that follows it, so running the
 * machine is that loop and nothing else. The loop lives here rather
 * than in the Parser so the state can be a local: a token then reaches
 * the state that consumes it without a method call and a property read
 * on the way, which over a whole script is worth about 3%.
 */
final class StateMachine
{
    /**
     * Runs the states over $chunks and returns one node per statement.
     *
     * Statements are separated by semicolons; empty ones are skipped
     * and the last one need not be terminated.
     *
     * @param \Generator<int, list<Token>, mixed, mixed> $chunks
     *
     * @return list<AbstractAstNode>
     *
     * @throws ParseError
     */
    public static function run(\Generator $chunks): array
    {
        $nodes = [];
        /** @var StateInterface $state */
        $state = new EmptyQuery();

        // A chunk at a time from the lexer, a token at a time to the
        // states: the inner loop is the parse, and the outer one only
        // spares the generator a suspend per token.
        foreach ($chunks as $chunk) {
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

    /** The error for a token that is not accepted in this state. */
    public static function unexpected(Token $token): ParseError
    {
        return new ParseError(
            \sprintf('near "%s": syntax error', $token->text),
            $token->start,
            $token->text,
        );
    }

    /** The error for a stream that ends mid-statement. */
    public static function incomplete(int $offset): ParseError
    {
        return new ParseError('incomplete input', $offset);
    }
}
