<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Builds an AST from a token stream.
 *
 * The Parser asks the token stream for tokens and feeds each one to
 * accept(). The machine keeps $currentState — the state object that
 * holds the accumulated parse — and $temporaryAst, the root of the
 * in-progress AST tree. When the stream is exhausted, build()
 * finalizes the tree and returns the AST.
 */
final class StateMachine
{
    private StateInterface $currentState;

    /**
     * The root of the in-progress AST tree — the actual shape being
     * built. Null while the query is empty (nothing to build).
     */
    private ?TemporaryAstNode $temporaryAst = null;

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
        $this->currentState = $this->currentState->next($token, $this);
    }

    /**
     * Finalizes the parse and returns the AST. Called exactly once,
     * after the last token has been accepted.
     *
     * @throws ParseError
     */
    public function build(): StatementInterface
    {
        return $this->currentState->build();
    }

    /**
     * State-facing: installs the root of the in-progress tree.
     * Called once, when the first statement starts.
     */
    public function setRoot(TemporaryAstNode $node): void
    {
        $this->temporaryAst = $node;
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
