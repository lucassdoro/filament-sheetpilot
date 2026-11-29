<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

class ContactResource
{
    public static bool $canCreate = true;

    public static function canCreate(): bool
    {
        return static::$canCreate;
    }
}
