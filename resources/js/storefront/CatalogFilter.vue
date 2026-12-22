<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    options: { type: Array, required: true },
    modelValue: { type: String, required: true },
    open: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue', 'update:open']);
const root = ref(null), trigger = ref(null), menu = ref(null);
const active = ref(0);
const selected = computed(() => Math.max(0, props.options.findIndex(item => item.value === props.modelValue)));
let search = '', lastKey = 0;

function focusOption(index) {
    active.value = Math.min(Math.max(0, index), props.options.length - 1);
    const option = menu.value?.querySelectorAll('[role="option"]')[active.value];
    option?.focus({ preventScroll:true });
    option?.scrollIntoView({ block:'nearest' });
}
function close(restoreFocus = false) {
    if (!props.open) return;
    emit('update:open', false);
    if (restoreFocus) nextTick(() => trigger.value?.focus({ preventScroll:true }));
}
function select(index) {
    const option = props.options[index];
    if (!option) return;
    emit('update:modelValue', option.value);
    close(true);
}
function onTriggerKey(event) {
    if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
        event.preventDefault();
        if (props.open) focusOption(active.value);
        else emit('update:open', true);
    } else if (event.key === 'Escape' && props.open) {
        event.preventDefault();
        close(true);
    }
}
function onMenuKey(event) {
    const { key } = event;
    if (key === 'Tab') return;
    if (key === 'Escape') { event.preventDefault(); close(true); return; }
    if (key === 'Enter' || key === ' ') { event.preventDefault(); select(active.value); return; }
    const moves = { ArrowDown:active.value + 1, ArrowUp:active.value - 1, Home:0, End:props.options.length - 1 };
    if (Object.hasOwn(moves, key)) { event.preventDefault(); focusOption(moves[key]); return; }
    if (key.length !== 1 || event.altKey || event.ctrlKey || event.metaKey) return;
    const now = Date.now();
    search = (now - lastKey < 550 ? search : '') + key.toLocaleLowerCase();
    lastKey = now;
    let match = props.options.findIndex(option => option.label.toLocaleLowerCase().startsWith(search));
    if (match < 0 && search.length > 1) {
        search = key.toLocaleLowerCase();
        match = props.options.findIndex(option => option.label.toLocaleLowerCase().startsWith(search));
    }
    if (match >= 0) { event.preventDefault(); focusOption(match); }
}
function outside(event) { if (props.open && !root.value?.contains(event.target)) close(); }
function onFocusOut(event) {
    if (props.open && event.relatedTarget && !root.value?.contains(event.relatedTarget)) close();
}
watch(() => props.open, async open => {
    if (!open) return;
    search = '';
    await nextTick();
    if (props.open) focusOption(selected.value);
});
onMounted(() => document.addEventListener('pointerdown', outside, true));
onBeforeUnmount(() => document.removeEventListener('pointerdown', outside, true));
</script>

<template>
    <div ref="root" class="catalog-filter-control" :class="{ 'is-open': open }" @focusout="onFocusOut">
        <button :id="id" ref="trigger" type="button" class="catalog-filter-trigger" aria-haspopup="listbox"
            :aria-expanded="open" :aria-controls="open ? id + '-options' : undefined"
            :aria-labelledby="id + '-label ' + id + '-value'"
            @click="open ? close(true) : emit('update:open', true)" @keydown="onTriggerKey">
            <span :id="id + '-label'" class="catalog-filter-label">{{ label }}</span>
            <span :id="id + '-value'" class="catalog-filter-value">{{ options[selected]?.label }}</span>
            <svg class="catalog-filter-chevron" width="12" height="8" viewBox="0 0 12 8" aria-hidden="true"><path d="M1 1.5 6 6.5 11 1.5" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
        </button>
        <ul v-if="open" :id="id + '-options'" ref="menu" class="catalog-filter-menu" role="listbox" :aria-labelledby="id + '-label'" @keydown="onMenuKey">
            <li v-for="(item,index) in options" :key="item.value" role="option" :aria-selected="item.value === modelValue"
                tabindex="-1" class="catalog-filter-option" :class="{ 'is-all': index === 0 }"
                @focus="active = index" @click="select(index)">
                <span>{{ item.label }}</span><span v-if="item.value === modelValue" class="catalog-filter-check" aria-hidden="true">✓</span>
            </li>
        </ul>
    </div>
</template>
