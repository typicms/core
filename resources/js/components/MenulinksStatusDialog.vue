<template>
    <Teleport to="body">
        <dialog ref="dialogElement" class="dialog" :aria-labelledby="id + '-label'">
            <div class="dialog-header">
                <h1 :id="id + '-label'" class="dialog-title fs-lg">{{ t('Menu links') }}</h1>
                <button type="button" class="btn-close" data-bs-dismiss="dialog" :aria-label="t('Close')"></button>
            </div>
            <div class="dialog-body">
                <p>{{ t('This page appears in one or more menus. Do you also want to change the status of these menu links?') }}</p>
                <div v-for="change in changes" :key="change.locale" class="mb-3">
                    <div class="form-field d-inline-grid">
                        <input :id="id + '-' + change.locale" v-model="change.selected" class="check" type="checkbox" />
                        <label :for="id + '-' + change.locale">
                            {{
                                change.status === 1
                                    ? t('Publish menu links in {locale}', { locale: localeName(change.locale) })
                                    : t('Unpublish menu links in {locale}', { locale: localeName(change.locale) })
                            }}
                        </label>
                    </div>
                    <ul class="mb-0 mt-1">
                        <li v-for="menulink in change.menulinks" :key="menulink.id">{{ menulink.menu }} › {{ menulink.title[change.locale] || t('Untitled') }}</li>
                    </ul>
                </div>
            </div>
            <div class="dialog-footer">
                <button type="button" class="btn-sm btn-solid theme-secondary" data-bs-dismiss="dialog">{{ t('Cancel') }}</button>
                <button type="button" class="btn-sm btn-solid theme-primary" @click="confirm">{{ t('OK') }}</button>
            </div>
        </dialog>
    </Teleport>
</template>

<script setup>
import Dialog from 'bootstrap/js/dist/dialog.js';
import { onMounted, ref, useId, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const id = 'menulinks-status-dialog-' + useId();
const dialogElement = useTemplateRef('dialogElement');
const changes = ref([]);
let dialog = null;
let resolvePending = null;

function localeName(locale) {
    return window.TypiCMS.locales.find((item) => item.short === locale)?.long ?? locale.toUpperCase();
}

function settle(result) {
    if (resolvePending) {
        resolvePending(result);
        resolvePending = null;
    }
}

/**
 * Ask which locales should get their menu links status changed.
 * Resolves with an object { locale: status } (possibly empty) or null when nothing was asked.
 *
 * @param {Array} menulinks [{ id, menu, title: { locale: string }, status: { locale: int } }]
 * @param {Object} newStatuses { locale: 0|1 }
 */
function ask(menulinks, newStatuses) {
    changes.value = Object.entries(newStatuses)
        .map(([locale, status]) => ({
            locale,
            status: Number(status),
            selected: true,
            menulinks: menulinks.filter((menulink) => Number(menulink.status?.[locale] ?? 0) !== Number(status)),
        }))
        .filter((change) => change.menulinks.length > 0);

    if (changes.value.length === 0) {
        return Promise.resolve(null);
    }

    settle({});

    return new Promise((resolve) => {
        resolvePending = resolve;
        dialog.show();
    });
}

function confirm() {
    const selected = {};
    changes.value.filter((change) => change.selected).forEach((change) => (selected[change.locale] = change.status));
    settle(selected);
    dialog.hide();
}

onMounted(() => {
    dialog = new Dialog(dialogElement.value);
    dialogElement.value.addEventListener('hidden.bs.dialog', () => settle({}));
});

defineExpose({ ask });
</script>
