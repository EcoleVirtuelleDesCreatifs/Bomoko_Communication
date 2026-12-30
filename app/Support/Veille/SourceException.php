<?php

namespace App\Support\Veille;

/** Lecture impossible d'une source, avec une explication affichable dans le tableau de bord. */
class SourceException extends \RuntimeException
{
    /** @param bool $restricted le site refuse la lecture automatique : décision humaine, pas une panne */
    public function __construct(string $message, public readonly bool $restricted = false)
    {
        parent::__construct($message);
    }
}
