@extends('layouts.app')

@section('title', 'Visages inconnus')
@section('page-title', 'Visages inconnus')
@section('page-subtitle', $inconnus->total().' alertes enregistrées')

@section('content')
<div class="px-8 py-6">

    {{-- MESSAGE --}}
    @if(session('success'))
    <div class="mb-4 bg-green-50 border border-green-200 text-green-800 text-sm rounded-lg px-4 py-3">
        ✓ {{ session('success') }}
    </div>
    @endif

    {{-- ALERTE --}}
    @if($inconnus->total() > 0)
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6 flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-500 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <div>
            <p class="text-sm font-semibold text-amber-800">
                {{ $inconnus->total() }} visage(s) inconnu(s) détecté(s)
            </p>
            <p class="text-xs text-amber-600 mt-0.5">
                Ces personnes ont tenté d'accéder sans être enregistrées dans le système.
            </p>
        </div>
    </div>
    @else
    <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6 flex items-center gap-3">
        <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <p class="text-sm font-semibold text-green-800">Aucun visage inconnu détecté.</p>
    </div>
    @endif

    {{-- FILTRE DATE --}}
    <form method="GET" action="{{ route('inconnus.index') }}" class="flex items-center gap-3 mb-6">
        <input type="date" name="date" value="{{ request('date') }}"
            class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white" />
        <button type="submit"
            class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition">
            Filtrer
        </button>
        @if(request('date'))
        <a href="{{ route('inconnus.index') }}" class="text-sm text-gray-400 hover:text-gray-600">
            Tout afficher
        </a>
        @endif
    </form>

    {{-- BOUTON SUPPRIMER TOUT --}}
    @if($inconnus->count() > 0)
    <div class="mb-6">
        <form method="POST" action="{{ route('inconnus.destroyAll') }}"
            onsubmit="showToast('Suppression des visages inconnus en cours...'); return confirm('⚠️ Êtes-vous sûr ? Tous les visages inconnus seront supprimés définitivement.');"
            style="display: inline;">
            @csrf
            @method('DELETE')
            <button type="submit"
                class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                🗑️ Supprimer tout
            </button>
        </form>
    </div>
    @endif

    {{-- GRILLE --}}
    @if($inconnus->count() > 0)
    <div class="grid grid-cols-3 gap-5">
        @foreach($inconnus as $inconnu)
        <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">

            {{-- Photo --}}
            <div class="bg-gray-100 h-48 flex items-center justify-center relative">
                @if($inconnu->photo)
                <img src="{{ asset('storage/'.$inconnu->photo) }}"
                    alt="Visage inconnu"
                    class="w-full h-full object-cover" />
                @else
                <svg class="w-16 h-16 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                @endif
                <div class="absolute top-2 left-2">
                    <span class="text-xs bg-gray-900/60 text-white px-2 py-0.5 rounded mono">
                        #{{ $inconnu->id }}
                    </span>
                </div>
            </div>

            {{-- Infos --}}
            <div class="p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="status-badge badge-red">✗ Refusé</span>
                    <span class="text-xs text-gray-400 mono">{{ $inconnu->created_at->format('H:i:s') }}</span>
                </div>
                <p class="text-xs text-gray-500 mb-4">
                    {{ $inconnu->created_at->format('d/m/Y') }}
                </p>
                <div class="flex gap-2">
                    <button onclick="ouvrirModal({{ $inconnu->id }})"
                        class="flex-1 text-xs bg-blue-600 text-white py-2 rounded-lg font-medium hover:bg-blue-700 transition">
                        Enregistrer comme élève
                    </button>
                    <form method="POST" action="{{ route('inconnus.destroy', $inconnu) }}"
                        onsubmit="showToast('Suppression du visage inconnu en cours...'); return confirm('Supprimer cette photo ?')">
                        @csrf @method('DELETE')
                        <button type="submit"
                            class="text-xs border border-gray-200 text-gray-600 px-3 py-2 rounded-lg hover:bg-gray-50 transition">
                            ✕
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    @if($inconnus->hasPages())
    <div class="mt-6">{{ $inconnus->withQueryString()->links() }}</div>
    @endif

    @else
    <div class="text-center py-16 text-gray-400">
        <svg class="w-12 h-12 mx-auto mb-3 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <p class="text-sm">Aucune détection pour cette période.</p>
    </div>
    @endif

</div>

{{-- MODAL ENREGISTREMENT --}}
<div id="modal-enreg" style="display:none"
    class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-5">
    <div class="bg-white rounded-2xl w-full max-w-md">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900">Enregistrer comme élève</h2>
            <button onclick="document.getElementById('modal-enreg').style.display='none'"
                class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <form id="form-enreg" method="POST" action="" onsubmit="showToast('Enregistrement de l’élève en cours...')">
            @csrf
            <div class="px-6 py-5 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Prénom *</label>
                        <input type="text" name="prenom" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Nom *</label>
                        <input type="text" name="nom" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Classe</label>
                    <input type="text" name="classe" placeholder="ex: Terminale A"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" />
                </div>
            </div>
            <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-3">
                <button type="button"
                    onclick="document.getElementById('modal-enreg').style.display='none'"
                    class="text-sm text-gray-600 px-4 py-2">Annuler</button>
                <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                    Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function ouvrirModal(id) {
        document.getElementById('form-enreg').action = '/inconnus/' + id + '/enregistrer';
        document.getElementById('modal-enreg').style.display = 'flex';
    }
    @if(session('success'))
    showToast('{{ session('
        success ') }}');
    @endif

    @if(session('error'))
    showToast('{{ session('
        error ') }}', 'error');
    @endif
</script>
@endpush
@endsection