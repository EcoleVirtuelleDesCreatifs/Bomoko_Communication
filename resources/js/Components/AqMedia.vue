<script setup>
defineProps({
    a: { type: Object, required: true },
    alt: { type: Boolean, default: false },
    priority: { type: Boolean, default: false },
    // largeur d'affichage : le navigateur choisit la variante WebP (400/800/1200 px) adaptée
    sizes: { type: String, default: '(min-width: 1200px) 400px, (min-width: 768px) 50vw, 100vw' },
});
</script>

<template>
  <img v-if="a.src" :src="a.src" :srcset="a.srcset || null" :sizes="a.srcset ? sizes : null" :alt="alt ? a.img : ''"
       :width="a.w || 1200" :height="a.h || 750" decoding="async"
       :fetchpriority="priority ? 'high' : null" :loading="priority ? null : 'lazy'">
  <div v-else class="aq-ph" :class="'aq-ph--' + a.ph" :role="alt ? 'img' : null" :aria-label="alt ? 'Photo : ' + a.img : null" :aria-hidden="alt ? null : 'true'">
    <span v-if="a.person" class="aq-ph__initials" aria-hidden="true">{{ a.person.initials }}</span>
  </div>
</template>
