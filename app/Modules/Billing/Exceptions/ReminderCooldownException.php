<?php

declare(strict_types=1);

namespace App\Modules\Billing\Exceptions;

use DomainException;

final class ReminderCooldownException extends DomainException {}
