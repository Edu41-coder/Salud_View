<?php

namespace Modulos\Citas\Policies;

use App\Policies\PoliticaDeCentro;

/**
 * Las ausencias del personal las registra el administrador de su centro.
 */
class BloqueoPolicy extends PoliticaDeCentro {}
