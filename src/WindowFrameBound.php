<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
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
        if ($token->kind === TokenKind::Unbounded) {
            return new WindowFrameUnbounded(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
            );
        }

        if ($token->kind === TokenKind::Current) {
            return new WindowFrameCurrent(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
                $token->start,
            );
        }

        return new ExpressionOperand(
            new ExpressionStack($this->spec->numbering),
            new WindowFrameExpressionHost(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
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
