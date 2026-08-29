<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TargetTableAs implements StateInterface
{
    public function __construct(
        public TargetTableHostInterface $host,
        public TargetTableContext $target,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new TargetTableAliased(
            $this->host,
            $this->target->withAlias(ExpressionPath::name($token)),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->target->end);
    }
}
