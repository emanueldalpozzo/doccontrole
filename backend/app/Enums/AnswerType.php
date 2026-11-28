<?php

namespace App\Enums;

enum AnswerType: string
{
    case None = 'none';
    case Text = 'text';
    case Ternary = 'ternary';
}
