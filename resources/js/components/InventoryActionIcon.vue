<script setup>
defineProps({ name: { type: String, required: true } });
</script>

<template>
    <svg class="inventory-action-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <template v-if="name === 'search'"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></template>
        <template v-else-if="name === 'add'"><path d="M12 5v14M5 12h14"/></template>
        <template v-else-if="name === 'edit'"><path d="m4 20 4.5-1 10-10a2.2 2.2 0 0 0-3.1-3.1l-10 10L4 20Z"/><path d="m14 7 3 3"/></template>
        <template v-else-if="name === 'label'"><path d="M3 5h12l6 7-6 7H3V5Z"/><circle cx="8" cy="12" r="1.4"/></template>
    </svg>
</template>
