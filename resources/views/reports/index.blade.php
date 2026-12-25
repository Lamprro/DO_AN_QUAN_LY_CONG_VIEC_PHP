<x-layout title="Các bản báo cáo"><section class="card" data-page="report-index"><h1>Các bản báo cáo của tôi</h1><a href="{{ route('workspaces.dashboard', [$workspace, 'project_id' => $filters['project_id'] ?? null]) }}">Về tổng quan báo cáo</a>
<form method="GET" data-form="report-list-filter" class="list-filter-fields with-action">
    <x-input name="created_from" label="Tạo từ ngày" type="date" :value="$filters['created_from']??''"/>
    <x-input name="created_to" label="Tạo đến ngày (không gồm)" type="date" :value="$filters['created_to']??''"/>
    <div class="field">@include('reports._project-filter')</div>
    <button type="submit">Lọc danh sách</button></form></section>
@forelse($snapshots as $snapshot)<section class="card" data-report-id="{{ $snapshot->id }}"><a href="{{ route('workspaces.reports.show',[$workspace,$snapshot]) }}">{{ \App\Support\UiDate::day($snapshot->metrics_json['period']['from']) }} → {{ \App\Support\UiDate::day($snapshot->metrics_json['period']['to']) }} · {{ $snapshot->metrics_json['filters']['project_name']??'Tổng hợp được phép xem' }}</a><p>Tạo {{ $snapshot->created_at->setTimezone(auth()->user()->timezone)->format('d/m/Y H:i') }}</p></section>@empty<section class="card">Chưa có bản báo cáo được phép xem.</section>@endforelse
{{ $snapshots->links() }}</x-layout>
