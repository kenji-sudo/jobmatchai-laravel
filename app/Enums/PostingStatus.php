<?php

namespace App\Enums;

enum PostingStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
