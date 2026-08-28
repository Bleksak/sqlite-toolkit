<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A state of the parse state machine.
 *
 * Each state holds the accumulated parse for its position in the
 * grammar. Given the next token the state returns the state the
 * machine is in afterwards — the states are the parser. When the
 * stream is exhausted, build() finalizes the parse.
 */
interface StateInterface
{
    /**
     * Consumes $token and returns the state the machine is in
     * afterwards.
     *
     * @throws ParseError
     */
    public function next(Token $token, StateMachine $machine): StateInterface;

    /**
     * Finalizes the parse (the stream is exhausted) and returns the
     * statement.
     *
     * @throws ParseError
     */
    public function build(): StatementInterface;
}
