<?php

namespace App\Http\Controllers;

use App\Support\Veille\Runner;
use Illuminate\Http\Response;

/**
 * Adresse appelée tous les quarts d'heure par le planificateur de l'hébergeur, qui ne sait ouvrir que des pages web.
 * Publique mais sans effet pour un curieux : elle n'affiche rien d'interne et n'avance la recherche que si elle est due, une seule à la fois.
 */
class RadarPassageController extends Controller
{
    public function __invoke(): Response
    {
        app()->terminating(fn () => rescue(fn () => Runner::work(), report: true));     // après la réponse
        return response('Radar appelé.', 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
    }
}
