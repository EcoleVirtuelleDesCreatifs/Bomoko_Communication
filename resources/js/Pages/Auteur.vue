<script setup>
import ArticleCard from '../Components/ArticleCard.vue';
import Crumbs from '../Components/Crumbs.vue';
import Newsletter from '../Components/Newsletter.vue';
import Pager from '../Components/Pager.vue';
import { fr, initials } from '../utils';

defineProps({
    author: { type: Object, required: true },
    articles: { type: Array, default: () => [] },
    pagination: { type: Object, default: null },
});
</script>

<template>
  <div class="aq-pagehero"><div class="container-xl">
    <Crumbs :items="[{ label: author.name }]" />
    <header class="aq-authorhead">
      <img v-if="author.photo" :src="author.photo" :alt="author.name" width="88" height="88">
      <span v-else class="aq-avatar" aria-hidden="true">{{ initials(author.name) }}</span>
      <div>
        <h1 class="aq-chapter__title">{{ author.name }}</h1>
        <p class="aq-chapter__tagline">{{ author.role }}<template v-if="pagination"> · {{ pagination.total }} article{{ pagination.total > 1 ? 's' : '' }}</template></p>
        <p v-if="author.bio" class="aq-authorhead__bio">{{ fr(author.bio) }}</p>
        <ul v-if="author.specialties?.length" class="aq-authorhead__tags" aria-label="Spécialités"><li v-for="t in author.specialties" :key="t">{{ t }}</li></ul>
      </div>
    </header>
  </div></div>
  <div class="container-xl">
    <h2 class="visually-hidden">Articles</h2>
    <div class="row g-4">
      <ArticleCard v-for="a in articles" :key="a.id" :a="a" col="col-md-6 col-lg-4" kicker-mode="rub" />
    </div>
    <p v-if="!articles.length" class="aq-empty">Aucun article publié pour le moment.</p>
    <Pager :pagination="pagination" />
  </div>
  <Newsletter />
</template>
