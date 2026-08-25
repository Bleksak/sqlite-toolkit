<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * NULL constraint (a meaningless-but-accepted constraint).
 */
final class NullConstraint extends AstNode implements
    ColumnConstraintInterface {}
