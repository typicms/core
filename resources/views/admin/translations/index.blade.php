<x-core::layouts.admin :title="__('Translations')">
    <item-list
        url-base="/api/translations"
        fields="id,key,translation"
        table="translations"
        title="translations"
        :publishable="false"
        :searchable="['key,translation']"
        :sorting="['key']"
    >
        <template #top-buttons v-if="$can('create translations')">
            <x-core::create-button :url="route('admin::create-translation')" :label="__('Create translation')" />
        </template>

        <template #columns="{ sortArray }">
            <item-list-column-header
                name="checkbox"
                v-if="$can('update translations')||$can('delete translations')"
            ></item-list-column-header>
            <item-list-column-header
                name="key"
                sortable
                :sort-array="sortArray"
                :label="$t('Key')"
            ></item-list-column-header>
            <item-list-column-header
                name="translation_translated"
                sortable
                :sort-array="sortArray"
                :label="$t('Translation')"
            ></item-list-column-header>
        </template>

        <template #table-row="{ model, checkedModels, loading }">
            <td class="checkbox" v-if="$can('update translations')||$can('delete translations')">
                <item-list-checkbox
                    :model="model"
                    :checked-models-prop="checkedModels"
                    :loading="loading"
                ></item-list-checkbox>
            </td>
            <td>
                <item-list-edit-link
                    :url="'/admin/translations/' + model.id + '/edit'"
                    :enabled="$can('update translations')"
                    :label="model.key"
                ></item-list-edit-link>
            </td>
            <td>@{{ model.translation_translated }}</td>
        </template>
    </item-list>
</x-core::layouts.admin>
