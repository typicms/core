<x-core::layouts.admin :title="__('Taxonomies')">
    <item-list
        url-base="/api/taxonomies"
        fields="id,title,name,validation_rule,position,result_string,modules"
        table="taxonomies"
        title="taxonomies"
        :publishable="false"
        :exportable="false"
        :searchable="['title,name,validation_rule,result_string']"
        :sorting="['position']"
        :draggable="$can('update taxonomies')"
    >
        <template #top-buttons v-if="$can('create taxonomies')">
            <x-core::create-button :url="route('admin::create-taxonomy')" :label="__('Create taxonomy')" />
        </template>

        <template #columns="{ sortArray }">
            <item-list-column-header
                name="checkbox"
                v-if="$can('update taxonomies')||$can('delete taxonomies')"
            ></item-list-column-header>
            <item-list-column-header
                name="position"
                sortable
                :sort-array="sortArray"
                :label="$t('Order')"
            ></item-list-column-header>
            <item-list-column-header name="terms" v-if="$can('update terms')"></item-list-column-header>
            <item-list-column-header
                name="name"
                sortable
                :sort-array="sortArray"
                :label="$t('Name')"
            ></item-list-column-header>
            <item-list-column-header
                name="title_translated"
                sortable
                :sort-array="sortArray"
                :label="$t('Title')"
            ></item-list-column-header>
            <item-list-column-header
                name="validation_rule"
                sortable
                :sort-array="sortArray"
                :label="$t('Validation rule')"
            ></item-list-column-header>
            <item-list-column-header
                name="result_string_translated"
                sortable
                :sort-array="sortArray"
                :label="$t('Info for search results')"
            ></item-list-column-header>
            <item-list-column-header name="modules" :label="$t('Modules')"></item-list-column-header>
        </template>

        <template #table-row="{ model, checkedModels, loading }">
            <td class="checkbox" v-if="$can('update taxonomies')||$can('delete taxonomies')">
                <item-list-checkbox
                    :model="model"
                    :checked-models-prop="checkedModels"
                    :loading="loading"
                ></item-list-checkbox>
            </td>
            <td class="drag-handle" v-if="$can('update taxonomies')">
                <i class="icon-grip-vertical"></i>
            </td>
            <td v-if="$can('update terms')">
                <a
                    class="btn-solid theme-secondary btn-xs"
                    :href="'/admin/taxonomies/' + model.id + '/terms'"
                >{{ __('Terms') }}</a>
            </td>
            <td>@{{ model.name }}</td>
            <td>
                <item-list-edit-link
                    :url="'/admin/taxonomies/' + model.id + '/edit'"
                    :enabled="$can('update taxonomies')"
                    :label="model.title_translated"
                ></item-list-edit-link>
            </td>
            <td>
                <small class="fg-secondary">@{{ model.validation_rule }}</small>
            </td>
            <td>@{{ model.result_string_translated }}</td>
            <td>
                <span class="badge theme-warning me-1" v-for="module in model.modules">@{{ module }}</span>
            </td>
        </template>
    </item-list>
</x-core::layouts.admin>
