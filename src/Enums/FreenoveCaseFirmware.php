<?php

namespace DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums;

/**
 * The version strings Freenove's boards answer with. The FNK0100 board sits at the same address with other
 * registers, so it is known by name and refused at boot.
 */
enum FreenoveCaseFirmware: string
{
    case FNK0107_V1_0 = '20251015_V1.0';
    case FNK0107_V2_1 = '20251125_V2.1';
    case FNK0100_V1_0 = '20250317_V1.0';
    case FNK0100_V1_1 = '20250724_V1.1';

    /** Whether this package's registers are this board's. */
    public function supported(): bool
    {
        return $this === self::FNK0107_V1_0 || $this === self::FNK0107_V2_1;
    }

    /** The product the firmware is for: FNK0107 or FNK0100. */
    public function board(): string
    {
        return substr($this->name, 0, 7);
    }
}
