<template>
    <a v-if="enabled" :href="url" class="item-list-edit-link">
        <slot>{{ label }}</slot>
    </a>
    <slot v-else>{{ label }}</slot>
</template>

<script setup>
defineProps({
    url: {
        type: String,
        required: true,
    },
    enabled: {
        type: Boolean,
        default: true,
    },
    label: {
        type: String,
        default: '',
    },
});
</script>
