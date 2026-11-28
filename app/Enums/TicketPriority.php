<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';


      public function isHigherThan(self $other): bool
    {
        return $this->weight() > $other->weight();
    }
   
    private function weight() :int 
    {

    return match ($this) {
            self::Low => 1,
            self::Medium => 2,
            self::High => 3,
            self::Urgent => 4,
    };

  
    }



}
