<x-core::layouts.admin :title="__('Content blocks')">
    <item-list
        url-base="/api/blocks"
        fields="id,name,body,status,body"
        table="blocks"
        title="blocks"
        :searchable="['name,body']"
        :sorting="['name']"
    >
        <template #top-buttons v-if="$can('create blocks')">
            <x-core::create-button :url="route('admin::create-block')" :label="__('Create block')" />
        </template>

        <template #columns="{ sortArray }">
            <item-list-column-header
                name="checkbox"
                v-if="$can('update blocks')||$can('delete blocks')"
            ></item-list-column-header>
            <item-list-column-header
                name="status_translated"
                sortable
                :sort-array="sortArray"
                :label="$t('Status')"
            ></item-list-column-header>
            <item-list-column-header
                name="name"
                sortable
                :sort-array="sortArray"
                :label="$t('Name')"
            ></item-list-column-header>
            <item-list-column-header
                name="body_translated"
                sortable
                :sort-array="sortArray"
                :label="$t('Content')"
            ></item-list-column-header>
        </template>

        <template #table-row="{ model, checkedModels, loading }">
            <td class="checkbox" v-if="$can('update blocks')||$can('delete blocks')">
                <item-list-checkbox
                    :model="model"
                    :checked-models-prop="checkedModels"
                    :loading="loading"
                ></item-list-checkbox>
            </td>
            <td>
                <item-list-status-button :model="model"></item-list-status-button>
            </td>
            <td>
                <item-list-edit-link :url="'/admin/blocks/' + model.id + '/edit'" :enabled="$can('update blocks')"
                    ><span class="badge theme-secondary">@{{ model.name }}</span></item-list-edit-link>
            </td>
            <td>@{{ model.body_translated }}</td>
        </template>
    </item-list>
</x-core::layouts.admin>
