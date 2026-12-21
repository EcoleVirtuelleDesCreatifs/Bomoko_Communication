<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ArticleCard from '../Components/ArticleCard.vue';
import { fr } from '../utils';

const props = defineProps({
    path: { type: String, default: '/' },
    query: { type: String, default: '' },
    suggestions: { type: Array, default: () => [] },
    matches: { type: Array, default: () => [] },
    latest: { type: Array, default: () => [] },
});

const q = ref(props.query);
function search() {
    const term = q.value.trim();
    router.visit('/recherche' + (term ? '?q=' + encodeURIComponent(term) : ''));
}

const shortcuts = [
    { label: 'Politique', href: '/rubrique/politique' },
    { label: 'Économie', href: '/rubrique/economie' },
    { label: 'Sports', href: '/rubrique/sports' },
    { label: 'Société', href: '/rubrique/societe' },
    { label: 'Culture', href: '/rubrique/culture' },
    { label: 'Les Afriques', href: '/afriques' },
    { label: 'Portraits', href: '/portraits' },
    { label: 'Agendas', href: '/agendas' },
];
</script>

<template>
  <section class="aq-404" aria-labelledby="t404"><div class="container-xl">
    <div class="aq-404__grid">
      <div>
        <p class="aq-404__kicker">Erreur 404</p>
        <h1 id="t404" class="aq-404__title">Cette page est introuvable</h1>
        <p class="aq-404__lead">L’adresse <code class="aq-404__path">{{ path }}</code> n’existe pas ou plus : l’article a peut-être été déplacé, ou le lien contient une faute de frappe.</p>

        <div v-if="suggestions.length" class="aq-404__did">
          <p class="aq-404__label">Vouliez-vous dire :</p>
          <Link v-for="s in suggestions" :key="s.url" :href="s.url" class="aq-404__chip aq-404__chip--hot">{{ s.label }} <i class="bi bi-arrow-right" aria-hidden="true"></i></Link>
        </div>

        <form class="aq-searchbar aq-404__search" role="search" @submit.prevent="search">
          <i class="bi bi-search" aria-hidden="true"></i>
          <label class="visually-hidden" for="q404">Rechercher sur Afriquinfos</label>
          <input id="q404" v-model="q" name="q" type="search" placeholder="Rechercher une actualité, un pays, un sujet…">
          <button type="submit" class="aq-btn aq-btn--primary">Rechercher</button>
        </form>

        <div class="aq-404__actions">
          <Link class="aq-btn aq-btn--ink" href="/"><i class="bi bi-house" aria-hidden="true"></i>Retour à l’accueil</Link>
          <Link class="aq-btn aq-btn--outline" href="/contact"><i class="bi bi-envelope" aria-hidden="true"></i>Signaler un lien cassé</Link>
        </div>
      </div>
      <div class="aq-404__art" aria-hidden="true"><span>4</span><span class="aq-404__zero">0</span><span>4</span></div>
    </div>

    <nav class="aq-404__nav" aria-label="Rubriques">
      <Link v-for="s in shortcuts" :key="s.href" :href="s.href" class="aq-404__chip">{{ s.label }}</Link>
    </nav>
  </div></section>

  <section v-if="matches.length" class="aq-section" aria-labelledby="h404m"><div class="container-xl">
    <h2 id="h404m" class="aq-404__h2">Ces articles correspondent peut-être à votre recherche</h2>
    <div class="row g-4">
      <ArticleCard v-for="a in matches" :key="a.id" :a="a" col="col-md-6 col-lg-3" kicker-mode="rub" />
    </div>
  </div></section>

  <section class="aq-section" aria-labelledby="h404l"><div class="container-xl">
    <h2 id="h404l" class="aq-404__h2">À lire en ce moment</h2>
    <div class="row g-4">
      <ArticleCard v-for="a in latest" :key="a.id" :a="a" col="col-md-6 col-lg-4" kicker-mode="rub" />
    </div>
    <p v-if="!latest.length" class="aq-empty">{{ fr('Aucun article publié pour le moment.') }}</p>
  </div></section>
</template>
