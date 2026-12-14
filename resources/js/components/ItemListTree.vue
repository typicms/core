<template>
    <div :class="{ 'sub-list': subList }" class="item-list">
        <div :class="['item-list-header', { 'item-list-header-bordered': !subList }]">
            <div class="item-list-header-top">
                <h1 v-if="!subList" class="item-list-header-title">
                    {{ t(title.charAt(0).toUpperCase() + title.slice(1)) }}
                </h1>
                <h2 v-else class="item-list-header-subtitle">
                    {{ t(title.charAt(0).toUpperCase() + title.slice(1)) }}
                </h2>
                <slot name="top-buttons"></slot>
            </div>
            <div class="item-list-header-toolbar header-toolbar">
                <item-list-actions
                    v-if="$can('update ' + table) || $can('delete ' + table)"
                    :deletable="true"
                    :loading="loading"
                    :number-of-checked-models="numberOfCheckedModels"
                    :publishable="true"
                    :duplicable="false"
                    :table="table"
                    @destroy="destroy"
                    @publish="publish"
                    @unpublish="unpublish"
                ></item-list-actions>
                <slot name="buttons"></slot>
                <div class="d-flex align-items-center">
                    <div v-if="loading" class="spinner-border spinner-sm fg-body" role="status">
                        <span class="visually-hidden">{{ t('Loading…') }}</span>
                    </div>
                </div>
                <small v-if="!loading && total" class="fg-secondary align-self-center">
                    {{ t('# ' + title, total, { count: total }) }}
                </small>
                <div class="d-flex ms-auto gap-3">
                    <div v-if="searchable.length > 0" class="filters form-inline">
                        <label class="form-control form-control-sm form-adorn">
                            <span class="form-adorn-icon"><search-icon /></span>
                            <input v-model="searchString" :aria-label="t('Search')" class="form-ghost" type="search" @input="onSearchStringChanged" />
                        </label>
                    </div>
                    <div v-if="translatable && locales.length > 1" class="btn-group btn-group-sm">
                        <button
                            id="dropdownLangSwitcher"
                            aria-expanded="false"
                            aria-haspopup="true"
                            class="btn-solid theme-secondary"
                            data-bs-toggle="menu"
                            data-bs-placement="bottom-end"
                            type="button"
                        >
                            <span id="active-locale">{{ locales.find((item) => item.short === contentLocale).long }}</span>
                        </button>
                        <div aria-labelledby="dropdownLangSwitcher" class="menu">
                            <button v-for="locale in locales" :key="locale.short" :class="{ active: locale === contentLocale }" class="menu-item" type="button" @click="switchLocale(locale.short)">
                                {{ locale.long }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="item-list-body">
            <ol ref="treeElement" class="tree">
                <sortable-item
                    v-for="node in treeItems"
                    :id="node.key"
                    :key="node.key"
                    :disabled="!$can('update ' + table)"
                    :style="{ '--tree-depth': node.depth }"
                    class="tree-node"
                    handle=".tree-node-handle"
                    tag="li"
                    @pointerdown.capture="rememberPress"
                    @click="selectNode(node.item, $event)"
                >
                    <span class="tree-node-gap"></span>
                    <div class="tree-node-title">
                        <input
                            v-if="$can('delete ' + table) || $can('update ' + table)"
                            :checked="isChecked(node.item.data)"
                            class="check me-3"
                            type="checkbox"
                            @click="toggleCheck(node.item, $event)"
                        />

                        <span v-if="$can('update ' + table)" class="tree-node-handle me-3 ms-1" @click.stop>
                            <i class="icon-grip-vertical"></i>
                        </span>

                        <item-list-status-button :model="node.item.data" class="me-2"></item-list-status-button>
                        <house-icon v-if="node.item.data.is_home" class="fg-secondary me-1" size="16" />
                        <lock-icon v-if="node.item.data.private" class="fg-secondary me-1" size="16" />
                        <a v-if="$can('update ' + table)" :href="table + '/' + node.item.data.id + '/edit'" class="title item-list-edit-link">
                            {{ translatable ? node.item.data.title_translated : node.item.data.title }}
                        </a>
                        <div v-else class="title">{{ translatable ? node.item.data.title_translated : node.item.data.title }}</div>
                        <span v-if="node.item.data.redirect" :title="t('Redirect to first child')" class="d-flex fg-secondary me-1">
                            <corner-down-right-icon :aria-label="t('Redirect to first child')" class="mt-1" role="img" size="16" />
                        </span>
                        <div v-if="node.hasChildren" class="tree-node-toggle" @click.stop>
                            <button
                                :aria-expanded="!node.collapsed"
                                :aria-label="node.collapsed ? t('Expand') : t('Collapse')"
                                class="btn-text theme-secondary btn-sm tree-toggle-btn"
                                type="button"
                                @click.stop="toggle(node.item, $event)"
                            >
                                <chevron-right-icon v-if="node.collapsed" size="18" />
                                <chevron-down-icon v-else size="18" />
                            </button>
                        </div>

                        <a v-if="node.item.data.module" :href="'/admin/' + node.item.data.module" class="btn-xs btn-subtle theme-info rounded-pill fw-semibold pt-0 pb-0 tree-node-module">
                            {{ t(node.item.data.module.charAt(0).toUpperCase() + node.item.data.module.slice(1)) }}
                        </a>
                    </div>
                    <item-list-row-actions
                        :model="node.item.data"
                        :edit-url="table + '/' + node.item.data.id + '/edit'"
                        :create-child-url="$can('create ' + table) && !node.item.isLeaf ? table + '/create?parent_id=' + node.item.data.id : null"
                        :create-child-label="table === 'pages' ? t('Create a subpage') : t('Create a child menu link')"
                        :can-update="$can('update ' + table)"
                        :can-delete="$can('delete ' + table)"
                        :duplicable="$can('create ' + table)"
                        :publishable="true"
                        class="tree-node-actions"
                        @duplicate="duplicateNode(node.item)"
                        @toggle-status="toggleStatus(node.item)"
                        @destroy="destroyNode(node.item)"
                    ></item-list-row-actions>
                </sortable-item>
            </ol>
        </div>
        <MenulinksStatusDialog v-if="table === 'pages' && $can('update menulinks')" ref="menulinksStatusDialog" />
    </div>
</template>

<script setup>
import { ChevronDownIcon, ChevronRightIcon, CornerDownRightIcon, HouseIcon, LockIcon, SearchIcon } from '@lucide/vue';
import { makeSortableTree } from '@vue-dnd-kit/core';
import { computed, nextTick, ref, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';

import fetcher from '../admin/fetcher';
import toast from '../admin/toast.ts';
import useHelpers from '../composables/useHelpers.ts';

import ItemListActions from './ItemListActions.vue';
import ItemListRowActions from './ItemListRowActions.vue';
import MenulinksStatusDialog from './MenulinksStatusDialog.vue';
import SortableItem from './SortableItem.vue';

const { t } = useI18n();
const { $can } = useHelpers();

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    urlBase: {
        type: String,
        required: true,
    },
    table: {
        type: String,
        required: true,
    },
    fields: {
        type: String,
    },
    searchable: {
        type: Array,
        default: () => [],
    },
    translatable: {
        type: Boolean,
        default: true,
    },
    subList: {
        type: Boolean,
        default: false,
    },
});

const loadingTimeout = ref(null);
const fetchTimeout = ref(null);
const searchString = ref(null);
const locales = ref(window.TypiCMS.locales);
const contentLocale = ref(window.TypiCMS.content_locale);
const loading = ref(false);
const models = ref([]);
const total = ref(null);
const checkedItems = ref([]);
const collapsed = ref(new Set());
const treeElement = useTemplateRef('treeElement');
const menulinksStatusDialog = useTemplateRef('menulinksStatusDialog');

const searchQuery = computed(() => {
    if (searchString.value === null) {
        return '';
    }
    return props.searchable.map((item) => 'filter[' + item + ']=' + searchString.value).join('&');
});

const url = computed(() => {
    const query = ['fields[' + props.table + ']=' + props.fields];

    if (props.translatable) {
        query.push('locale=' + contentLocale.value);
    }
    if (searchQuery.value !== '') {
        query.push(searchQuery.value);
    }

    return props.urlBase + '?' + query.join('&');
});

const numberOfCheckedModels = computed(() => {
    return checkedItems.value.length;
});

const { items: treeItems } = makeSortableTree(treeElement, {
    items: models,
    collapsed,
    indentation: 28,
    nesting: 'offset',
    canNest: (node, parent) => !parent.isLeaf,
    onDrop: (event) => {
        expandParent(event.to.parentKey);
        indentOverlay(event.to.parentKey);
        nextTick(() => drop(event));
    },
});

// The overlay keeps the indent it had when the drag started: give it the new one,
// so it lands on the row instead of where the row was.
function indentOverlay(parentId) {
    const overlayNode = document.querySelector('[data-dnd-overlay] .tree-node');
    if (!overlayNode) {
        return;
    }
    const parent = parentId === null ? null : treeItems.value.find((node) => node.key === parentId);
    overlayNode.style.setProperty('--tree-depth', String(parent ? parent.depth + 1 : 0));
}

// Expanded before the drop is written, so the drop animation lands on the visible row.
function expandParent(parentId) {
    if (parentId === null || !collapsed.value.has(parentId)) {
        return;
    }
    const preferences = {};
    setCollapsed(findNode(parentId), false, preferences);
    savePreferences(preferences);
}

fetchData();

function isChecked(model) {
    return checkedItems.value.some((item) => item.id === model.id);
}

function traverse(nodes, callback) {
    nodes.forEach((node) => {
        callback(node);
        traverse(node.children ?? [], callback);
    });
}

function findNode(id) {
    let found = null;
    traverse(models.value, (node) => {
        if (node.id === id) {
            found = node;
        }
    });
    return found;
}

function hasChildren(node) {
    return (node.children ?? []).length > 0;
}

function checkNone() {
    checkedItems.value = [];
}

async function fetchData() {
    startLoading();
    try {
        const response = await fetcher(url.value);
        if (!response.ok) {
            const responseData = await response.json();
            throw new Error(responseData.message);
        }
        const data = await response.json();
        models.value = data.models;
        total.value = data.total;
        const collapsedIds = new Set();
        traverse(models.value, (node) => {
            if (!node.isExpanded) {
                collapsedIds.add(node.id);
            }
        });
        collapsed.value = collapsedIds;
        stopLoading();
    } catch (error) {
        toast.error(t(error.message) || t('An error occurred with the data fetch.'));
    }
}

function onSearchStringChanged() {
    clearTimeout(fetchTimeout.value);
    fetchTimeout.value = setTimeout(() => {
        checkedItems.value = [];
        fetchData();
    }, 200);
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

async function switchLocale(locale) {
    startLoading();
    contentLocale.value = locale;
    try {
        const response = await fetcher('/admin/_locale/' + locale);
        if (!response.ok) {
            const responseData = await response.json();
            throw new Error(responseData.message);
        }
        stopLoading();
        await fetchData();
    } catch (error) {
        toast.error(t(error.message));
    }
}

async function destroy() {
    const deleteLimit = 100;

    if (checkedItems.value.length > deleteLimit) {
        toast.error(
            t('Impossible to delete more than # items in one go.', {
                deleteLimit,
            }),
        );
        return false;
    }
    if (
        !window.confirm(
            t('Are you sure you want to delete # items?', numberOfCheckedModels.value, {
                count: numberOfCheckedModels.value,
            }),
        )
    ) {
        return false;
    }

    startLoading();

    let successCount = 0;
    let failCount = 0;

    for (const model of checkedItems.value) {
        try {
            const response = await fetcher(props.urlBase + '/' + model.id, {
                method: 'DELETE',
            });
            if (response.ok) {
                successCount++;
            } else {
                failCount++;
            }
        } catch {
            failCount++;
        }
    }

    if (successCount > 0) {
        toast.success(
            t('# items deleted', successCount, {
                count: successCount,
            }),
        );
    }
    if (failCount > 0) {
        toast.error(t('Some items could not be deleted.'));
    }

    stopLoading();
    checkNone();
    await fetchData();
}

function publish() {
    if (
        !window.confirm(
            t('Are you sure you want to publish # items?', checkedItems.value.length, {
                count: checkedItems.value.length,
            }),
        )
    ) {
        return false;
    }
    setStatus(1);
}

function unpublish() {
    if (
        !window.confirm(
            t('Are you sure you want to unpublish # items?', checkedItems.value.length, {
                count: checkedItems.value.length,
            }),
        )
    ) {
        return false;
    }
    setStatus(0);
}

async function setStatus(status) {
    const newData = {
            status: {},
        },
        label = status === 1 ? 'published' : 'unpublished';
    let statusVar = 'status';

    if (props.translatable) {
        statusVar = 'status_translated';
        newData.status[contentLocale.value] = status;
    } else {
        newData.status = status;
    }

    // Update local data first
    checkedItems.value.forEach((checkedModel) => {
        const node = findNode(checkedModel.id);
        if (node) {
            node.data[statusVar] = status;
        }
    });

    startLoading();

    const updatePromises = checkedItems.value.map(async (model) => {
        try {
            const response = await fetcher(props.urlBase + '/' + model.id, {
                method: 'PATCH',
                body: JSON.stringify(newData),
            });
            return response.ok ? { success: true } : { success: false };
        } catch {
            return { success: false };
        }
    });

    const results = await Promise.all(updatePromises);
    const successes = results.filter((result) => result.success);

    if (successes.length > 0) {
        toast.success(
            t('# items ' + label, successes.length, {
                count: successes.length,
            }),
        );
    }
    if (successes.length < checkedItems.value.length) {
        toast.error(t('Some items could not be updated.'));
    }

    const pageIds = checkedItems.value.map((model) => model.id);

    stopLoading();
    checkNone();
    await fetchData();

    if (successes.length > 0) {
        await askMenulinksStatus(pageIds, status);
    }
}

async function drop(event) {
    const movedId = event.keys[0];
    const parentId = event.to.parentKey;
    const parent = parentId === null ? null : findNode(parentId);
    const siblings = parent ? parent.children : models.value;

    const list = siblings.map((node) => {
        node.data.parent_id = parentId;
        if (parent?.data.private) {
            node.data.private = true;
        }
        return node.data;
    });

    try {
        const response = await fetcher(props.urlBase + '/sort', {
            method: 'POST',
            body: JSON.stringify({ moved: movedId, item: list }),
        });
        if (!response.ok) {
            const responseData = await response.json();
            throw new Error(responseData.message);
        }
    } catch (error) {
        toast.error(t(error.message) || t('Sorry, an error occurred.'));
    }
}

function setCollapsed(node, isCollapsed, preferences) {
    const nextCollapsed = new Set(collapsed.value);
    if (isCollapsed) {
        nextCollapsed.add(node.id);
    } else {
        nextCollapsed.delete(node.id);
    }
    collapsed.value = nextCollapsed;
    preferences[props.title.toLowerCase() + '_' + node.id + '_collapsed'] = isCollapsed;
}

async function toggle(node, event) {
    const isCollapsed = !collapsed.value.has(node.id);
    const preferences = {};

    setCollapsed(node, isCollapsed, preferences);

    // Option key (altKey) expands or collapses all descendants.
    if (event?.altKey) {
        traverse(node.children ?? [], (childNode) => {
            if (hasChildren(childNode)) {
                setCollapsed(childNode, isCollapsed, preferences);
            }
        });
    }

    await savePreferences(preferences);
}

async function savePreferences(preferences) {
    if (Object.keys(preferences).length === 0) {
        return;
    }

    try {
        const response = await fetcher('/api/users/current/update-preferences', {
            method: 'POST',
            body: JSON.stringify(preferences),
        });
        if (!response.ok) {
            const responseData = await response.json();
            throw new Error(responseData.message);
        }
    } catch {
        toast.error(t('User preferences couldn’t be set.'));
    }
}

// A press on the handle is released on the row: its click targets the row, not the handle.
let pressedOnHandle = false;

function rememberPress(event) {
    pressedOnHandle = event.target.closest('.tree-node-handle') !== null;
}

function selectNode(node, event) {
    if (!($can('update ' + props.table) || $can('delete ' + props.table))) {
        return;
    }
    if (pressedOnHandle || event.target.closest('a, button, input, label, .tree-node-handle')) {
        return;
    }
    toggleCheck(node, event);
}

function toggleCheck(node, event) {
    const isChecking = !isChecked(node.data);

    setChecked(node.data, isChecking);

    // Option key (altKey) expands the node and checks or unchecks all descendants.
    if (!event.altKey || !hasChildren(node)) {
        return;
    }

    const preferences = {};
    const expand = (currentNode) => {
        if (hasChildren(currentNode) && collapsed.value.has(currentNode.id)) {
            setCollapsed(currentNode, false, preferences);
        }
    };

    expand(node);
    traverse(node.children, (childNode) => {
        expand(childNode);
        setChecked(childNode.data, isChecking);
    });

    savePreferences(preferences);
}

function setChecked(model, checked) {
    const index = checkedItems.value.findIndex((item) => item.id === model.id);

    if (checked && index === -1) {
        checkedItems.value.push(model);
    }
    if (!checked && index > -1) {
        checkedItems.value.splice(index, 1);
    }
}

async function duplicateNode(node) {
    const title = (props.translatable ? node.data.title_translated : node.data.title) || '#' + node.data.id;
    if (!window.confirm(t('Are you sure you want to duplicate “{title}”?', { title }))) {
        return;
    }

    startLoading();
    try {
        const response = await fetcher(props.urlBase + '/' + node.data.id + '/duplicate', { method: 'POST' });
        if (!response.ok) {
            const responseData = await response.json();
            throw new Error(responseData.message);
        }
        toast.success(t('# items duplicated', 1, { count: 1 }));
    } catch (error) {
        toast.error(t(error.message) || t('Sorry, an error occurred.'));
    }
    stopLoading();
    await fetchData();
}

async function destroyNode(node) {
    const previouslyChecked = checkedItems.value;
    checkedItems.value = [node.data];
    if ((await destroy()) === false) {
        checkedItems.value = previouslyChecked;
    }
}

async function toggleStatus(node) {
    const statusVar = props.translatable ? 'status_translated' : 'status',
        originalStatus = node.data[statusVar],
        status = parseInt(originalStatus) || 0,
        newStatus = Math.abs(status - 1),
        data = {
            status: {},
        },
        label = newStatus === 1 ? 'published' : 'unpublished';

    if (props.translatable) {
        data.status[contentLocale.value] = newStatus;
    } else {
        data.status = newStatus;
    }
    node.data[statusVar] = newStatus;

    try {
        const response = await fetcher(props.urlBase + '/' + node.data.id, {
            method: 'PATCH',
            body: JSON.stringify(data),
        });
        if (!response.ok) {
            const responseData = await response.json();
            throw new Error(responseData.message);
        }
        toast.success(t('Item is ' + label + '.'));
    } catch (error) {
        node.data[statusVar] = originalStatus;
        toast.error(t(error.message) || t('Sorry, an error occurred.'));
        return;
    }

    await askMenulinksStatus([node.data.id], newStatus);
}

async function askMenulinksStatus(ids, status) {
    if (!menulinksStatusDialog.value || !props.translatable) {
        return;
    }

    const items = await Promise.all(
        ids.map(async (id) => {
            try {
                const response = await fetcher(props.urlBase + '/' + id + '/menulinks');
                return { id, menulinks: response.ok ? await response.json() : [] };
            } catch {
                return { id, menulinks: [] };
            }
        }),
    );

    const selected = await menulinksStatusDialog.value.ask(
        items.flatMap((item) => item.menulinks),
        { [contentLocale.value]: status },
    );

    if (!selected || Object.keys(selected).length === 0) {
        return;
    }

    const results = await Promise.all(
        items
            .filter((item) => item.menulinks.length > 0)
            .map(async (item) => {
                try {
                    const response = await fetcher(props.urlBase + '/' + item.id + '/menulinks', {
                        method: 'PATCH',
                        body: JSON.stringify({ status: selected }),
                    });
                    return response.ok;
                } catch {
                    return false;
                }
            }),
    );

    if (results.every(Boolean)) {
        toast.success(t('Menu links updated.'));
    } else {
        toast.error(t('Some items could not be updated.'));
    }
}
</script>
