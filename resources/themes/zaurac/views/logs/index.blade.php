@php
    use crudPackage\Support\ActivityLog;
    use crudPackage\Support\Permissions;
    use Spatie\Activitylog\Models\Activity;

    $detail = Permissions::allows('logs.show');

    $columns =
        [
            [
                'type'     => 'lead',
                'label'    => 'Modül',
                'width'    => '1.38fr',
                'sortable' => 'log_name',
                'noAvatar' => true,
                'plain'    => true,
                'name'     => fn (Activity $log) => ActivityLog::table($log->log_name),
                'sub'      => fn (Activity $log) => ActivityLog::subject($log, false),
            ],
            [
                'label'    => 'Kayıt',
                'width'    => '80px',
                'sortable' => 'subject_id',
                'class'    => 'is-mono',
                'mobile'   => true,
                'value'    => fn (Activity $log) => $log->subject_id ? '#' . $log->subject_id : '—',
            ],
            [
                'type'     => 'status',
                'label'    => 'İşlem',
                'width'    => '150px',
                'sortable' => 'description',
                'value'    => fn (Activity $log) => ActivityLog::label($log->description),
                'tone'     => fn (Activity $log) => ActivityLog::mark($log->description),
            ],
            [
                'label'    => 'İşlemi yapan',
                'width'    => '1fr',
                'sortable' => 'causer_id',
                'mobile'   => true,
                'value'    => fn (Activity $log) => $log->causer?->name ?? 'Sistem',
                'class'    => fn (Activity $log) => $log->causer ? null : 'is-system',
            ],
            [
                'label'    => 'Zaman',
                'width'    => '180px',
                'sortable' => 'created_at',
                'sorted'   => 'desc',
                'mobile'   => true,
                'class'    => 'is-when',
                'value'    => fn (Activity $log) => $log->created_at?->format('d.m.Y'),
                'sub'      => fn (Activity $log) => $log->created_at?->format('H:i:s'),
            ],
            [
                'label'  => '',
                'width'  => '70px',
                'align'  => 'right',
                'mobile' => $detail,
                'class'  => 'is-detail',
                'value'  => $detail ? 'Detay →' : null,
                'href'   => fn (Activity $log) => $detail ? route('logs.show', $log) : null,
            ],
        ];
@endphp

<x-crudPackage::layouts.app
    title="Geçmiş"
    :breadcrumb="[['label' => 'Yönetim'], ['label' => 'Geçmiş']]"
    description="Panelde yapılan her ekleme, düzenleme ve silme. Detayda kaydın eski ve yeni hali yan yana görünür."
>
    <x-crudPackage::ui.datatable
        heading="Geçmiş"
        :subheading="$total . ' kayıt'"
        :columns="$columns"
        :rows="$logs"
        :search="['name' => 'q', 'placeholder' => 'Ara']"
        :filters="[
            ['name' => 'event',     'label' => 'İşlem türü',       'options' => $events, 'display' => 'tabs', 'counts' => $eventCounts, 'sort' => false],
            ['name' => 'table',     'label' => 'Modül',            'options' => $tables, 'width' => '1.2fr'],
            ['name' => 'user',      'label' => 'İşlemi yapan',     'options' => $users,  'width' => '1fr'],
            ['name' => 'baslangic', 'label' => 'Başlangıç tarihi', 'type' => 'date',    'width' => '0.9fr'],
            ['name' => 'bitis',     'label' => 'Bitiş tarihi',     'type' => 'date',    'width' => '0.9fr'],
        ]"
        :total="$total"
        item-label="işlem"
        unit="işlemden"
        record-label="log kaydını"
        empty-title="Log bulunamadı"
        empty-message="Bu filtrelerle eşleşen işlem yok."
    />
</x-crudPackage::layouts.app>
