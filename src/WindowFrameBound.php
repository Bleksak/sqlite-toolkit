<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class WindowFrameBound implements StateInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
        public bool $between,
        public bool $second,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_UNBOUNDED) {
            return new WindowFrameUnbounded(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
            );
        }

        if ($token->kind === Token::KIND_CURRENT) {
            return new WindowFrameCurrent(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
                $token->start,
            );
        }

        return new ExpressionOperand(
            new ExpressionStack(
                new WindowFrameExpressionHost(
                    $this->host,
                    $this->spec,
                    $this->between,
                    $this->second,
                ),
                $this->spec->numbering,
            ),
            $this->spec->start,
        )->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
