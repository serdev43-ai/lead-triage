<?php

namespace App\Services;

use RuntimeException;

/** Sending again would give the same result: a blocked bot, a wrong address. */
class UndeliverableMessage extends RuntimeException {}
