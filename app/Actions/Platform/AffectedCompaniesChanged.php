<?php

namespace App\Actions\Platform;

use RuntimeException;

/** The companies that would lose their last administrator are not the ones the super admin confirmed. */
final class AffectedCompaniesChanged extends RuntimeException {}
