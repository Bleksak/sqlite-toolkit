<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class WindowFrameBound implements StateInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
        public bool $between,
        public bool $second,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_UNBOUNDED) {
            return new WindowFrameUnbounded(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
            );
        }

        if ($kind === Token::KIND_CURRENT) {
            return new WindowFrameCurrent(
                $this->host,
                $this->spec,
                $this->between,
                $this->second,
                $start,
            );
        }

        return ExpressionState::operand(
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
        )->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->spec->start);
    }
}
