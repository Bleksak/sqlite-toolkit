<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * @api A state reached by consuming a statement's trailing semicolon.
 *
 * The statement is complete and nothing more may follow it in a
 * single parse; in a script, the next token starts the next
 * statement. A semicolon inside a trigger body never reaches such a
 * state, which is what keeps the body one statement.
 */
interface StatementEndInterface extends StateInterface {}
