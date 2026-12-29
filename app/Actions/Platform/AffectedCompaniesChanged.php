<?php

namespace App\Actions\Platform;

use RuntimeException;

/** The companies involved are no longer the ones the super admin confirmed, or the ones that were locked. */
final class AffectedCompaniesChanged extends RuntimeException {}
