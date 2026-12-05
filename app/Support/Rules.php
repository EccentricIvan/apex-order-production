<?php

namespace App\Support;

final class Rules
{
    /** Shared validation rule for money entered as a decimal string. */
    public const MONEY = ['required', 'decimal:0,2', 'numeric', 'min:0.01', 'max:99999999'];
}
