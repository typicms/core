@props(['locales' => locales()])

<x-transbootform::text :label="__('Title')" name="title" />
<x-core::slug-field></x-core::slug-field>
