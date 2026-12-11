<?php

namespace App\Domain\TruckMarket\Enums;

enum MediaCategory: string
{
    case FRONT = 'old';
    case BACK = 'orqa';
    case LEFT = 'chap';
    case RIGHT = 'ong';
    case CABIN_INTERIOR = 'salon';
    case DASHBOARD = 'panel';
    case ENGINE = 'motor';
    case ENGINE_NUMBER = 'motor_raqami';
    case VIN = 'vin';
    case TIRE = 'shina';
    case FRAME = 'rama';
    case CABIN_EXTERIOR = 'kabina';
    case TRAILER = 'tirkama';
    case DEFECT = 'nuqson';
    case VIDEO_COLD_START = 'video_sovuq_ishga_tushirish';
    case VIDEO_ENGINE_RUNNING = 'video_motor_ishlayotgan';
    case VIDEO_DASHBOARD = 'video_kabina_paneli';
    case VIDEO_DRIVING = 'video_harakatlanayotgan';
}
