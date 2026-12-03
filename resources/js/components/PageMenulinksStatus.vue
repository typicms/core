<template>
    <MenulinksStatusDialog ref="menulinksStatusDialog" />
</template>

<script setup>
import { onBeforeUnmount, onMounted, useTemplateRef } from 'vue';

import fetcher from '../admin/fetcher';

import MenulinksStatusDialog from './MenulinksStatusDialog.vue';

const props = defineProps({
    url: {
        type: String,
        required: true,
    },
    form: {
        type: String,
        default: 'form.form',
    },
    pageStatus: {
        type: Object,
        default: () => ({}),
    },
});

const menulinksStatusDialog = useTemplateRef('menulinksStatusDialog');
let formElement = null;
let confirmed = false;

function newStatuses() {
    const statuses = {};

    formElement.querySelectorAll('input[type="checkbox"][name^="status["]').forEach((input) => {
        const locale = input.name.slice('status['.length, -1);
        const status = input.checked ? 1 : 0;

        if (Number(props.pageStatus[locale] ?? 0) !== status) {
            statuses[locale] = status;
        }
    });

    return statuses;
}

async function fetchMenulinks() {
    try {
        const response = await fetcher(props.url);
        return response.ok ? await response.json() : [];
    } catch {
        return [];
    }
}

function addHiddenInputs(selected) {
    formElement.querySelectorAll('input[name^="menulinks_status["]').forEach((input) => input.remove());

    Object.entries(selected).forEach(([locale, status]) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = `menulinks_status[${locale}]`;
        input.value = status;
        formElement.appendChild(input);
    });
}

async function onSubmit(event) {
    if (confirmed) {
        return;
    }

    const statuses = newStatuses();

    if (Object.keys(statuses).length === 0) {
        return;
    }

    event.preventDefault();
    const submitter = event.submitter;

    const selected = await menulinksStatusDialog.value.ask(await fetchMenulinks(), statuses);

    addHiddenInputs(selected ?? {});
    confirmed = true;
    formElement.requestSubmit(submitter);
}

onMounted(() => {
    formElement = document.querySelector(props.form);
    formElement?.addEventListener('submit', onSubmit);
});

onBeforeUnmount(() => {
    formElement?.removeEventListener('submit', onSubmit);
});
</script>
