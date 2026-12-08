@extends('admin.layout')
@section('title', $redirect->exists ? 'Modifier la redirection' : 'Nouvelle redirection')
@section('content')
<form method="post" action="{{ $redirect->exists ? route('admin.redirections.update', $redirect) : route('admin.redirections.store') }}" class="card-a" style="max-width:720px">
  @csrf @if($redirect->exists) @method('PUT') @endif
  <x-admin.input name="from_path" label="Ancienne adresse" :value="$redirect->from_path" required placeholder="/ancienne-page" help="Chemin seul, ex. <code>/nos-services</code> ou <code>/blog/mon-article</code>." />
  <x-admin.input name="to_url" label="Nouvelle adresse" :value="$redirect->to_url" required placeholder="/expertises" help="Chemin du site (<code>/expertises</code>) ou adresse complète." />
  <x-admin.select name="status_code" label="Type" :options="[301 => '301 – définitive (recommandée)', 302 => '302 – temporaire']" :value="$redirect->status_code" />
  <x-admin.check name="is_active" label="Active" :checked="$redirect->is_active" />
  <button class="btn btn-brun">Enregistrer</button>
</form>
@endsection
