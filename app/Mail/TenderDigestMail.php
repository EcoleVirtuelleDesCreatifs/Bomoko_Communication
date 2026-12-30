<?php

namespace App\Mail;

use App\Support\Veille\Config;
use App\Support\Veille\Runner;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** Liste hebdomadaire des appels d'offres, ou alerte dès qu'une offre prioritaire est trouvée. */
class TenderDigestMail extends Mailable
{
    public array $groups;
    public int $total;
    public int $more;
    public string $heading;

    /**
     * @param array<int, string> $broken sources illisibles
     * @param array<int, string> $notes changement constaté, par numéro d'offre
     */
    public function __construct(Collection $tenders, public array $broken = [], bool $all = false, public bool $alert = false, public bool $reminder = false, public array $notes = [])
    {
        $this->total = $tenders->count();
        $this->more = max(0, $this->total - Runner::MAIL_MAX);
        [$high, $other] = $tenders->take(Runner::MAIL_MAX)->partition(fn ($t) => $t->score >= Config::HIGH);
        $this->groups = array_filter(['À regarder en priorité' => $high, 'À vérifier' => $other], fn ($g) => $g->isNotEmpty());
        if ($notes) {
            $this->groups = ['Changements constatés' => $tenders->take(Runner::MAIL_MAX)];
        }
        if ($reminder) {
            $this->groups = ['Vos offres retenues, par date limite' => $tenders->take(Runner::MAIL_MAX)];
        }
        $this->heading = $notes ? ($this->total > 1 ? "{$this->total} offres suivies ont changé" : '1 offre suivie a changé') : ($reminder ? ($this->total > 1 ? "{$this->total} offres retenues à rendre bientôt" : '1 offre retenue à rendre bientôt') : ($alert ? ($this->total > 1 ? "{$this->total} nouvelles offres prioritaires" : '1 nouvelle offre prioritaire') : $this->weekly($all)));
    }

    private function weekly(bool $all): string
    {
        return match ($this->total) {
            0 => "Aucune nouvelle offre cette semaine",
            1 => $all ? "1 appel d'offres ouvert" : "1 nouvel appel d'offres",
            default => $this->total . ($all ? " appels d'offres ouverts" : " nouveaux appels d'offres"),
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[' . Config::NAME . '] ' . ($this->reminder ? 'Rappel : ' : ($this->alert ? 'Alerte : ' : '')) . $this->heading . ' – ' . now()->format('d/m/Y'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.tender-digest', text: 'emails.tender-digest-text');
    }
}
