<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;

final class UpdateOr implements StateInterface
{
    public function __construct(
        public UpdateContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $policy = ConflictPolicyWord::of($kind, $text, $start, $end);

        if ($policy === null) {
            throw ParseError::unexpected($text, $start);
        }

        $this->context->policy = $policy;

        return new TargetTableStart(new UpdateTargetHost($this->context), $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
