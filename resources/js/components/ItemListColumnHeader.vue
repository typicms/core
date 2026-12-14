<template>
    <th v-if="name === 'checkbox'" :class="classes">
        <input
            v-if="itemList"
            :aria-label="t('Select all')"
            :checked="itemList.allChecked.value"
            :disabled="!itemList.filteredItems.value.length || itemList.loading.value"
            class="check"
            type="checkbox"
            @click="itemList.allChecked.value ? itemList.checkNone() : itemList.checkAll()"
        />
    </th>
    <th v-else :class="classes" :title="name === 'position' ? label : null" @click="sort">
        <span :class="{ 'visually-hidden': name === 'position' }">{{ label }}</span>
    </th>
</template>

<script setup>
import { computed, inject } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const itemList = inject('itemList', null);

const props = defineProps({
    name: {
        type: String,
        required: true,
    },
    label: {
        type: String,
        default: '',
    },
    sortable: {
        type: Boolean,
        default: false,
    },
    sortArray: {
        type: Array,
        default: () => {
            return [];
        },
    },
});

const column = computed(() => {
    return props.name;
});

const classes = computed(() => {
    const classes = [];
    classes.push(props.name);
    if (props.sortable) {
        classes.push('th-sort');
    }
    if (props.sortArray.indexOf(column.value) !== -1) {
        classes.push('th-sort-asc');
    }
    if (props.sortArray.indexOf('-' + column.value) !== -1) {
        classes.push('th-sort-desc');
    }
    return classes.join(' ');
});

function sort() {
    if (props.sortable) {
        let sort = [column.value];
        if (props.sortArray.indexOf(column.value) !== -1) {
            sort = ['-' + column.value];
        }
        if (props.sortArray.indexOf('-' + column.value) !== -1) {
            sort = [column.value];
        }
        emitter.emit('sort', sort);
    }
}
</script>
