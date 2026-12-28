<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $messages = ContactMessage::query()
            ->when($request->statut, fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->where('status', '!=', 'spam'))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('organization', 'like', "%$s%")->orWhere('message', 'like', "%$s%")))
            ->latest()->paginate(25)->withQueryString();
        $counts = ContactMessage::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $lastId = ContactMessage::max('id');
        return view('admin.messages.index', compact('messages', 'counts', 'lastId'));
    }

    public function show(ContactMessage $message)
    {
        if ($message->status === 'new') {
            $message->update(['status' => 'read']);
        }
        return view('admin.messages.show', compact('message'));
    }

    public function update(Request $request, ContactMessage $message)
    {
        $message->update($request->validate([
            'status' => 'required|in:' . implode(',', array_keys(ContactMessage::STATUSES)),
            'notes' => 'nullable|string|max:5000',
        ]));
        return back()->with('status', 'Demande mise à jour.');
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();
        return redirect()->route('admin.messages.index')->with('status', 'Demande supprimée.');
    }

    /** Vide la liste ; s'arrête à la dernière demande affichée, pour ne pas effacer celle arrivée entre-temps. */
    public function clear(Request $request)
    {
        $data = $request->validate(['last_id' => 'required|integer']);
        $n = ContactMessage::where('id', '<=', $data['last_id'])->delete();
        return redirect()->route('admin.messages.index')->with('status', "Demandes supprimées : {$n}.");
    }

    public function export()
    {
        $rows = ContactMessage::latest()->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Statut', 'Nom', 'Structure', 'Type', 'E-mail', 'Téléphone', 'Expertise', 'Budget', 'Échéance', 'Rendez-vous proposé', 'Message', 'Notes'], ';');
            foreach ($rows as $m) {
                fputcsv($out, csv_safe([$m->created_at->format('d/m/Y H:i'), $m->statusLabel(), $m->name, $m->organization, $m->structureLabel(), $m->email, $m->phone, $m->expertise, $m->budget, $m->deadline, $m->meetingLabel(), $m->message, $m->notes]), ';');
            }
            fclose($out);
        }, 'demandes-bomoko-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
