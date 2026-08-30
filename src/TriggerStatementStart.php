<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TriggerStatementStart implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $numbering = $this->trigger->create->numbering;

        return match ($kind) {
            Token::KIND_SELECT => new SelectCoreStart(
                new SelectContext($start, $numbering),
                $end,
            ),
            Token::KIND_VALUES => ValuesQueryHost::begin(
                $numbering,
                $start,
                $end,
            ),
            Token::KIND_INSERT => new InsertStart(
                new InsertContext($start, $numbering, inTrigger: true),
                $end,
            ),
            Token::KIND_REPLACE => new ReplaceStart(
                self::replaceContext($kind, $text, $start, $end, $numbering),
                $end,
            ),
            Token::KIND_UPDATE => new UpdateStart(
                new UpdateContext($start, $numbering, inTrigger: true),
                $end,
            ),
            Token::KIND_DELETE => new DeleteStart(
                new DeleteContext($start, $numbering, inTrigger: true),
                $end,
            ),
            default => throw ParseError::unexpected($text, $start),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private static function replaceContext(
        int $kind,
        string $text,
        int $start,
        int $end,
        ParameterNumbering $numbering,
    ): InsertContext {
        $context = new InsertContext($start, $numbering, inTrigger: true);
        $context->policy = new ConflictPolicy(
            kind: ConflictPolicyKind::Replace,
            start: $start,
            end: $end,
        );

        return $context;
    }
}
