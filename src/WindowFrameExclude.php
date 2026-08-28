<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The EXCLUDE of a frame has been consumed; NO OTHERS, CURRENT
 * ROW, GROUP or TIES is expected.
 */
final class WindowFrameExclude implements StateInterface
{
    public function __construct(
        /** Where the finished spec goes. */
        public WindowSpecHostInterface $host,
        /** The spec read so far. */
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::No) {
            return new WindowFrameExcludeNo($this->host, $this->spec);
        }

        if ($token->kind === TokenKind::Current) {
            return new WindowFrameExcludeCurrent($this->host, $this->spec);
        }

        $this->spec->exclude = match ($token->kind) {
            TokenKind::Group => FrameExclude::Group,
            TokenKind::Ties => FrameExclude::Ties,
            default => throw StateMachine::unexpected($token),
        };

        return new WindowFrameComplete($this->host, $this->spec);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->spec->start);
    }
}
