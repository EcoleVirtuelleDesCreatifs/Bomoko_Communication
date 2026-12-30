@php $o = \App\Support\Veille\Notice::OFFICIAL[$t->officialStatus()]; $rc = ['direct' => 'done', 'partial' => 'scheduled', 'partner' => 'scheduled', 'verify' => 'draft', 'off' => 'spam'][$t->relevance]; @endphp
<span class="st st-{{ $rc }}">{{ \App\Support\Veille\Scorer::CLASSES[$t->relevance] }}</span>
@if($t->type !== 'other')<span class="st st-draft">{{ $t->typeLabel() }}</span>@endif
@if(!in_array($t->officialStatus(), ['open', 'unknown']))<span class="st st-{{ $o[1] }}">{{ $o[0] }}</span>@endif
@if($t->eligibility !== 'confirm')<span class="st st-{{ \App\Models\Tender::ELIGIBILITY[$t->eligibility][1] }}">{{ \App\Models\Tender::ELIGIBILITY[$t->eligibility][0] }}</span>@endif
