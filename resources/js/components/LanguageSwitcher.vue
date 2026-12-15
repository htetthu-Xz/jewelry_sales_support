<script setup>


const language = defineModel({ type: String, required: true });
</script>

<template>
    <div class="toolbar">
        <button class="control" type="button" lang="en" :aria-pressed="language === 'en'" @click="language = 'en'">English</button>
        <button class="control" type="button" lang="my" :aria-pressed="language === 'my'" @click="language = 'my'">မြန်မာ</button>
    </div>
</template>
