<?php

use DeptOfScrapyardRobotics\Actuators\FreenoveCase\Enums\FreenoveCaseI2CAddress;
use DeptOfScrapyardRobotics\Displays\SSD1306\Enums\SSD1306I2CAddress;

/*
| conjure('freenove-case') builds the case from default_config, or the config
| named. The expansion board and the OLED share the one bus. The OLED's size
| and the way it scans are the case's own and are not set here.
*/
return [
    'default_config' => 'i2c',
    'configs' => [
        'i2c' => [
            'driver' => 'none',               // native (Linux i2c-dev)
            'device' => '',                   // the bus number: 1 on a Raspberry Pi 5's header
            'slave' => FreenoveCaseI2CAddress::DEFAULT->value,
            'oled' => [
                'enabled' => true,
                'slave' => SSD1306I2CAddress::SAO_GROUNDED->value,
                'contrast' => 191,            // 0 to 255
                'invert_display' => false,
            ],
            'boot_now' => true,
        ],
    ],
];
