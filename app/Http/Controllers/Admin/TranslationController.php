<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Translation;
use App\Support\I18n\DeepL;
use App\Support\I18n\Translator;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Version anglaise : corriger une traduction, compléter les textes en attente. */
class TranslationController extends Controller
{
    public function index(Request $request, Translator $translator)
    {
        $rows = Translation::orderByDesc('id')->get()->map(fn ($t) => ['hash' => $t->hash, 'source' => $t->source, 'target' => $t->target, 'status' => $t->status, 'path' => $t->path])->keyBy('hash');
        foreach ($translator->file() as $source => $target) {
            $hash = sha1($source);
            if (!$rows->has($hash)) {
                $rows[$hash] = ['hash' => $hash, 'source' => $source, 'target' => $target, 'status' => 'file', 'path' => null];
            }
        }
        $counts = $rows->countBy('status');
        $status = array_key_exists((string) $request->statut, Translation::STATUSES) ? $request->statut : null;
        $q = mb_strtolower(trim((string) $request->q));
        $rows = $rows->when($status, fn ($c) => $c->where('status', $status))
            ->when($q !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower(preg_replace('~</?x\d+/?>~', '', $r['source'] . ' ' . $r['target'])), $q)))->values();
        $page = max(1, (int) $request->query('page', 1));
        $rows = new LengthAwarePaginator($rows->forPage($page, 30), $rows->count(), 30, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('admin.translations.index', ['rows' => $rows, 'counts' => $counts, 'status' => $status, 'deepl' => DeepL::enabled()]);
    }

    public function update(Request $request, string $hash, Translator $translator)
    {
        $source = Translation::where('hash', $hash)->value('source') ?? collect($translator->file())->keys()->first(fn ($s) => sha1($s) === $hash);
        abort_unless($source, 404);
        $data = $request->validate(['target' => ['required', 'string', 'max:10000',
            fn ($a, $v, $fail) => Translator::sameMarks($source, $v) ? null : $fail('Les repères <x1>…</x1>, {0} ou {d0} doivent être les mêmes que dans le texte français.')]], [], ['target' => 'texte anglais']);
        Translation::updateOrCreate(['hash' => $hash], ['source' => $source, 'target' => trim($data['target']), 'status' => 'manual']);
        return back()->with('status', 'Traduction enregistrée.');
    }

    /** Revient à la traduction d'origine, ou retire un texte qui n'est plus utilisé. */
    public function destroy(string $hash)
    {
        Translation::where('hash', $hash)->first()?->delete();
        return back()->with('status', 'Correction retirée.');
    }

    public function auto()
    {
        abort_unless(DeepL::enabled(), 404);
        $n = DeepL::pending(100);
        $left = Translation::where('status', 'missing')->count();
        return back()->with('status', "Textes traduits automatiquement : {$n}." . ($left ? " Restants : {$left}." : ''));
    }
}
