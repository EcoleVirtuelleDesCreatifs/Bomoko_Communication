<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AqAd from '../Components/AqAd.vue';
import AqMedia from '../Components/AqMedia.vue';
import ArticleCard from '../Components/ArticleCard.vue';
import ChapterHead from '../Components/ChapterHead.vue';
import Crumbs from '../Components/Crumbs.vue';
import FlashBar from '../Components/FlashBar.vue';
import Newsletter from '../Components/Newsletter.vue';
import Pager from '../Components/Pager.vue';
import { fr, kicker, rel } from '../utils';

const props = defineProps({
    mode: { type: String, required: true }, // rubrique | region | afriques
    slug: { type: String, required: true },
    title: { type: String, required: true },
    tagline: { type: String, default: '' },
    articles: { type: Array, default: () => [] },
    pagination: { type: Object, default: null },
    filter: { type: Object, default: null },
    top: { type: Array, default: () => [] },
});

const nav = usePage().props.nav;
const rubLabels = Object.fromEntries((nav?.rubriques || []).map((r) => [r.slug, r.label]));
rubLabels.portraits = 'Portraits';
rubLabels.international = rubLabels.international || 'International';
const regionLabels = Object.fromEntries((nav?.regions || []).map((r) => [r.slug, r.label]));

const baseUrl = computed(() => props.mode === 'rubrique' ? '/rubrique/' + props.slug : props.mode === 'region' ? '/afriques/' + props.slug : '/afriques');
const crumb = computed(() => {
    if (props.mode === 'region') return [{ label: 'Les Afriques', href: '/afriques' }, { label: props.title }];
    return [{ label: props.title }];
});

// Filtres serveur : par région pour une rubrique, par rubrique pour une région ou les Afriques
const filterLabel = (v) => (props.filter?.key === 'region' ? regionLabels[v] : rubLabels[v]) || v;
const chips = computed(() => (props.filter?.options || []).map((o) => ({ ...o, label: filterLabel(o.value),
    href: baseUrl.value + '?' + props.filter.key + '=' + encodeURIComponent(o.value) })));

// « Afficher plus » charge la page suivante (vraie URL ?page=N) et l'ajoute à la liste affichée
const shown = ref(props.articles);
const loadingMore = ref(false);
let pendingBase = null;
watch(() => props.articles, (list) => { shown.value = pendingBase ? pendingBase.concat(list) : list; pendingBase = null; });
const flash = computed(() => props.articles.slice(0, 5).map((a) => ({ text: a.title, url: a.url })));
const lead = computed(() => shown.value[0]);
const grid = computed(() => shown.value.slice(1));
const nextUrl = computed(() => props.pagination?.next || null);
function loadMore() {
    if (!nextUrl.value || loadingMore.value) return;
    loadingMore.value = true;
    pendingBase = shown.value;
    router.get(nextUrl.value, {}, {
        preserveState: true, preserveScroll: true, only: ['articles', 'pagination'],
        onError: () => { pendingBase = null; },
        onCancel: () => { pendingBase = null; },
        onFinish: () => { loadingMore.value = false; },
    });
}

const top5 = computed(() => (props.articles.length >= 3 ? props.articles : props.top).slice().sort((a, b) => b.views - a.views).slice(0, 5));
const kickerMode = computed(() => (props.mode === 'rubrique' ? null : 'rub'));
</script>

<template>
  <FlashBar v-if="slug !== 'tips'" :items="flash" />
  <div class="aq-pagehero"><div class="container-xl">
    <Crumbs :items="crumb" />
    <ChapterHead :title="title" :tagline="tagline" :level="1" />
  </div></div>
  <div class="container-xl"><div class="row g-5"><div class="col-lg-8">
    <nav v-if="chips.length > 1" class="aq-filters" aria-label="Filtrer">
      <Link :href="baseUrl" :aria-current="!filter.value ? 'page' : null" preserve-scroll>Tout<small>{{ filter.total }}</small></Link>
      <Link v-for="c in chips" :key="c.value" :href="c.href" :aria-current="filter.value === c.value ? 'page' : null" rel="nofollow" preserve-scroll>{{ c.label }}<small>{{ c.count }}</small></Link>
    </nav>
    <article v-if="lead" class="aq-lead aq-fade"><Link :href="lead.url">
      <div class="aq-media aq-media--cut aq-media--wide"><AqMedia :a="lead" sizes="(min-width: 1200px) 760px, (min-width: 992px) 66vw, 100vw" /></div>
      <div class="aq-lead__info"><span class="aq-card__place">{{ fr(kicker(lead, kickerMode)) }}</span><h2 class="aq-lead__title">{{ fr(lead.title) }}</h2><p class="aq-lead__text">{{ fr(lead.chapo) }}</p></div></Link></article>
    <p v-else class="aq-empty">Aucun article pour ce filtre. Choisissez « Tout » pour tout afficher.</p>
    <div class="row g-4 mt-1" aria-live="polite">
      <ArticleCard v-for="a in grid" :key="a.id" :a="a" col="col-md-6 aq-fade" :kicker-mode="kickerMode" />
    </div>
    <div class="aq-loadmore"><button v-if="nextUrl" type="button" class="aq-btn aq-btn--outline" :disabled="loadingMore" @click="loadMore">{{ loadingMore ? 'Chargement…' : 'Afficher plus d’articles' }}</button></div>
    <Pager :pagination="pagination" />
  </div>
  <aside class="col-lg-4"><div class="aq-sticky"><div class="aq-side-box"><p class="aq-side-box__title" role="heading" aria-level="2">Les plus lus</p>
    <ol class="aq-top5"><li v-for="a in top5" :key="a.id"><Link :href="a.url"><span>{{ fr(a.title) }}</span></Link></li></ol>
  </div>
  <AqAd slot="pave" variant="pave" /><AqAd slot="sky" variant="sky" /></div></aside>
  </div></div>
  <Newsletter />
</template>
