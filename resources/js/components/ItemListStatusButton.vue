<template>
    <span :class="{ 'status-bullet-published': published }" :title="published ? t('Published') : t('Unpublished')" class="status-bullet">
        <span class="visually-hidden">{{ published ? t('Published') : t('Unpublished') }}</span>
    </span>
</template>

<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    model: {
        type: Object,
        required: true,
    },
});

const published = computed(() => {
    const status = typeof props.model.status_translated === 'undefined' ? props.model.status : props.model.status_translated;

    return Number(status) === 1;
});
</script>
