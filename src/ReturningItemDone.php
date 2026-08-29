<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

final class ReturningItemDone extends AbstractReturningItem
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return $this->endOfList($token);
    }
}
