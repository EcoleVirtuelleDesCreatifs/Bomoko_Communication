@extends('admin.layout')
@section('title', 'Paramètres du site')
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}" data-guard id="settingsForm">
  @csrf @method('PUT')
  <ul class="nav nav-tabs mb-3" role="tablist">
    @foreach(['general' => 'Général', 'contact' => 'Coordonnées', 'presence' => 'Pays', 'social' => 'Réseaux', 'seo' => 'SEO et mesure', 'legal' => 'Mentions légales'] as $k => $l)
      <li class="nav-item" role="presentation"><button role="tab" aria-controls="t-{{ $k }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#t-{{ $k }}" type="button">{{ $l }}</button></li>
    @endforeach
  </ul>
  <div class="tab-content card-a mb-3">
    <div class="tab-pane fade show active" id="t-general">
      <div class="row"><div class="col-md-6"><x-admin.input name="site_name" label="Nom du site" :value="$s['site_name']" required /></div><div class="col-md-6"><x-admin.input name="title_suffix" label="Suffixe des titres" :value="$s['title_suffix']" help="Ajouté à la fin de chaque balise title." /></div></div>
      <x-admin.textarea name="site_description" label="Présentation courte (pied de page, données structurées)" :value="$s['site_description']" rows="2" />
      <div class="row">
        <div class="col-md-6"><label class="form-label">Image de partage par défaut (1200 × 630)</label><img id="ogP" src="{{ media_url($s['default_og_image']) }}" class="img-prev d-block mb-2" alt=""><input type="file" name="og_file" aria-label="Image de partage par défaut" class="form-control" accept="image/*" data-preview="#ogP"></div>
        <div class="col-md-6"><label class="form-label">Kit média (PDF)</label>
          @if($s['kit_media'])<p class="small"><a href="{{ media_url($s['kit_media']) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf me-1"></i>Kit actuel</a></p><x-admin.check name="remove_kit" label="Retirer le kit média" />@endif
          <input type="file" name="kit_file" aria-label="Kit média (PDF)" class="form-control" accept="application/pdf"><div class="form-text">Affiché sur la page Contact et dans le pied de page.</div></div>
      </div>
    </div>
    <div class="tab-pane fade" id="t-contact">
      <div class="row">
        <div class="col-md-4"><x-admin.input name="phone_display" label="Téléphone (affiché)" :value="$s['phone_display']" /></div>
        <div class="col-md-4"><x-admin.input name="phone_tel" label="Téléphone (format international)" :value="$s['phone_tel']" placeholder="+2250700000000" /></div>
        <div class="col-md-4"><x-admin.input name="whatsapp" label="Numéro WhatsApp" :value="$s['whatsapp']" placeholder="2250700000000" help="Chiffres uniquement, avec l'indicatif." /></div>
        <div class="col-md-6"><x-admin.input name="email" type="email" label="E-mail principal" :value="$s['email']" required /></div>
        <div class="col-md-6"><x-admin.input name="notify_email" type="email" label="E-mail de réception des demandes" :value="$s['notify_email']" help="Seule adresse prévenue des demandes de contact et des mouvements de la newsletter." /></div>
        <div class="col-md-6"><x-admin.input name="email_presse" type="email" label="E-mail presse et partenariats" :value="$s['email_presse']" /></div>
        <div class="col-md-6"><x-admin.input name="email_rh" type="email" label="E-mail candidatures" :value="$s['email_rh']" /></div>
        <div class="col-md-6"><x-admin.input name="address" label="Adresse" :value="$s['address']" /></div>
        <div class="col-md-6"><x-admin.input name="city" label="Ville, pays" :value="$s['city']" /></div>
        <div class="col-md-4"><x-admin.input name="opening_hours" label="Horaires" :value="$s['opening_hours']" /></div>
        <div class="col-md-4"><x-admin.input name="geo_lat" label="Latitude (carte)" :value="$s['geo_lat']" /></div>
        <div class="col-md-4"><x-admin.input name="geo_lng" label="Longitude (carte)" :value="$s['geo_lng']" /></div>
        <div class="col-12"><x-admin.input name="booking_url" type="url" label="Lien de prise de rendez-vous (Calendly, Google Agenda…)" :value="$s['booking_url']" help="Vide : le visiteur propose lui-même une date et une heure sur la page Contact." /></div>
      </div>
    </div>
    <div class="tab-pane fade" id="t-presence">
      <x-admin.textarea name="countries" label="Pays où BOMOKO a des références ou une présence" :value="$s['countries'] ?: implode(PHP_EOL, \App\Support\Presence::DEFAULTS)" rows="10" help="Un pays par ligne, celui du siège en premier. Le nombre et la liste se mettent à jour sur l'accueil et les pages Agence, Expertises et Références." />
      <div class="alert alert-warning small mb-0">Après un changement, il reste deux choses à faire : traduire les nouvelles phrases dans <a href="{{ route('admin.translations.index', ['statut' => 'missing']) }}" class="alert-link">Version anglaise</a> (elles y apparaissent après une visite des pages anglaises), et remplacer la carte de la page Agence, qui est une image.</div>
    </div>
    <div class="tab-pane fade" id="t-social">
      <p class="text-muted small">Un réseau laissé vide n'est pas affiché. Les profils renseignés sont aussi déclarés à Google (sameAs).</p>
      <div class="row">@foreach(['linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'x' => 'X (Twitter)', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $k => $l)<div class="col-md-6"><x-admin.input :name="$k" type="url" :label="$l" :value="$s[$k]" placeholder="https://" /></div>@endforeach</div>
    </div>
    <div class="tab-pane fade" id="t-seo">
      <div class="row">
        <div class="col-md-4"><x-admin.input name="ga4_id" label="Google Analytics 4" :value="$s['ga4_id']" placeholder="G-XXXXXXXXXX" help="Chargé seulement après accord du visiteur (bandeau cookies)." /></div>
        <div class="col-md-4"><x-admin.input name="gsc_verification" label="Google Search Console" :value="$s['gsc_verification']" help="Code de la balise de validation (vous pouvez coller la balise entière)." /></div>
        <div class="col-md-4"><x-admin.input name="bing_verification" label="Bing Webmaster Tools" :value="$s['bing_verification']" /></div>
      </div>
      <x-admin.textarea name="head_scripts" label="Code supplémentaire dans le &lt;head&gt; (pixel LinkedIn, Meta…)" :value="$s['head_scripts']" rows="4" class="font-monospace small" help="Réservé aux administrateurs. Attention : ce code est inséré tel quel sur toutes les pages." />
    </div>
    <div class="tab-pane fade" id="t-legal">
      <div class="row">
        <div class="col-md-4"><x-admin.input name="legal_form" label="Forme juridique" :value="$s['legal_form']" placeholder="SAS" /></div>
        <div class="col-md-4"><x-admin.input name="capital" label="Capital (FCFA)" :value="$s['capital']" /></div>
        <div class="col-md-4"><x-admin.input name="rccm" label="RCCM" :value="$s['rccm']" /></div>
        <div class="col-md-4"><x-admin.input name="idu" label="Identifiant unique (IDU)" :value="$s['idu']" /></div>
        <div class="col-md-4"><x-admin.input name="ncc" label="Compte contribuable (NCC)" :value="$s['ncc']" /></div>
        <div class="col-md-4"><x-admin.input name="artci_ref" label="Référence ARTCI (déclaration ou autorisation)" :value="$s['artci_ref']" help="Affichée dans la politique de confidentialité. Vide : rien n'est affiché." /></div>
        <div class="col-md-12"><x-admin.input name="legal_address" label="Siège social (adresse légale)" :value="$s['legal_address']" help="Adresse déclarée au RCCM. L'adresse des bureaux se règle dans l'onglet Coordonnées." /></div>
        <div class="col-md-8"><x-admin.input name="publication_director" label="Directeur de la publication" :value="$s['publication_director']" /></div>
        <div class="col-12"><x-admin.input name="host_info" label="Hébergeur (nom, adresse, téléphone)" :value="$s['host_info']" placeholder="Nom, adresse, pays" /></div>
      </div>
    </div>
  </div>
  <button class="btn btn-brun"><i class="bi bi-check2 me-1"></i>Enregistrer les paramètres</button>
</form>
<form method="post" action="{{ route('admin.settings.mail') }}" class="card-a mt-4">@csrf
  <h2><i class="bi bi-envelope-check"></i>Vérifier l'envoi des e-mails</h2>
  <p class="text-muted small mb-3">Envoie un e-mail d'essai à <strong>{{ \App\Support\AdminNotifier::recipients()[0] }}</strong>, l'adresse qui reçoit les demandes du site.</p>
  <button class="btn btn-light"><i class="bi bi-send me-1"></i>Envoyer un e-mail d'essai</button>
</form>
@endsection
