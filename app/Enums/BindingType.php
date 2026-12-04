<?php

namespace App\Enums;

enum BindingType: string
{
    case Vehicle = 'vehicle';
    case Staff = 'staff';
    // Visitante sem cadastro no servidor central: nome digitado em visitor_name, sem vehicle/staff.
    case Visitor = 'visitor';
}
