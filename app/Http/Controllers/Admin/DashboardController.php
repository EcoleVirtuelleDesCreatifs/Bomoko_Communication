<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\NotFoundLog;
use App\Models\PageView;
use App\Models\SeoPage;
use App\Support\Seo\SeoAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $from = now()->subDays(29)->startOfDay();
        $prevFrom = now()->subDays(59)->startOfDay();

        $views30 = PageView::where('day', '>=', $from->toDateString())->count();
        $views30prev = PageView::whereBetween('day', [$prevFrom->toDateString(), $from->copy()->subDay()->toDateString()])->count();
        $visitors30 = PageView::where('day', '>=', $from->toDateString())->distinct('visitor')->count('visitor');

        $kpis = [
            'views' => $views30,
            'views_trend' => $views30prev ? round(($views30 - $views30prev) / $views30prev * 100) : null,
            'visitors' => $visitors30,
            'messages_new' => ContactMessage::where('status', 'new')->count(),
            'messages_30' => ContactMessage::where('created_at', '>=', $from)->count(),
            'subscribers' => NewsletterSubscriber::where('status', 'active')->count(),
            'articles' => Article::published()->count(),
            'drafts' => Article::where('status', 'draft')->count(),
        ];
        $chart = $this->daily(30);
        $topPages = PageView::where('day', '>=', $from->toDateString())->select('path', DB::raw('count(*) as n'))
            ->groupBy('path')->orderByDesc('n')->take(8)->get();
        $topRefs = PageView::where('day', '>=', $from->toDateString())->whereNotNull('referrer_host')
            ->select('referrer_host', DB::raw('count(*) as n'))->groupBy('referrer_host')->orderByDesc('n')->take(6)->get();
        $messages = ContactMessage::latest()->take(6)->get();

        // Santé SEO
        $articles = Article::published()->get();
        $avgScore = $articles->count() ? (int) round($articles->avg(fn ($a) => $a->seoScore()['score'])) : null;
        $weak = $articles->filter(fn ($a) => $a->seoScore()['score'] < 60)->count();
        $seoIssues = SeoPage::all()->filter(fn ($p) => !$p->description || mb_strlen($p->description) < 70 || mb_strlen($p->description) > 160)->count();
        $notFound = NotFoundLog::sum('hits');

        return view('admin.dashboard', compact('kpis', 'chart', 'topPages', 'topRefs', 'messages', 'avgScore', 'weak', 'seoIssues', 'notFound'));
    }

    public function stats(Request $request)
    {
        $days = (int) $request->query('jours', 30);
        $days = in_array($days, [7, 30, 90, 365]) ? $days : 30;
        $from = now()->subDays($days - 1)->toDateString();
        $base = fn () => PageView::where('day', '>=', $from);

        $chart = $this->daily($days);
        $totals = ['views' => $base()->count(), 'visitors' => $base()->distinct('visitor')->count('visitor')];
        $pages = $base()->select('path', DB::raw('count(*) as n'), DB::raw('count(distinct visitor) as v'))->groupBy('path')->orderByDesc('n')->take(25)->get();
        $refs = $base()->whereNotNull('referrer_host')->select('referrer_host', DB::raw('count(*) as n'))->groupBy('referrer_host')->orderByDesc('n')->take(15)->get();
        $utm = $base()->whereNotNull('utm_source')->select('utm_source', DB::raw('count(*) as n'))->groupBy('utm_source')->orderByDesc('n')->take(10)->get();
        $devices = $base()->select('device', DB::raw('count(*) as n'))->groupBy('device')->pluck('n', 'device');
        $topArticles = Article::published()->orderByDesc('views')->take(10)->get();
        return view('admin.stats', compact('days', 'chart', 'totals', 'pages', 'refs', 'utm', 'devices', 'topArticles'));
    }

    /** Remet à zéro les visites et les lectures des analyses. Demandes, abonnés et erreurs 404 ne sont pas touchés. */
    public function resetStats()
    {
        PageView::query()->delete();
        DB::table('articles')->update(['views' => 0]);      // sans modifier la date de mise à jour des analyses
        return redirect()->route('admin.stats')->with('status', 'Statistiques remises à zéro.');
    }

    private function daily(int $days): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $rows = PageView::where('day', '>=', $from->toDateString())
            ->select('day', DB::raw('count(*) as n'), DB::raw('count(distinct visitor) as v'))->groupBy('day')->get()
            ->keyBy(fn ($r) => Carbon::parse($r->day)->toDateString());
        $out = [];
        for ($d = $from->copy(); $d->lte(now()); $d->addDay()) {
            $k = $d->toDateString();
            $out[] = ['day' => $k, 'label' => $d->isoFormat('D MMM'), 'views' => (int) ($rows[$k]->n ?? 0), 'visitors' => (int) ($rows[$k]->v ?? 0)];
        }
        return $out;
    }
}
