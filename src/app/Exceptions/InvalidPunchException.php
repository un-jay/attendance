<?php

namespace App\Exceptions;

use RuntimeException;

/** 今の状態ではできない打刻をしたとき */
class InvalidPunchException extends RuntimeException {}
