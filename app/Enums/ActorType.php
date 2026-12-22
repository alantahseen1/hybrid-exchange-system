<?php

namespace App\Enums;

enum ActorType: string
{
    case Client = 'client';
    case Staff = 'staff';

    public function label(): string
    {
        return $this === self::Staff ? 'Staff member' : 'Client';
    }
}
