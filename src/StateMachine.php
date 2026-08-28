<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Builds an AST from a token stream.
 *
 * The Parser asks the token stream for tokens and feeds each one to
 * accept(). The machine keeps $currentState — the state object that
 * holds the accumulated parse — and $tempAst, a stack of in-flight
 * partial results. When the stream is exhausted, build() finalizes
 * the parse and returns the AST.
 */
final class StateMachine
{
    private StateInterface $currentState;

    /**
     * The in-flight partial results: tokens and completed fragments
     * that the current construct attaches as it builds. The top of
     * the stack is the fragment currently in flight.
     *
     * @var list<Token|AbstractAstNode>
     */
    private array $tempAst = [];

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
        // The current state decides the next state.
    }

    /**
     * Finalizes the parse and returns the AST. Called exactly once,
     * after the last token has been accepted.
     *
     * @throws ParseError
     */
    public function build(): StatementInterface
    {
        throw new \LogicException('not implemented yet');
    }
}
