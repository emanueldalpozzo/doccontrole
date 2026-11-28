<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Collaborator = 'collaborator';
    case Reviewer = 'reviewer';
}
