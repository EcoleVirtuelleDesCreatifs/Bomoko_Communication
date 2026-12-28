<?php

namespace App\Mail;

use App\Support\Veille\Config;
use App\Support\Veille\Runner;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** Liste hebdomadaire des appels d'offres. */
class TenderDigestMail extends Mailable
{
    public array $groups;
    public int $total;
    public int $more;
    public string $heading;

    /** @param array<int, string> $broken sources illisibles */
    public function __construct(Collection $tenders, public array $broken = [], bool $all = false)
    {
        $this->total = $tenders->count();
        $this->more = max(0, $this->total - Runner::MAIL_MAX);
        [$high, $other] = $tenders->take(Runner::MAIL_MAX)->partition(fn ($t) => $t->score >= Config::HIGH);
        $this->groups = array_filter(['À regarder en priorité' => $high, 'À vérifier' => $other], fn ($g) => $g->isNotEmpty());
        $this->heading = match ($this->total) {
            0 => "Aucune nouvelle offre cette semaine",
            1 => $all ? "1 appel d'offres ouvert" : "1 nouvel appel d'offres",
            default => $this->total . ($all ? " appels d'offres ouverts" : " nouveaux appels d'offres"),
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[' . Config::NAME . '] ' . $this->heading . ' – ' . now()->format('d/m/Y'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.tender-digest', text: 'emails.tender-digest-text');
    }
}
