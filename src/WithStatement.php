<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteToolkit\Lexer\Token;

final class WithStatement
{
    private function __construct() {}

    public static function of(
        CteContext $context,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_SELECT => new SelectCoreStart(
                self::selectContext($context),
                $end,
            ),
            Token::KIND_INSERT => new InsertStart(
                self::insertContext($context),
                $end,
            ),
            Token::KIND_REPLACE => new ReplaceStart(
                self::replaceContext($context, $kind, $text, $start, $end),
                $end,
            ),
            Token::KIND_UPDATE => new UpdateStart(
                self::updateContext($context),
                $end,
            ),
            Token::KIND_DELETE => new DeleteStart(
                self::deleteContext($context),
                $end,
            ),
            default => throw ParseError::unexpected($text, $start),
        };
    }

    private static function selectContext(CteContext $context): SelectContext
    {
        $select = new SelectContext($context->start, $context->numbering);
        $select->ctes = $context->ctes;
        $select->recursive = $context->recursive;

        return $select;
    }

    private static function insertContext(CteContext $context): InsertContext
    {
        return new InsertContext(
            $context->start,
            $context->numbering,
            $context->ctes,
            $context->recursive,
        );
    }

    private static function replaceContext(
        CteContext $context,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): InsertContext {
        $insert = self::insertContext($context);
        $insert->policy = new ConflictPolicy(
            kind: ConflictPolicyKind::Replace,
            start: $start,
            end: $end,
        );

        return $insert;
    }

    private static function updateContext(CteContext $context): UpdateContext
    {
        return new UpdateContext(
            $context->start,
            $context->numbering,
            $context->ctes,
            $context->recursive,
        );
    }

    private static function deleteContext(CteContext $context): DeleteContext
    {
        return new DeleteContext(
            $context->start,
            $context->numbering,
            $context->ctes,
            $context->recursive,
        );
    }
}
