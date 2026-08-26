<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class CreateVirtualTable extends AbstractAstNode implements
    StatementInterface
{
    /** @param list<Token> $args opaque argument tokens, as written */
    public function __construct(
        public ?Name $db,
        public Name $name,
        public bool $temp,
        public bool $ifNotExists,
        public Name $module,
        public array $args,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        // The args are opaque tokens, commas included.
        $args = '';
        foreach ($this->args as $token) {
            $args .= $token->kind === TokenKind::Comma
                ? ','
                : ($args === '' ? '' : ' ') . $token->text;
        }
        $module =
            $this->module->render($f) . ($args === '' ? '' : '(' . $args . ')');

        return \implode("\n", [
            \implode(' ', \array_filter([
                'CREATE',
                $this->temp ? 'TEMP' : '',
                'VIRTUAL TABLE',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $f->block(
                ($this->db === null ? '' : $this->db->render($f) . '.')
                    . $this->name->render($f),
            ),
            'USING' . "\n" . $f->block($module),
        ]);
    }
}
