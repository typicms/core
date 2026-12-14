<template>
    <div class="btn-group item-list-row-actions-group">
        <button :aria-label="t('Actions')" aria-expanded="false" aria-haspopup="true" class="btn-text theme-secondary btn-xs menu-toggle-no-caret item-list-row-actions-button" data-bs-placement="bottom-end" data-bs-strategy="fixed" data-bs-toggle="menu" type="button">
            <ellipsis-icon size="16" />
        </button>
        <div class="menu">
            <a v-if="canUpdate" :href="editUrl" class="menu-item">
                <square-pen-icon size="16" />
                {{ t('Edit') }}
            </a>
            <a v-if="createChildUrl" :href="createChildUrl" class="menu-item">
                <plus-icon size="16" />
                {{ createChildLabel }}
            </a>
            <slot></slot>
            <div v-if="canUpdate && (duplicable || publishable)" class="menu-divider"></div>
            <button v-if="canUpdate && duplicable" class="menu-item" type="button" @click="$emit('duplicate', model)">
                <copy-icon size="16" />
                {{ t('Duplicate') }}
            </button>
            <button v-if="canUpdate && publishable" class="menu-item" type="button" @click="$emit('toggle-status', model)">
                <eye-off-icon v-if="published" size="16" />
                <eye-icon v-else size="16" />
                {{ published ? t('Unpublish') : t('Publish') }}
            </button>
            <div v-if="canDelete && canUpdate" class="menu-divider"></div>
            <button v-if="canDelete" class="menu-item theme-danger" type="button" @click="$emit('destroy', model)">
                <trash2-icon size="16" />
                {{ t('Delete') }}
            </button>
        </div>
    </div>
</template>

<script setup>
import { CopyIcon, EllipsisIcon, EyeIcon, EyeOffIcon, PlusIcon, SquarePenIcon, Trash2Icon } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineEmits(['duplicate', 'toggle-status', 'destroy']);

const props = defineProps({
    model: {
        type: Object,
        required: true,
    },
    editUrl: {
        type: String,
        required: true,
    },
    createChildUrl: {
        type: String,
        default: null,
    },
    createChildLabel: {
        type: String,
        default: '',
    },
    canUpdate: {
        type: Boolean,
        default: false,
    },
    canDelete: {
        type: Boolean,
        default: false,
    },
    duplicable: {
        type: Boolean,
        default: false,
    },
    publishable: {
        type: Boolean,
        default: false,
    },
});

const published = computed(() => {
    const status = typeof props.model.status_translated === 'undefined' ? props.model.status : props.model.status_translated;

    return Number(status) === 1;
});
</script>
