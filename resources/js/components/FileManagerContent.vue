<template>
    <div ref="root" class="filemanager" @dragover="preventFileDrop" @drop="preventFileDrop">
        <div class="filemanager-header filemanager-header-bordered">
            <div class="filemanager-header-top">
                <div v-if="editedFile">
                    <button v-if="!editingOnly" type="button" class="btn-link text-decoration-none btn-sm p-0 theme-secondary" @click="closeEditForm()">
                        <arrow-left-icon size="15" stroke-width="1.75" /> {{ path.length > 0 ? path[path.length - 1].name : t('Files') }}
                    </button>
                    <h1 class="filemanager-header-title">
                        {{ editedFile.name }}
                    </h1>
                </div>
                <div v-else>
                    <button v-if="path.length > 1" type="button" class="btn-link text-decoration-none btn-sm p-0 theme-secondary" @click="openFolder(path[path.length - 2])">
                        <arrow-left-icon size="15" stroke-width="1.75" />
                        {{ path[path.length - 2].name }}
                    </button>
                    <h1 v-if="path.length > 0" class="filemanager-header-title">
                        {{ path[path.length - 1].name }}
                    </h1>
                </div>
                <button v-if="modal" class="filemanager-modal-btn-close btn-close" type="button" data-bs-dismiss="dialog" :aria-label="t('Close window')"></button>
            </div>
            <div v-if="editedFile" class="filemanager-header-toolbar">
                <button :disabled="editFormRef?.saving" class="btn-sm btn-solid theme-primary" type="button" @click="saveAndClose()">
                    {{ t('Save and exit') }}
                </button>
                <button :disabled="editFormRef?.saving" class="btn-sm btn-solid theme-secondary" type="button" @click="editFormRef?.save()">
                    {{ t('Save') }}
                </button>
                <div v-if="locales.length > 1 && editedFile.type !== 'f'" class="btn-group btn-group-sm ms-auto">
                    <button aria-expanded="false" aria-haspopup="true" class="btn-solid theme-secondary" data-bs-placement="bottom-end" data-bs-toggle="menu" type="button">
                        {{ editLocaleLabel }}
                    </button>
                    <div class="menu">
                        <button v-for="locale in locales" :key="locale.short" :class="{ active: editLocale === locale.short }" class="menu-item" type="button" @click="editLocale = locale.short">
                            {{ locale.long }}
                        </button>
                        <div class="menu-divider"></div>
                        <button :class="{ active: editLocale === 'all' }" class="menu-item" type="button" @click="editLocale = 'all'">
                            {{ t('All languages') }}
                        </button>
                    </div>
                </div>
            </div>
            <div v-else class="filemanager-header-toolbar">
                <button class="btn-sm btn-solid theme-secondary" type="button" @click="newFolder(folder.id)">
                    <folder-plus-icon size="16" />
                    {{ t('New folder') }}
                </button>
                <div class="btn-group btn-group-sm">
                    <button id="dropdown-action-button" aria-expanded="true" aria-haspopup="true" class="btn-solid theme-secondary" data-bs-toggle="menu" type="button">
                        {{ t('Action') }}
                    </button>

                    <div aria-labelledby="dropdown-action-button" class="menu">
                        <button :disabled="selectedItems.length === 0" class="menu-item" type="button" @click="deleteSelected">
                            {{ t('Delete') }}
                        </button>
                        <button :disabled="!folder.id || selectedItems.length === 0" class="menu-item" type="button" @click="moveToParentFolder()">
                            {{ t('Move to parent folder') }}
                        </button>
                        <div class="menu-divider"></div>
                        <button class="menu-item" disabled="disabled" type="button">
                            {{
                                t('# items selected', selectedItems.length, {
                                    count: selectedItems.length,
                                })
                            }}
                        </button>
                    </div>
                </div>
                <div class="btn-group btn-group-sm">
                    <button :class="{ active: view === 'grid' }" class="btn-solid theme-secondary" type="button" @click="switchView('grid')">
                        <layout-grid-icon size="16" />
                        {{ t('Grid') }}
                    </button>
                    <button :class="{ active: view === 'list' }" class="btn-solid theme-secondary" type="button" @click="switchView('list')">
                        <layout-list-icon size="16" />
                        {{ t('List') }}
                    </button>
                </div>
                <div class="d-flex align-items-center">
                    <div v-if="loading" class="spinner-border spinner-sm fg-body" role="status">
                        <span class="visually-hidden">{{ t('Loading…') }}</span>
                    </div>
                </div>
                <div class="d-flex gap-3 ms-auto">
                    <label class="form-control form-control-sm form-adorn">
                        <span class="form-adorn-icon"><search-icon /></span>
                        <input id="search" v-model="searchString" :aria-label="t('Search')" class="form-ghost" type="search" @input="onSearchStringChanged" @search="onSearchCleared" />
                    </label>

                    <button
                        v-if="props.multiple"
                        id="add-selected-files-button"
                        :disabled="selectedFiles.length < 1"
                        class="btn-sm btn-solid theme-primary filemanager-btn-add btn-add-multiple"
                        type="button"
                        @click="addSelectedFiles()"
                    >
                        {{ t('Add selected files') }}
                    </button>

                    <button
                        v-if="props.single"
                        id="add-selected-file-button"
                        :disabled="selectedFiles.length !== 1 || (selectedFiles[0].type !== Array.from(props.type)[0] && props.type !== '')"
                        class="btn-sm btn-solid theme-primary filemanager-btn-add btn-add-single"
                        type="button"
                        @click="addSingleFile(selectedFiles[0])"
                    >
                        {{ t('Add selected file') }}
                    </button>

                    <button
                        v-if="props.selectSingleFile"
                        id="add-selected-file-button"
                        :disabled="selectedFiles.length !== 1 || (selectedFiles[0].type !== Array.from(props.type)[0] && props.type !== '')"
                        class="btn-sm btn-solid theme-primary filemanager-btn-add btn-add-single"
                        type="button"
                        @click="selectSingleFileForEditor(selectedFiles[0])"
                    >
                        {{ t('Select file') }}
                    </button>
                </div>

                <button id="upload-files-button" class="btn-sm btn-solid theme-secondary header-btn-add" v-bind="buttonProps" type="button">
                    <cloud-upload-icon size="16" />
                    {{ t('Upload files') }}
                </button>
            </div>
        </div>

        <div v-if="editedFile" class="filemanager-body">
            <file-edit-form
                ref="editFormRef"
                :key="editedFile.id"
                :file-id="editedFile.id"
                :locale="editLocale"
                @loaded="onEditedFileLoaded"
                @saved="onEditedFileSaved"
                @submit="saveAndClose()"
            ></file-edit-form>
        </div>
        <div v-show="!editedFile" ref="listBody" class="filemanager-body">
            <UppyUploader ref="uppyUploaderRef" :folder-id="folder.id" :drop-target="listBody" @complete="fetchData"></UppyUploader>
            <div :class="{ 'filemanager-view-list': view === 'list' }" class="filemanager-list" @click="checkNone()">
                <p v-if="filteredItems.length === 0" class="my-5 fg-secondary">{{ t('The folder is empty.') }}</p>
                <div
                    v-for="item in filteredItems"
                    :id="'item_' + item.id"
                    :key="item.id"
                    :class="{
                        'filemanager-item-selected': selectedItems.indexOf(item) !== -1,
                        'filemanager-item-folder': item.type === 'f',
                        'filemanager-item-file': item.type !== 'f',
                        'filemanager-item-dragging-source': dragging && selectedItems.indexOf(item) !== -1,
                    }"
                    class="filemanager-item filemanager-item-with-name filemanager-item-editable"
                    draggable="true"
                    @click="check(item, $event)"
                    @dblclick="onDoubleClick(item)"
                    @dragend="dragEnd($event)"
                    @dragenter="dragEnter($event)"
                    @dragleave="dragLeave($event)"
                    @dragover="dragOver($event)"
                    @dragstart="dragStart(item, $event)"
                    @drop="drop(item, $event)"
                >
                    <div class="filemanager-item-wrapper">
                        <div :class="{ ['filemanager-item-icon-' + item.type]: item.type !== 'i' }" class="filemanager-item-icon position-relative">
                            <img v-if="item.type === 'i'" class="filemanager-item-image" :src="item.thumb_sm" alt="" />
                            <template v-else>
                                <file-music-icon v-if="item.type === 'a'" size="72" stroke-width="1.25" />
                                <file-video2-icon v-if="item.type === 'v'" size="72" stroke-width="1.25" />
                                <component :is="documentIcon(item)" v-if="item.type === 'd'" size="72" stroke-width="1.25" />
                                <folder-icon v-if="item.type === 'f'" size="72" stroke-width="1.25" />
                            </template>
                            <span v-if="item.locale" class="badge badge-subtle theme-primary text-uppercase position-absolute bottom-0 start-50 translate-middle-x mb-2">{{ item.locale }}</span>
                        </div>
                        <div class="filemanager-item-name">
                            {{ item.name }}
                        </div>
                        <button class="btn-outline theme-primary btn-xs rounded-pill filemanager-item-editable-button" type="button" @click.stop="editFile(item)" @dblclick.stop>
                            {{ t('Edit') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import {
    ArrowLeftIcon,
    CloudUploadIcon,
    FileArchiveIcon,
    FileChartPieIcon,
    FileIcon,
    FileJsonIcon,
    FileMusicIcon,
    FileSpreadsheetIcon,
    FileTextIcon,
    FileVideo2Icon,
    FolderIcon,
    FolderPlusIcon,
    LayoutGridIcon,
    LayoutListIcon,
    SearchIcon,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import fetcher from '../admin/fetcher';
import toast from '../admin/toast.ts';

import FileEditForm from './FileEditForm.vue';
import UppyUploader from './UppyUploader.vue';

const { t } = useI18n();

const props = defineProps({
    multiple: {
        type: Boolean,
        default: false,
    },
    single: {
        type: Boolean,
        default: false,
    },
    selectSingleFile: {
        type: Boolean,
        default: false,
    },
    modal: {
        type: Boolean,
        default: true,
    },
    type: {
        type: String,
        default: '',
    },
    fileToEdit: {
        type: Object,
        default: null,
    },
    initialFile: {
        type: Object,
        default: null,
    },
});
const loadingTimeout = ref(null);
const fetchTimeout = ref(null);
const dragging = ref(false);
const loading = ref(false);
const view = ref('grid');
const uppyUploaderRef = ref(null);
const searchString = ref(null);
const root = useTemplateRef('root');
const listBody = useTemplateRef('listBody');
const editFormRef = ref(null);
const editedFile = ref(null);
const editingOnly = ref(false);
const locales = window.TypiCMS.locales ?? [];
const editLocale = ref(window.TypiCMS.content_locale || 'all');
const editLocaleLabel = computed(() => locales.find((locale) => locale.short === editLocale.value)?.long ?? t('All languages'));

const buttonProps = computed(() => {
    return uppyUploaderRef.value?.dropzoneRef?.getButtonProps?.() || {};
});
const selectedItems = ref([]);
const deleteLimit = ref(100);
const documentIcons = {
    doc: FileTextIcon,
    docx: FileTextIcon,
    dotx: FileTextIcon,
    rtf: FileTextIcon,
    txt: FileTextIcon,
    md: FileTextIcon,
    xls: FileSpreadsheetIcon,
    xlsx: FileSpreadsheetIcon,
    xltx: FileSpreadsheetIcon,
    ppt: FileChartPieIcon,
    pptx: FileChartPieIcon,
    potx: FileChartPieIcon,
    ppsx: FileChartPieIcon,
    sldx: FileChartPieIcon,
    zip: FileArchiveIcon,
    json: FileJsonIcon,
};

const documentIcon = (item) => documentIcons[item.extension?.toLowerCase()] ?? FileIcon;

const urlBase = ref('/api/files');
const folder = ref({ id: '' });
const data = ref({ models: [], path: [] });

if (sessionStorage.getItem('view')) {
    view.value = JSON.parse(sessionStorage.getItem('view'));
}

if (sessionStorage.getItem('folder')) {
    folder.value = JSON.parse(sessionStorage.getItem('folder'));
}

const filesUrl = '/admin/files';

/*
 * A file opened from its edit url is shown in its folder.
 */
if (props.initialFile) {
    folder.value = { id: props.initialFile.folder_id ?? '' };
    sessionStorage.setItem('folder', JSON.stringify(folder.value));
}

const url = computed(() => {
    const url = urlBase.value;
    const params = new URLSearchParams();

    if (searchString.value) {
        params.append('search', searchString.value);
    } else if (folder.value.id !== '') {
        params.append('folder_id', folder.value.id);
    }

    const queryString = params.toString();
    return queryString ? `${url}?${queryString}` : url;
});

const filteredItems = computed(() => {
    return data.value.models;
});

const path = computed(() => {
    return data.value.path;
});

const selectedFiles = computed(() => {
    return selectedItems.value.filter((item) => item.type !== 'f').sort((a, b) => b.name.localeCompare(a.name));
});

fetchData();

function onSearchStringChanged() {
    clearTimeout(fetchTimeout.value);
    fetchTimeout.value = setTimeout(() => {
        selectedItems.value = [];
        fetchData();
    }, 300);
}

function onSearchCleared() {
    searchString.value = null;
    selectedItems.value = [];
    fetchData();
}

async function fetchData() {
    startLoading();
    try {
        const response = await fetcher(url.value);
        if (!response.ok) {
            const responseData = await response.json();
            throw new Error(responseData.message);
        }
        data.value = await response.json();
    } catch (error) {
        toast.error(error.message || t('Sorry, a network error occurred.'));
    }
    stopLoading();
}

function startLoading() {
    loadingTimeout.value = setTimeout(() => {
        loading.value = true;
    }, 300);
}

function stopLoading() {
    clearTimeout(loadingTimeout.value);
    loading.value = false;
}

function dragStart(item, event) {
    event.dataTransfer.setData('text', '');
    dragging.value = true;
    if (selectedItems.value.indexOf(item) === -1) {
        checkNone();
        selectedItems.value.push(item);
    }
}

function dragOver(event) {
    event.preventDefault();
    event.dataTransfer.dropEffect = event.dataTransfer.types.includes('Files') ? 'copy' : 'move';
}

function dragEnd() {
    dragging.value = false;
}

function dragEnter(event) {
    if (event.target.classList.contains('filemanager-item-folder')) {
        event.target.classList.add('filemanager-item-over');
    }
}

function dragLeave(event) {
    event.target.classList.remove('filemanager-item-over');
}

async function drop(targetItem, event) {
    event.target.classList.remove('filemanager-item-over');
    dragging.value = false;

    if (event.dataTransfer.files.length > 0) {
        if (targetItem.type !== 'f') {
            return;
        }
        event.stopPropagation();
        uppyUploaderRef.value.addFilesToFolder(Array.from(event.dataTransfer.files), targetItem.id);
        return;
    }

    const ids = [];
    selectedItems.value.forEach((item) => {
        ids.push(item.id);
    });

    if (targetItem.type !== 'f' || ids.indexOf(targetItem.id) !== -1) {
        return;
    }

    for (let i = selectedItems.value.length - 1; i >= 0; i--) {
        const draggedItem = selectedItems[i];
        const index = data.value.models.indexOf(draggedItem);
        data.value.models.splice(index, 1);
    }

    try {
        const response = await fetcher('/api/files/' + ids.join(), {
            method: 'PATCH',
            body: JSON.stringify({ folder_id: targetItem.id }),
        });
        if (!response.ok) {
            const responseData = await response.json();
            throw new Error(responseData.message);
        }
        await fetchData();
    } catch (error) {
        toast.error(error.message || t('Sorry, an error occurred.'));
    }

    checkNone();
}

async function newFolder(folderId) {
    const name = window.prompt(t('Enter a name for the new folder.'));
    if (!name) {
        return;
    }
    const data = {
        folder_id: folderId,
        type: 'f',
        name: name,
    };
    try {
        const response = await fetcher('/api/files', {
            method: 'POST',
            body: JSON.stringify(data),
        });
        const responseData = await response.json();
        if (!response.ok) {
            throw new Error(responseData.message);
        }
        await fetchData();
    } catch (error) {
        toast.error(error.message || t('Sorry, an error occurred.'));
    }
}

function check(item, $event) {
    $event.stopPropagation();
    const indexOfLastCheckedItem = data.value.models.indexOf(selectedItems.value[selectedItems.value.length - 1]);
    const index = selectedItems.value.indexOf(item);
    if (!($event.ctrlKey || $event.metaKey || $event.shiftKey)) {
        checkNone();
    }
    if (index !== -1 && ($event.metaKey || $event.ctrlKey)) {
        selectedItems.value.splice(index, 1);
    } else if (selectedItems.value.indexOf(item) === -1) {
        selectedItems.value.push(item);
    }
    if (index === -1) {
        if ($event.shiftKey) {
            const currentItemIndex = data.value.models.indexOf(item);
            data.value.models.forEach((item, index) => {
                if (currentItemIndex > indexOfLastCheckedItem) {
                    if (indexOfLastCheckedItem === -1) {
                        if (index <= currentItemIndex) {
                            selectedItems.value.push(item);
                        }
                    }
                    if (indexOfLastCheckedItem !== -1) {
                        if (index > indexOfLastCheckedItem && index < currentItemIndex) {
                            if (selectedItems.value.indexOf(item) === -1) {
                                selectedItems.value.push(item);
                            }
                        }
                    }
                }
                if (currentItemIndex < indexOfLastCheckedItem) {
                    if (indexOfLastCheckedItem !== -1) {
                        if (index < indexOfLastCheckedItem && index > currentItemIndex) {
                            if (selectedItems.value.indexOf(item) === -1) {
                                selectedItems.value.push(item);
                            }
                        }
                    }
                }
            });
        }
    }
}

async function moveToParentFolder() {
    if (!folder.value.id) {
        return;
    }

    const ids = [],
        models = selectedItems.value,
        number = models.length;

    if (selectedItems.value.length > deleteLimit.value) {
        toast.error('Too much elements (max ' + deleteLimit.value + ' items.)');
        return false;
    }

    models.forEach((item) => {
        ids.push(item.id);
        const index = data.value.models.indexOf(item);
        data.value.models.splice(index, 1);
    });

    checkNone();

    startLoading();

    try {
        const response = await fetcher('/api/files/' + ids.join(), {
            method: 'PATCH',
            body: JSON.stringify({ folder_id: path.value[path.value.length - 2].id }),
        });
        const responseData = await response.json();
        if (!response.ok) {
            throw new Error(responseData.message);
        }
        if (responseData.number < number) {
            toast.error(
                t('# files could not be moved.', number - responseData.number, {
                    count: number - responseData.number,
                }),
            );
        }
        if (responseData.number > 0) {
            toast.success(
                t('# files moved.', responseData.number, {
                    count: responseData.number,
                }),
            );
        }
    } catch (error) {
        toast.error(error.message || t('Sorry, an error occurred.'));
    }
    stopLoading();
}

function addSingleFile(item) {
    emitter.emit('fileAdded', item);
    closeModal();
}

function selectSingleFileForEditor(item) {
    emitter.emit('fileSelected', item);
    closeModal();
}

function addSelectedFiles() {
    const files = [];

    if (selectedFiles.value.length === 0) {
        closeModal();
        return;
    }

    selectedFiles.value.forEach((file) => {
        files.push(file);
    });

    emitter.emit('filesAdded', selectedFiles.value);
    closeModal();
    checkNone();
}

function closeModal() {
    emitter.emit('closeModal');
}

function switchView(viewType) {
    view.value = viewType;
    sessionStorage.setItem('view', JSON.stringify(viewType));
}

function openFolder(folderToOpen) {
    folder.value = folderToOpen;
    searchString.value = null;
    sessionStorage.setItem('folder', JSON.stringify(folder.value));
    fetchData();
    checkNone();
}

function onDoubleClick(item) {
    if (item.type === 'f') {
        openFolder(item);
        return;
    }
    if (props.multiple) {
        addSelectedFiles();
    }
    if ((props.single && item.type === Array.from(props.type)[0]) || props.type === '') {
        addSingleFile(item);
    }
    if ((props.selectSingleFile && item.type === Array.from(props.type)[0]) || props.type === '') {
        selectSingleFileForEditor(item);
    }
}

function checkNone() {
    selectedItems.value = [];
}

async function deleteSelected() {
    if (selectedItems.value.length > deleteLimit.value) {
        toast.error(
            t('Impossible to delete more than # items in one go.', {
                deleteLimit: deleteLimit.value,
            }),
        );
        return false;
    }
    if (
        !window.confirm(
            t('Are you sure you want to delete # items?', selectedItems.value.length, {
                count: selectedItems.value.length,
            }),
        )
    ) {
        return false;
    }

    startLoading();
    const deletePromises = selectedItems.value.map(async (model) => {
        try {
            const response = await fetcher(urlBase.value + '/' + model.id, { method: 'DELETE' });
            if (!response.ok) {
                const responseData = await response.json();
                throw new Error(responseData.message);
            }
            return response;
        } catch (error) {
            toast.error(t(error.message) || t('Sorry, an error occurred.'));
        }
    });

    const responses = await Promise.all(deletePromises);
    const successes = responses.filter((response) => response && response.ok);
    if (successes.length > 0) {
        toast.success(
            t('# files deleted.', successes.length, {
                count: successes.length,
            }),
        );
    }
    checkNone();
    stopLoading();
    await fetchData();
}

/*
 * A file field’s edit button opens the filemanager on the edit view only:
 * leaving the edit view closes the dialog instead of showing the folder.
 */
watch(
    () => props.fileToEdit,
    (file) => {
        editedFile.value = file ?? null;
        editingOnly.value = Boolean(file);
    },
    { immediate: true },
);

/*
 * On the files page, /admin/files/{id}/edit opens the file in the edit view.
 */
if (props.initialFile) {
    editedFile.value = props.initialFile;
    history.replaceState({ fileId: props.initialFile.id }, '');
}

function editFile(item) {
    editedFile.value = item;

    if (!props.modal) {
        history.pushState({ fileId: item.id, fromList: true }, '', `${filesUrl}/${item.id}/edit`);
    }
}

function closeEditForm() {
    if (editingOnly.value) {
        closeModal();
        return;
    }

    if (!props.modal && history.state?.fromList) {
        history.back();
        return;
    }

    if (!props.modal) {
        history.replaceState(null, '', filesUrl);
    }

    editedFile.value = null;
}

/*
 * Files dropped from the computer outside the file list are neither uploaded nor opened by the browser.
 */
function preventFileDrop(event) {
    if (!event.dataTransfer?.types.includes('Files') || listBody.value?.contains(event.target)) {
        return;
    }

    event.preventDefault();
    event.dataTransfer.dropEffect = 'none';
}

function onPopState(event) {
    const fileId = event.state?.fileId;

    if (!fileId) {
        editedFile.value = null;
        return;
    }

    editedFile.value = data.value.models.find((item) => item.id === fileId) ?? { id: fileId, name: '', type: '' };
}

async function saveAndClose() {
    if (await editFormRef.value?.save()) {
        closeEditForm();
    }
}

function onEditedFileLoaded(file) {
    editedFile.value = file;
}

function onEditedFileSaved(file) {
    editedFile.value = file;
    emitter.emit('fileUpdated', file);

    const index = data.value.models.findIndex((item) => item.id === file.id);
    if (index === -1) {
        return;
    }

    const updatedItem = { ...data.value.models[index], ...file };
    const selectedIndex = selectedItems.value.indexOf(data.value.models[index]);
    data.value.models[index] = updatedItem;
    if (selectedIndex !== -1) {
        selectedItems.value[selectedIndex] = updatedItem;
    }
}

function onDialogHidden(event) {
    if (event.target === root.value?.closest('dialog')) {
        editedFile.value = null;
        editingOnly.value = false;
    }
}

/**
 * Escape in the edit view goes back to the file list instead of closing the dialog.
 * Listening in the capture phase runs before the dialog’s own cancel handler.
 */
function onCancel(event) {
    const dialog = root.value?.closest('dialog');

    if (!editedFile.value || editingOnly.value || !dialog || event.target !== dialog) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();
    closeEditForm();
}

onMounted(() => {
    if (!props.modal) {
        window.addEventListener('popstate', onPopState);
    }
    document.addEventListener('cancel', onCancel, true);
    root.value?.closest('dialog')?.addEventListener('hidden.bs.dialog', onDialogHidden);
});

onBeforeUnmount(() => {
    window.removeEventListener('popstate', onPopState);
    document.removeEventListener('cancel', onCancel, true);
    root.value?.closest('dialog')?.removeEventListener('hidden.bs.dialog', onDialogHidden);
});
</script>
