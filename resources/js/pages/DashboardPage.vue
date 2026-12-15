<script setup>
import { inject } from 'vue';

const { tr } = inject('locale');
</script>

<template>
    <div class="workarea">
        <div class="crumb">{{ tr('navigation.workspace') }}</div>
        <h1 id="dashboard-title">{{ tr('dashboard.title') }}</h1>
        <p>{{ tr('dashboard.overview') }}</p>
        <div class="empty">
            <div class="empty-inner">
                <div class="empty-icon" aria-hidden="true">◇</div>
                <h2>{{ tr('dashboard.emptyTitle') }}</h2>
                <p>{{ tr('dashboard.emptyDescription') }}</p>
            </div>
        </div>
    </div>
</template>
