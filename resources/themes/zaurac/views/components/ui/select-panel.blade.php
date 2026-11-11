@props([
    'withText'   => false,
    'emptyLabel' => null,
])

@if ($withText)
    <div class="select-search" x-show="searchable">
        <input
            type="search"
            x-ref="search"
            autocomplete="off"
            placeholder="Ara"
            @input="search($event.target.value)"
            @keydown.down.prevent="move(1)"
            @keydown.up.prevent="move(-1)"
            @keydown.enter.prevent="pick()"
            @keydown.tab="hide()"
        >
    </div>
@endif

<div x-ref="list" class="select-list">
    @if ($emptyLabel !== null)
        <template x-if="! query">
            <div @click="choose(null)" class="select-option is-empty" :class="empty && 'is-chosen'">
                <span class="select-mark" aria-hidden="true"></span>
                {{ $emptyLabel }}
            </div>
        </template>
    @endif

    <template x-for="(item, index) in filtered" :key="item.value">
        <div
            @click="choose(item)"
            @mousemove="active = index"
            class="select-option"
            :class="{ 'is-chosen': chosen(item.value), 'is-active': active === index }"
        >
            <template x-if="item.icon">
                <span class="select-icon" x-html="item.icon"></span>
            </template>

            <template x-if="! item.icon">
                <span class="select-mark" aria-hidden="true"></span>
            </template>

            <span class="select-text" x-html="marked(item.label)"></span>
        </div>
    </template>

    <template x-if="filtered.length === 0">
        <div class="select-none">Sonuç bulunamadı</div>
    </template>
</div>
