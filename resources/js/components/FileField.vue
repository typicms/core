<template>
    <div class="mb-5">
        <p class="form-label mb-3">
            <span v-if="label">{{ t(label) }}</span>
            <span v-else-if="type === 'audio'">{{ t('Audio') }}</span>
            <span v-else-if="type === 'video'">{{ t('Video') }}</span>
            <span v-else-if="type === 'image'">{{ t('Image') }}</span>
            <span v-else>{{ t('Document') }}</span>
            <small v-if="hint" class="fg-secondary"> ({{ t(hint) }})</small>
        </p>
        <input :id="field" v-model="fileId" :name="field" :rel="field" type="hidden" />
        <div>
            <div v-if="file" class="filemanager-item filemanager-item-with-name filemanager-item-horizontal filemanager-item-with-actions">
                <div class="filemanager-item-wrapper">
                    <div :class="{ ['filemanager-item-icon-' + file.type]: file.type !== 'i' }" class="filemanager-item-icon position-relative">
                        <img v-if="file.type === 'i'" class="filemanager-item-image" :alt="file.alt" :src="file.thumb_sm" />
                        <template v-else>
                            <file-music-icon v-if="file.type === 'a'" size="72" stroke-width="1.25" />
                            <file-video2-icon v-if="file.type === 'v'" size="72" stroke-width="1.25" />
                            <file-icon v-if="file.type === 'd'" size="72" stroke-width="1.25" />
                            <folder-icon v-if="file.type === 'f'" size="72" stroke-width="1.25" />
                        </template>
                        <span v-if="file.locale" class="badge badge-subtle theme-primary text-uppercase position-absolute bottom-0 start-50 translate-middle-x mb-2">{{ file.locale }}</span>
                    </div>
                    <div class="filemanager-item-name">
                        {{ file.name }}
                    </div>
                    <div class="filemanager-item-actions">
                        <button
                            class="filemanager-item-actions-button menu-toggle-no-caret btn-text theme-secondary btn-sm"
                            type="button"
                            data-bs-toggle="menu"
                            data-bs-strategy="fixed"
                            data-bs-placement="bottom-end"
                            aria-haspopup="true"
                            aria-expanded="false"
                            :aria-label="t('Action')"
                        >
                            <ellipsis-icon size="18" />
                        </button>
                        <div class="menu">
                            <button class="menu-item" type="button" @click="editFile">{{ t('Edit') }}</button>
                            <button class="menu-item" type="button" @click="remove">{{ t('Remove') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div v-if="file === null" class="mb-5">
            <button class="btn-solid theme-secondary btn-sm filemanager-field-btn-add" type="button" @click="openFilePicker">
                <circle-plus-icon size="16" />
                {{ t('Add') }}
            </button>
        </div>
    </div>
</template>

<script setup>
import { CirclePlusIcon, EllipsisIcon, FileIcon, FileMusicIcon, FileVideo2Icon, FolderIcon } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    field: {
        type: String,
        required: true,
    },
    label: {
        type: String,
    },
    hint: {
        type: String,
    },
    type: {
        type: String,
        required: true,
        validator(value) {
            return ['audio', 'video', 'document', 'image'].includes(value);
        },
    },
    initFile: {
        type: Object,
        default: null,
    },
});

const file = ref(props.initFile);
const choosingFile = ref(false);

const fileId = computed(() => {
    if (file.value) {
        return file.value.id;
    }
    return null;
});

emitter.on('fileAdded', (addedFile) => {
    if (choosingFile.value === true) {
        file.value = addedFile;
    }
    choosingFile.value = false;
});

watch(
    file,
    (newValue) => {
        file.value = newValue;
    },
    { immediate: true },
);

emitter.on('fileUpdated', (updatedFile) => {
    if (file.value?.id === updatedFile.id) {
        file.value = { ...file.value, ...updatedFile, ...updatedFile.translations };
    }
});

function editFile() {
    emitter.emit('editFile', file.value);
}

function remove() {
    file.value = null;
}

function openFilePicker() {
    choosingFile.value = true;
    emitter.emit('openFilePicker', { single: true, type: props.type });
}
</script>
