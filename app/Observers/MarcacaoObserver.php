<?php

namespace App\Observers;

use App\Models\Marcacao;

class MarcacaoObserver
{
    public function created(Marcacao $marcacao): void {}

    public function updated(Marcacao $marcacao): void {}

    public function deleted(Marcacao $marcacao): void {}
}
