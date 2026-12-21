<script setup>
import { Link } from '@inertiajs/vue3';

// Pagination en vrais liens <a href> : chaque page a son adresse, lisible par les moteurs.
defineProps({ pagination: { type: Object, default: null } });
</script>

<template>
  <nav v-if="pagination && pagination.last > 1" class="aq-pager" aria-label="Pagination">
    <Link v-if="pagination.prev" :href="pagination.prev" rel="prev"><i class="bi bi-arrow-left" aria-hidden="true"></i> Page précédente</Link>
    <span class="aq-pager__count">Page {{ pagination.page }} sur {{ pagination.last }}</span>
    <Link v-if="pagination.next" :href="pagination.next" rel="next">Page suivante <i class="bi bi-arrow-right" aria-hidden="true"></i></Link>
  </nav>
</template>
