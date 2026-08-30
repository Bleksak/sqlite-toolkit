<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

final class CreateBody
{
    private function __construct() {}

    public static function of(
        CreateContext $context,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $state = match ($context->kind) {
            CreateKind::Table => new CreateTableStart($context, $start),
            CreateKind::View => new CreateViewStart($context, $start),
            CreateKind::Index => new CreateIndexOn($context, $start),
            CreateKind::VirtualTable => new CreateVirtualUsing(
                $context,
                $start,
            ),
            CreateKind::Trigger => new CreateTriggerStart($context, $start),
        };

        return $state->next($kind, $text, $start, $end);
    }
}
