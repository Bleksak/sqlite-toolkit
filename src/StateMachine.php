<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Builds an AST from a token stream.
 *
 * The Parser asks the token stream for tokens and feeds each one to
 * accept(). The machine keeps $currentState — the state object that
 * holds the accumulated parse. When the stream is exhausted, build()
 * finalizes it and returns the AST.
 */
final class StateMachine
{
    private StateInterface $currentState;

    public function __construct()
    {
        $this->currentState = new EmptyQuery();
    }

    /**
     * Feeds one token to the machine; the current state decides the
     * next state.
     *
     * @throws ParseError
     */
    public function accept(Token $token): void
    {
        $this->currentState = $this->currentState->next($token);
    }

    /**
     * Whether nothing has been read yet. A semicolon here separates
     * nothing from nothing and is skipped.
     */
    public function atStart(): bool
    {
        return $this->currentState instanceof EmptyQuery;
    }

    /**
     * Whether the statement just ended: the last token accepted was
     * its trailing semicolon. In a script the next token starts the
     * next statement.
     */
    public function terminated(): bool
    {
        return $this->currentState instanceof StatementEndInterface;
    }

    /**
     * Finalizes the parse and returns the AST. Called exactly once,
     * after the last token has been accepted.
     *
     * @throws ParseError
     */
    public function build(): AbstractAstNode
    {
        return $this->currentState->build();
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
