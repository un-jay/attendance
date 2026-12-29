<?php

namespace App\Enums;

enum WorkStatus: string
{
    case Off = '勤務外';
    case Working = '出勤中';
    case OnBreak = '休憩中';
    case Finished = '退勤済';
}
