<template>
    <div>
        <input :value="fileIds.join()" name="file_ids" type="hidden" />
        <div class="mb-5">
            <p class="form-label mb-3">
                {{ t(label) }} <small v-if="hint" class="fg-secondary"> ({{ t(hint) }})</small>
            </p>
            <p>
                <button class="btn-solid theme-secondary btn-sm filemanager-field-btn-add" type="button" @click="openFilePicker">
                    <circle-plus-icon size="16" />
                    {{ t('Add files') }}
                </button>
            </p>
        </div>

        <div ref="list" class="filemanager-list filemanager-list-horizontal">
            <sortable-item
                v-for="element in sortableFiles"
                :key="element.id"
                :item="element"
                class="filemanager-item filemanager-item-with-name filemanager-item-horizontal filemanager-item-with-actions"
            >
                <div class="filemanager-item-wrapper">
                    <div :class="{ ['filemanager-item-icon-' + element.type]: element.type !== 'i' }" class="filemanager-item-icon position-relative">
                        <img v-if="element.type === 'i'" class="filemanager-item-image" :alt="element.alt_attribute[contentLocale]" :src="element.thumb_sm" />
                        <template v-else>
                            <file-music-icon v-if="element.type === 'a'" size="72" stroke-width="1.25" />
                            <file-video2-icon v-if="element.type === 'v'" size="72" stroke-width="1.25" />
                            <file-icon v-if="element.type === 'd'" size="72" stroke-width="1.25" />
                            <folder-icon v-if="element.type === 'f'" size="72" stroke-width="1.25" />
                        </template>
                        <span v-if="element.locale" class="badge badge-subtle theme-primary text-uppercase position-absolute bottom-0 start-50 translate-middle-x mb-3">{{ element.locale }}</span>
                    </div>
                    <div class="filemanager-item-name">
                        {{ element.name }}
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
                            <button class="menu-item" type="button" @click="editFile(element)">{{ t('Edit') }}</button>
                            <button class="menu-item" type="button" @click="remove(element)">{{ t('Remove') }}</button>
                        </div>
                    </div>
                </div>
            </sortable-item>
        </div>
    </div>
</template>

<script setup>
import { CirclePlusIcon, EllipsisIcon, FileIcon, FileMusicIcon, FileVideo2Icon, FolderIcon } from '@lucide/vue';
import { makeSortableList } from '@vue-dnd-kit/core';
import { computed, ref, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';

import SortableItem from './SortableItem.vue';

const { t } = useI18n();

const props = defineProps({
    label: {
        type: String,
        default: 'Files',
    },
    hint: {
        type: String,
    },
    initFiles: {
        type: Array,
        required: true,
    },
});

const contentLocale = ref(window.TypiCMS.content_locale);
const files = ref(props.initFiles);

const { items: sortableFiles } = makeSortableList(useTemplateRef('list'), {
    items: files,
    strategy: 'grid',
});

emitter.on('filesAdded', (addedFiles) => {
    addedFiles.forEach((addedFile) => {
        if (!files.value.find(({ id }) => id === addedFile.id)) {
            files.value.push(addedFile);
        }
    });
});

const fileIds = computed(() => files.value.map((file) => file.id));

emitter.on('fileUpdated', (updatedFile) => {
    files.value = files.value.map((file) => (file.id === updatedFile.id ? { ...file, ...updatedFile, ...updatedFile.translations } : file));
});

function editFile(file) {
    emitter.emit('editFile', file);
}

function openFilePicker() {
    emitter.emit('openFilePicker', { multiple: true });
}

function remove(file) {
    files.value = files.value.filter((f) => f !== file);
}
</script>
