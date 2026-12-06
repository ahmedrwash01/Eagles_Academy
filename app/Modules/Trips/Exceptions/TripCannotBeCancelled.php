<?php

declare(strict_types=1);

namespace App\Modules\Trips\Exceptions;

use DomainException;

final class TripCannotBeCancelled extends DomainException {}
