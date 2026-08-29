<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class WindowSpecStart implements StateInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (
            $this->spec->base === null
            && $this->spec->partitionBy === []
            && $this->spec->orderBy === []
            && Token::isName($token->kind)
            && !WindowSpecPart::starts($token)
        ) {
            $this->spec->base = ExpressionPath::name($token);

            return new self($this->host, $this->spec);
        }

        return (
            WindowSpecPart::next(
                $this->host,
                $this->spec,
                $token,
            ) ?? throw ParseError::unexpected($token)
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
