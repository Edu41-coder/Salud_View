<?php

namespace Modulos\Citas\Policies;

use App\Policies\PoliticaDeCentro;

/**
 * Los horarios los gestiona el administrador del centro al que pertenecen.
 */
class HorarioPolicy extends PoliticaDeCentro {}
