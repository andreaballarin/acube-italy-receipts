<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Stato di un PEM presso l'Agenzia delle Entrate. */
enum PEMStatus: string
{
    /** Wire value "new": PEM creato ma non ancora registrato (case "New" collide con la keyword PHP). */
    case Created = 'new';
    case Registered = 'registered';
    case Activated = 'activated';
    case Online = 'online';
    case Offline = 'offline';
    case Discarded = 'discarded';
    case Error = 'error';
}
