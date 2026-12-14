<x-core::layouts.admin :title="__('Users')">
    <item-list
        url-base="/api/users"
        fields="id,first_name,last_name,email,activated,superuser,roles.name"
        table="users"
        title="users"
        include="roles,rolesCount"
        :translatable="false"
        :publishable="false"
        :exportable="true"
        :searchable="['first_name,last_name,email']"
        :sorting="['first_name']"
    >
        <template #top-buttons v-if="$can('create users')">
            <x-core::create-button :url="route('admin::create-user')" :label="__('Create user')" />
        </template>

        <template #columns="{ sortArray }">
            <item-list-column-header
                name="checkbox"
                v-if="$can('update users')||$can('delete users')"
            ></item-list-column-header>
            <item-list-column-header name="impersonate" v-if="$can('impersonate users')"></item-list-column-header>
            <item-list-column-header
                name="first_name"
                sortable
                :sort-array="sortArray"
                :label="$t('First name')"
            ></item-list-column-header>
            <item-list-column-header
                name="last_name"
                sortable
                :sort-array="sortArray"
                :label="$t('Last name')"
            ></item-list-column-header>
            <item-list-column-header
                name="email"
                sortable
                :sort-array="sortArray"
                :label="$t('Email')"
            ></item-list-column-header>
            <item-list-column-header
                name="activated"
                sortable
                :sort-array="sortArray"
                :label="$t('Activated')"
            ></item-list-column-header>
            <item-list-column-header
                name="roles_count"
                sortable
                :sort-array="sortArray"
                :label="$t('Roles')"
            ></item-list-column-header>
        </template>

        <template #table-row="{ model, checkedModels, loading }">
            <td class="checkbox" v-if="$can('update users')||$can('delete users')">
                <item-list-checkbox
                    :model="model"
                    :checked-models-prop="checkedModels"
                    :loading="loading"
                ></item-list-checkbox>
            </td>
            <td v-if="$can('impersonate users')">
                <a
                    class="btn-text theme-secondary btn-xs btn-icon"
                    title="{{ __('Impersonate') }}"
                    aria-label="{{ __('Impersonate') }}"
                    onclick="if(!confirm('{{ __('Impersonate this user?') }}'))return false"
                    :href="'/admin/users/' + model.id + '/impersonate'"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 11c-1.5 0-2.5.5-3 2" />
                        <path d="M4 6a2 2 0 0 0-2 2v4a5 5 0 0 0 5 5 8 8 0 0 1 5 2 8 8 0 0 1 5-2 5 5 0 0 0 5-5V8a2 2 0 0 0-2-2h-3a8 8 0 0 0-5 2 8 8 0 0 0-5-2z" />
                        <path d="M6 11c1.5 0 2.5.5 3 2" />
                    </svg>
                </a>
            </td>
            <td>
                <item-list-edit-link
                    :url="'/admin/users/' + model.id + '/edit'"
                    :enabled="$can('update users')"
                    :label="model.first_name"
                ></item-list-edit-link>
            </td>
            <td>
                <item-list-edit-link
                    :url="'/admin/users/' + model.id + '/edit'"
                    :enabled="$can('update users')"
                    :label="model.last_name"
                ></item-list-edit-link>
            </td>
            <td>
                <a :href="'mailto:' + model.email">@{{ model.email }}</a>
            </td>
            <td>
                <span class="badge theme-warning" v-if="model.activated">{{ __('Yes') }}</span>
                <span class="badge theme-secondary" v-else>{{ __('No') }}</span>
            </td>
            <td>
                @if (auth()->user()->isSuperUser())
                    <span class="badge theme-warning me-1" v-if="model.superuser">Superuser</span>
                @endif

                <span class="badge theme-info me-1" v-for="role in model.roles">@{{ role.name }}</span>
            </td>
        </template>
    </item-list>
</x-core::layouts.admin>
