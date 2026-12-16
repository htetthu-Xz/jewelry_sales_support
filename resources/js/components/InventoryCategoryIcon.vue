<script setup>
defineProps({ category: { type: String, required: true } });
</script>

<template>
    <svg class="inventory-piece-icon" viewBox="0 0 64 64" fill="none" aria-hidden="true" focusable="false">
        <g v-if="category === 'ring'" stroke="currentColor" stroke-width="2.4"><ellipse cx="32" cy="35" rx="23" ry="13" transform="rotate(-18 32 35)"/><ellipse cx="32" cy="32" rx="19" ry="9" transform="rotate(-18 32 32)"/><path d="M12 36c10 10 31 9 43-4"/></g>
        <g v-else-if="category === 'necklace'" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><path d="M8 14c3 23 13 34 24 34s21-11 24-34"/><path d="M15 21c5 21 12 28 17 28s12-7 17-28"/><circle cx="32" cy="51" r="3"/></g>
        <g v-else-if="category === 'bracelet'" stroke="currentColor" stroke-width="2.4"><ellipse cx="32" cy="32" rx="24" ry="14" transform="rotate(-12 32 32)"/><ellipse cx="32" cy="30" rx="19" ry="9" transform="rotate(-12 32 30)"/></g>
        <g v-else-if="category === 'earrings'" stroke="currentColor" stroke-width="2.3"><path d="M21 13c-8 0-9 20 0 29 9-9 8-29 0-29Zm22 0c-8 0-9 20 0 29 9-9 8-29 0-29Z"/><circle cx="21" cy="46" r="4"/><circle cx="43" cy="46" r="4"/></g>
        <g v-else stroke="currentColor" stroke-width="2.3"><path d="M32 8v18m-12 7 12-10 12 10-12 22-12-22Z"/><circle cx="32" cy="8" r="3"/></g>
    </svg>
</template>
