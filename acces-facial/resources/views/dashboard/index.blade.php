@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('page-title', 'Tableau de bord')
@section('page-subtitle', now()->format('d/m/Y'))

@section('content')
<div class="px-8 py-6">

    {{-- MÉTRIQUES --}}
    <div class="grid grid-cols-4 gap-5 mb-8">
        <div class="bg-white rounded-xl p-5 border border-gray-100 hover:shadow-md transition">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Passages aujourd'hui</p>
                    <p class="text-3xl font-bold text-gray-900">{{ $stats['total'] }}</p>
                </div>
                <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-gray-100 hover:shadow-md transition">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Accès autorisés</p>
                    <p class="text-3xl font-bold text-green-600">{{ $stats['autorises'] }}</p>
                </div>
                <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-gray-100 hover:shadow-md transition">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Accès refusés</p>
                    <p class="text-3xl font-bold text-red-500">{{ $stats['refuses'] }}</p>
                </div>
                <div class="w-10 h-10 bg-red-50 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-gray-100 hover:shadow-md transition">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Visages inconnus</p>
                    <p class="text-3xl font-bold text-orange-500">{{ $stats['inconnus'] }}</p>
                </div>
                <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- GRILLE --}}
    <div class="grid grid-cols-3 gap-6">

        {{-- Derniers passages --}}
        <div class="col-span-2 bg-white rounded-xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-50 flex items-center justify-between">
                <h2 class="font-semibold text-gray-900 text-sm">Derniers passages</h2>
                <a href="{{ route('historique.index') }}" class="text-xs text-blue-600 hover:underline">Voir tout</a>
            </div>
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Élève</th>
                        <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Heure</th>
                        <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($dernierPassages as $passage)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="px-6 py-3.5 flex items-center gap-3">
                            <div class="avatar text-xs">
                                {{ strtoupper(substr($passage->personne?->prenom ?? 'I', 0, 1)) }}{{ strtoupper(substr($passage->personne?->nom ?? 'N', 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900">
                                    {{ $passage->personne ? $passage->personne->prenom.' '.$passage->personne->nom : 'Inconnu' }}
                                </p>
                                <p class="text-xs text-gray-400">{{ $passage->personne?->classe ?? '—' }}</p>
                            </div>
                        </td>
                        <td class="px-6 py-3.5 text-sm text-gray-600 mono">
                            {{ $passage->created_at->format('H:i') }}
                        </td>
                        <td class="px-6 py-3.5">
                            <span class="status-badge {{ $passage->statut === 'autorise' ? 'badge-green' : 'badge-red' }}">
                                {{ $passage->statut === 'autorise' ? '✓ Autorisé' : '✗ Refusé' }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-6 py-8 text-center text-sm text-gray-400">
                            Aucun passage aujourd'hui
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Dernier passage reconnu --}}
        <div class="space-y-5">
            @if($dernierAcces)
            <div class="bg-blue-600 rounded-xl p-5 text-white">
                <p class="text-sm font-semibold mb-1">Dernier passage reconnu</p>
                <p class="text-xl font-bold">
                    {{ $dernierAcces->personne ? $dernierAcces->personne->prenom.' '.$dernierAcces->personne->nom : 'Inconnu' }}
                </p>
                <p class="text-blue-200 text-sm">
                    {{ $dernierAcces->personne?->classe ?? '—' }} — {{ $dernierAcces->created_at->format('H:i') }}
                </p>
                <div class="mt-3 pt-3 border-t border-blue-500">
                    <span class="text-xs {{ $dernierAcces->statut === 'autorise' ? 'bg-green-400 text-green-900' : 'bg-red-400 text-red-900' }} font-semibold px-2 py-1 rounded-full">
                        {{ $dernierAcces->statut === 'autorise' ? '✓ Accès autorisé' : '✗ Accès refusé' }}
                    </span>
                </div>
            </div>
            @endif

            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <h2 class="font-semibold text-gray-900 text-sm mb-3">Notifications récentes</h2>
                @forelse($notifications as $notification)
                <div class="flex items-start gap-3 py-2 border-b border-gray-50 last:border-0">
                    <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center text-blue-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V4a2 2 0 10-4 0v1.341A6.002 6.002 0 006 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-900">{{ $notification->data['message'] ?? 'Tentative d’accès' }}</p>
                        <p class="text-xs text-gray-400 mono">{{ $notification->created_at->format('H:i:s') }}</p>
                    </div>
                </div>
                @empty
                <p class="text-sm text-gray-400">Aucune notification</p>
                @endforelse
            </div>

            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <h2 class="font-semibold text-gray-900 text-sm mb-3">Alertes inconnus</h2>
                @forelse($dernierInconnus as $inconnu)
                <div class="flex items-center gap-3 py-2 border-b border-gray-50 last:border-0">
                    <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center text-gray-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-900">Inconnu #{{ $inconnu->id }}</p>
                        <p class="text-xs text-gray-400 mono">{{ $inconnu->created_at->format('H:i:s') }}</p>
                    </div>
                    <span class="status-badge badge-red">✗ Refusé</span>
                </div>
                @empty
                <p class="text-sm text-gray-400">Aucune alerte aujourd'hui</p>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection