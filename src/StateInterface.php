<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * @api A state of the parse state machine.
 *
 * Each state holds the accumulated parse for its position in the
 * grammar. When the machine accepts a token, the current state
 * decides the next state — the states are the parser.
 */
interface StateInterface {}
