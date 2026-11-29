<?php

namespace LucasDoro\SheetPilot;

use LucasDoro\SheetPilot\Concerns\CanStopImport;

class EnhancedDefaultRelationshipImport extends DefaultRelationshipImport
{
    use CanStopImport;
}
