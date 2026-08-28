<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * The body of a CREATE, which differs per kind of object. It starts
 * at the token right after the name.
 *
 * @internal
 */
final class CreateBody
{
    private function __construct() {}

    public static function of(
        CreateContext $context,
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $state = match ($context->kind) {
            CreateKind::Table => new CreateTableStart($context, $token->start),
            CreateKind::View => new CreateViewStart($context, $token->start),
            CreateKind::Index => new CreateIndexOn($context, $token->start),
            CreateKind::VirtualTable => new CreateVirtualUsing(
                $context,
                $token->start,
            ),
            CreateKind::Trigger => new CreateTriggerStart(
                $context,
                $token->start,
            ),
        };

        return $state->next($token, $temporaryAst);
    }
}
