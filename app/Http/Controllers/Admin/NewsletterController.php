<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function index(Request $request)
    {
        $subscribers = NewsletterSubscriber::query()
            ->when($request->q, fn ($q, $s) => $q->where('email', 'like', "%$s%"))
            ->when($request->statut, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(30)->withQueryString();
        $active = NewsletterSubscriber::where('status', 'active')->count();
        $month = NewsletterSubscriber::where('status', 'active')->where('created_at', '>=', now()->subDays(30))->count();
        return view('admin.newsletter.index', compact('subscribers', 'active', 'month'));
    }

    public function store(Request $request)
    {
        $emails = preg_split('/[\s,;]+/', (string) $request->validate(['emails' => 'required|string|max:20000'])['emails']);
        $n = 0;
        foreach (array_filter($emails) as $e) {
            if (filter_var($e, FILTER_VALIDATE_EMAIL)) {
                NewsletterSubscriber::firstOrCreate(['email' => strtolower($e)], ['source' => 'import']);
                $n++;
            }
        }
        return back()->with('status', "$n adresse(s) importée(s).");
    }

    public function destroy(NewsletterSubscriber $subscriber)
    {
        $subscriber->delete();
        return back()->with('status', 'Abonné·e supprimé·e.');
    }

    public function export()
    {
        $rows = NewsletterSubscriber::where('status', 'active')->orderBy('email')->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['E-mail', 'Inscription', 'Source', 'Lien de désinscription'], ';');
            foreach ($rows as $s) {
                fputcsv($out, csv_safe([$s->email, $s->created_at->format('d/m/Y'), $s->source, route('newsletter.unsubscribe', $s->token)]), ';');
            }
            fclose($out);
        }, 'newsletter-bomoko-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
