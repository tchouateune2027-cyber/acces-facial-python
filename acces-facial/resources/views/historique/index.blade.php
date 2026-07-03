@extends('layouts.app')

@section('title', 'Historique')
@section('page-title', 'Historique des accès')
@section('page-subtitle', $acces->total().' passages enregistrés')

@section('topbar-actions')
<form method="POST" action="{{ route('historique.destroyAll') }}"
    onsubmit="showToast('Suppression de l’historique en cours...'); return confirm('⚠️ Êtes-vous sûr ? Tout l\'historique sera supprimé définitivement.');"
    style="display: inline;">
    @csrf
    @method('DELETE')
    <button type="submit"
        class="border border-red-200 text-red-600 text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-2 hover:bg-red-50 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
        </svg>
        Supprimer tout
    </button>
</form>
<a href="{{ route('historique.export', ['date' => $date]) }}"
    onclick="showToast('Export du CSV en cours...')"
    class="border border-gray-200 text-gray-600 text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-2 hover:bg-gray-50 transition">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
    </svg>
    Exporter CSV
</a>
@endsection

@section('content')
<div class="px-8 py-6">

    {{-- FILTRES --}}
    <form method="GET" action="{{ route('historique.index') }}" class="flex items-center gap-3 mb-6">
        <input type="date" name="date" value="{{ $date }}"
            class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white" />

        <select name="statut" class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white text-gray-600">
            <option value="">Tous les statuts</option>
            <option value="autorise" {{ request('statut') === 'autorise' ? 'selected' : '' }}>Autorisé</option>
            <option value="refuse" {{ request('statut') === 'refuse'   ? 'selected' : '' }}>Refusé</option>
            <option value="inconnu" {{ request('statut') === 'inconnu'  ? 'selected' : '' }}>Inconnu</option>
        </select>

        <input type="text" name="search" value="{{ request('search') }}"
            placeholder="Rechercher par nom..."
            class="border border-gray-200 rounded-lg px-4 py-2 text-sm w-56 bg-white" />

        <button type="submit"
            class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition">
            Filtrer
        </button>
    </form>

    {{-- TABLE --}}
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-50 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900 text-sm">
                Passages du {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}
            </h2>
            <span class="text-xs text-gray-400">{{ $acces->total() }} entrées</span>
        </div>

        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Élève</th>
                    <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Heure</th>
                    <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Statut</th>
                    <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Confiance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($acces as $passage)
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="px-6 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="avatar text-xs">
                                {{ strtoupper(substr($passage->personne?->prenom ?? 'I', 0, 1)) }}{{ strtoupper(substr($passage->personne?->nom ?? 'N', 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ $passage->personne ? $passage->personne->prenom.' '.$passage->personne->nom : 'Inconnu' }}
                                </p>
                                <p class="text-xs text-gray-400">{{ $passage->personne?->classe ?? '—' }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-3.5 text-sm text-gray-600 mono">
                        {{ $passage->created_at->format('H:i:s') }}
                    </td>
                    <td class="px-6 py-3.5">
                        <span class="status-badge
              {{ $passage->statut === 'autorise' ? 'badge-green' : ($passage->statut === 'inconnu' ? 'badge-orange' : 'badge-red') }}">
                            {{ $passage->statut === 'autorise' ? '✓ Autorisé' : ($passage->statut === 'inconnu' ? '? Inconnu' : '✗ Refusé') }}
                        </span>
                    </td>
                    <td class="px-6 py-3.5 text-sm text-gray-500 mono">
                        {{ $passage->confiance ? number_format($passage->confiance * 100, 1).'%' : '—' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="px-6 py-10 text-center text-sm text-gray-400">
                        Aucun passage pour cette date.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($acces->hasPages())
        <div class="px-6 py-4 border-t border-gray-50">
            {{ $acces->withQueryString()->links() }}
        </div>
        @endif
    </div>

</div>
@endsection