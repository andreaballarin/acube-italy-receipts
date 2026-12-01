<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Stato di verifica runtime SWID di un componente (SwidStatus della spec, MF1). */
enum SwidStatus: string
{
    case Ok = 'ok';
    case Mismatch = 'mismatch';
    case NotInstalled = 'not_installed';
    case Invalid = 'invalid';
    case Unreachable = 'unreachable';
}
