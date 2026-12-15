<x-core::layouts.admin :title="isset($file) ? $file->presentTitle() : __('Files')">
    <file-manager-content
        :modal="false"
        @isset($file)
            :initial-file="{{ json_encode($file->only(['id', 'name', 'type', 'folder_id'])) }}"
        @endisset
    ></file-manager-content>
</x-core::layouts.admin>
