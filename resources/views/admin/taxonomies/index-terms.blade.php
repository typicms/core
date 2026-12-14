<x-core::layouts.admin :title="__('Terms')">
    <item-list
        url-base="/api/taxonomies/{{ $taxonomy->id }}/terms"
        fields="id,taxonomy_id,title,position"
        table="terms"
        title="terms"
        :publishable="false"
        :exportable="false"
        :searchable="['title']"
        :sorting="['position']"
        :draggable="$can('update terms')"
    >
        <template #back-button>
            <x-core::back-button :back-url="route('admin::index-taxonomies')" :back-label="__('Taxonomies')" />
        </template>

        <template #top-buttons>
            <span v-if="$can('create terms')">
                <x-core::create-button :url="route('admin::create-term', $taxonomy)" :label="__('Create term')" />
            </span>
        </template>

        <template #columns="{ sortArray }">
            <item-list-column-header
                name="checkbox"
                v-if="$can('update terms')||$can('delete terms')"
            ></item-list-column-header>
            <item-list-column-header
                name="position"
                sortable
                :sort-array="sortArray"
                :label="$t('Order')"
            ></item-list-column-header>
            <item-list-column-header
                name="title_translated"
                sortable
                :sort-array="sortArray"
                :label="$t('Title')"
            ></item-list-column-header>
        </template>

        <template #table-row="{ model, checkedModels, loading }">
            <td class="checkbox" v-if="$can('update terms')||$can('delete terms')">
                <item-list-checkbox
                    :model="model"
                    :checked-models-prop="checkedModels"
                    :loading="loading"
                ></item-list-checkbox>
            </td>
            <td class="drag-handle" v-if="$can('update terms')">
                <i class="icon-grip-vertical"></i>
            </td>
            <td>
                <item-list-edit-link
                    :url="'/admin/taxonomies/' + model.taxonomy_id + '/terms/' + model.id + '/edit'"
                    :enabled="$can('update terms')"
                    :label="model.title_translated"
                ></item-list-edit-link>
            </td>
        </template>
    </item-list>
</x-core::layouts.admin>
