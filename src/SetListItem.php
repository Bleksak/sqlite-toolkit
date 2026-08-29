<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SetListItem implements StateInterface
{
    /** @param list<SetItem> $sets */
    public function __construct(
        public SetListHostInterface $host,
        public ParameterNumbering $numbering,
        public int $end,
        public array $sets,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Comma) {
            return new SetListStart(
                $this->host,
                $this->numbering,
                $token->end,
                $this->sets,
            );
        }

        return $this->finished()->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->finished()->build();
    }

    private function finished(): StateInterface
    {
        return $this->host->completeSetList($this->sets);
    }
}
