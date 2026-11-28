@extends('layouts.app')

@section('title', __('ui.notifications.title'))
@section('header', __('ui.notifications.header'))

@section('content')
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-sm font-bold text-slate-900">{{ __('ui.notifications.your_alerts', ['total' => $notifications->total()]) }}</h2>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold">
                {{ __('ui.notifications.mark_all_read') }}
            </button>
        </form>
    </div>

    <div class="divide-y divide-slate-100">
        @forelse ($notifications as $notif)
            <div class="p-4 flex items-start justify-between gap-4 {{ $notif->is_read ? 'bg-white' : 'bg-teal-50/50' }}">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        @if (! $notif->is_read)
                            <span class="w-2 h-2 rounded-full bg-teal-600"></span>
                        @endif
                        <span class="text-sm font-bold text-slate-900">{{ $notif->title }}</span>
                        <span class="text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">{{ $notif->type }}</span>
                    </div>
                    <p class="text-xs text-slate-700">{{ $notif->message }}</p>
                    <div class="text-[11px] text-slate-400">
                        {{ $notif->created_at?->diffForHumans() }}
                        @if ($notif->shipment)
                            &bull; <a href="{{ route('shipments.show', $notif->shipment) }}" class="text-teal-600 hover:underline">{{ __('ui.notifications.view_shipment', ['number' => $notif->shipment->shipment_number]) }}</a>
                        @endif
                    </div>
                </div>

                @if (! $notif->is_read)
                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            {{ __('ui.notifications.mark_read') }}
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="p-8 text-center text-sm text-slate-500">{{ __('ui.notifications.none') }}</div>
        @endforelse
    </div>

    <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $notifications->links() }}</div>
</div>
@endsection
