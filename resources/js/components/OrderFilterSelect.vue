<script setup>
import { computed, nextTick, ref } from 'vue';
const props=defineProps({label:String,modelValue:String,options:Array});
const emit=defineEmits(['update:modelValue']);
const root=ref(null),trigger=ref(null),open=ref(false);
const selected=computed(()=>props.options.find(o=>o.value===props.modelValue)??props.options[0]);
const optionButtons=()=>Array.from(root.value?.querySelectorAll('[role="option"]')??[]);
const close=()=>{open.value=false};
const toggle=()=>{open.value=!open.value};
async function focusOption(index){
    if(!open.value)open.value=true;
    await nextTick();
    const buttons=optionButtons();
    buttons[Math.max(0,Math.min(index,buttons.length-1))]?.focus();
}
function onKey(event){
    const list=optionButtons(),index=list.indexOf(document.activeElement);
    if(event.key==='Escape'&&open.value){event.preventDefault();close();trigger.value?.focus()}
    else if(event.key==='ArrowDown'){event.preventDefault();focusOption(index<0?Math.max(0,props.options.findIndex(o=>o.value===props.modelValue)):index+1)}
    else if(event.key==='ArrowUp'){event.preventDefault();focusOption(index<0?props.options.length-1:index-1)}
    else if(open.value&&event.key==='Home'){event.preventDefault();focusOption(0)}
    else if(open.value&&event.key==='End'){event.preventDefault();focusOption(props.options.length-1)}
}
function pick(value){close();trigger.value?.focus();emit('update:modelValue',value)}
</script>
<template>
    <div ref="root" class="aq-filter-field aq-filter-select" @keydown="onKey" @focusout="e=>{if(!root?.contains(e.relatedTarget))close()}">
        <span class="aq-filter-label">{{label}}</span>
        <button ref="trigger" type="button" class="aq-select-trigger" aria-haspopup="listbox" :aria-expanded="open" :aria-label="label+': '+selected.label" @click="toggle">
            <span>{{selected.label}}</span><svg aria-hidden="true" viewBox="0 0 16 16" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m4 6 4 4 4-4"/></svg>
        </button>
        <div v-if="open" class="aq-select-options" role="listbox" :aria-label="label">
            <button v-for="o in options" :key="o.value" type="button" role="option" :aria-selected="o.value===modelValue" @click="pick(o.value)">{{o.label}}</button>
        </div>
    </div>
</template>
