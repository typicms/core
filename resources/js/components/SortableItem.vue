<template>
    <component :is="tag" ref="element">
        <slot :is-dragging="isDragging"></slot>
    </component>
</template>

<script setup>
import { makeSortableItem } from '@vue-dnd-kit/core';
import { useTemplateRef } from 'vue';

const props = defineProps({
    item: {
        type: [Object, String, Number],
        default: undefined,
    },
    id: {
        type: [String, Number],
        default: undefined,
    },
    tag: {
        type: String,
        default: 'div',
    },
    handle: {
        type: String,
        default: undefined,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const element = useTemplateRef('element');

const { isDragging } = makeSortableItem(element, {
    ...(props.id !== undefined ? { id: () => props.id } : { item: () => props.item }),
    handle: props.handle,
    disabled: () => props.disabled,
});
</script>
