@extends('layouts.app')

@section('title', 'Élèves')
@section('page-title', 'Gestion des élèves')
@section('page-subtitle', $eleves->total().' élèves enregistrés')

@section('topbar-actions')
<button onclick="document.getElementById('modal').style.display='flex'"
    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-2 transition">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
    </svg>
    Ajouter un élève
</button>
@endsection

@section('content')
<div class="px-8 py-6">

    {{-- MESSAGES --}}
    @if(session('success'))
    <div class="mb-4 bg-green-50 border border-green-200 text-green-800 text-sm rounded-lg px-4 py-3">
        ✓ {{ session('success') }}
    </div>
    @endif

    {{-- FILTRES --}}
    <form method="GET" action="{{ route('eleves.index') }}" class="flex items-center gap-3 mb-6">
        <input type="text" name="search" value="{{ request('search') }}"
            placeholder="Rechercher un élève..."
            class="border border-gray-200 rounded-lg px-4 py-2 text-sm w-64 bg-white" />
        <select name="classe" class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white text-gray-600">
            <option value="">Toutes les classes</option>
            @foreach($classes as $classe)
            <option value="{{ $classe }}" {{ request('classe') === $classe ? 'selected' : '' }}>
                {{ $classe }}
            </option>
            @endforeach
        </select>
        <button type="submit"
            class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition">
            Filtrer
        </button>
        @if(request()->hasAny(['search','classe']))
        <a href="{{ route('eleves.index') }}" class="text-sm text-gray-400 hover:text-gray-600">
            Réinitialiser
        </a>
        @endif
    </form>

    {{-- TABLE --}}
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Élève</th>
                    <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Classe</th>
                    <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Statut</th>
                    <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Ajouté le</th>
                    <th class="text-left px-6 py-3 text-xs text-gray-500 font-semibold uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($eleves as $eleve)
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="avatar text-xs">
                                {{ strtoupper(substr($eleve->prenom, 0, 1)) }}{{ strtoupper(substr($eleve->nom, 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $eleve->prenom }} {{ $eleve->nom }}</p>
                                <p class="text-xs text-gray-400">{{ $eleve->email ?? '—' }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600">{{ $eleve->classe ?? '—' }}</td>
                    <td class="px-6 py-4">
                        <span class="status-badge {{ $eleve->autorise ? 'badge-green' : 'badge-red' }}">
                            {{ $eleve->autorise ? '✓ Autorisé' : '✗ Bloqué' }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500 mono">{{ $eleve->created_at->format('d/m/Y') }}</td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <a href="{{ route('eleves.index', array_merge(request()->query(), ['edit' => $eleve->id])) }}"
                                class="text-xs text-blue-500 hover:text-blue-700 font-medium">
                                Modifier
                            </a>
                            <form method="POST" action="{{ route('eleves.toggle', $eleve) }}" class="inline"
                                onsubmit="showToast('Changement de statut en cours...'); return true;">
                                @csrf @method('PATCH')
                                <button type="submit"
                                    class="text-xs font-medium {{ $eleve->autorise ? 'text-orange-600 hover:text-orange-800' : 'text-green-600 hover:text-green-800' }}">
                                    {{ $eleve->autorise ? 'Bloquer' : 'Autoriser' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('eleves.destroy', $eleve) }}" class="inline"
                                onsubmit="showToast('Suppression de l’élève en cours...'); return confirm('Supprimer {{ $eleve->prenom }} {{ $eleve->nom }} ?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-500 hover:text-red-700 font-medium">
                                    Supprimer
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-400">
                        Aucun élève trouvé.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($eleves->hasPages())
        <div class="px-6 py-4 border-t border-gray-50">
            {{ $eleves->withQueryString()->links() }}
        </div>
        @endif
    </div>
</div>

{{-- MODAL AJOUT --}}
<div id="modal" style="display:none"
    class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-5">
    <div class="bg-white rounded-2xl w-full max-w-md">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900">Ajouter un élève</h2>
            <button onclick="document.getElementById('modal').style.display='none'"
                class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <form method="POST" action="{{ route('eleves.store') }}" enctype="multipart/form-data" onsubmit="showToast('Enregistrement de l’élève en cours...')">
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
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Matricule *</label>
                    <input type="text" name="matricule" value="{{ old('matricule') }}" required
                        class="w-full border {{ $errors->has('matricule') ? 'border-red-300' : 'border-gray-200' }} rounded-lg px-3 py-2.5 text-sm" />
                    @error('matricule')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                        class="w-full border {{ $errors->has('email') ? 'border-red-300' : 'border-gray-200' }} rounded-lg px-3 py-2.5 text-sm" />
                    @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Classe</label>
                    <input type="text" name="classe" placeholder="ex: Terminale A"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Photo du visage *</label>
                    <input type="file" name="photo" accept="image/jpeg,image/png"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Accès</label>
                    <div class="flex items-center gap-4">
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="radio" name="autorise" value="1" checked class="accent-blue-600" /> Autorisé
                        </label>
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="radio" name="autorise" value="0" class="accent-red-500" /> Bloqué
                        </label>
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('modal').style.display='none'"
                    class="text-sm text-gray-600 px-4 py-2">Annuler</button>
                <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                    Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL MODIFICATION --}}
@if($editingPersonne)
<div id="edit-modal" style="display:flex"
    class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-5">
    <div class="bg-white rounded-2xl w-full max-w-md">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900">Modifier un élève</h2>
            <a href="{{ route('eleves.index') }}"
                class="text-gray-400 hover:text-gray-600">✕</a>
        </div>
        <form method="POST" action="{{ route('eleves.update', $editingPersonne) }}" enctype="multipart/form-data" onsubmit="showToast('Modification de l’élève en cours...')">
            @csrf
            @method('PUT')
            <div class="px-6 py-5 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Prénom *</label>
                        <input type="text" name="prenom" value="{{ old('prenom', $editingPersonne->prenom) }}" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Nom *</label>
                        <input type="text" name="nom" value="{{ old('nom', $editingPersonne->nom) }}" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Matricule *</label>
                    <input type="text" name="matricule" value="{{ old('matricule', $editingPersonne->matricule) }}" required
                        class="w-full border {{ $errors->has('matricule') ? 'border-red-300' : 'border-gray-200' }} rounded-lg px-3 py-2.5 text-sm" />
                    @error('matricule')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email', $editingPersonne->email) }}"
                        class="w-full border {{ $errors->has('email') ? 'border-red-300' : 'border-gray-200' }} rounded-lg px-3 py-2.5 text-sm" />
                    @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Classe</label>
                    <input type="text" name="classe" value="{{ old('classe', $editingPersonne->classe) }}" placeholder="ex: Terminale A"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Nouvelle photo du visage</label>
                    <input type="file" name="photo" accept="image/jpeg,image/png"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" />
                    @if($editingPersonne->photo)
                    <div class="mt-2">
                        <img src="{{ asset('storage/' . $editingPersonne->photo) }}" alt="Photo actuelle"
                            class="h-20 w-20 rounded-lg object-cover border border-gray-100" />
                    </div>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1.5">Accès</label>
                    <div class="flex items-center gap-4">
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="radio" name="autorise" value="1" {{ old('autorise', $editingPersonne->autorise ? '1' : '0') == '1' ? 'checked' : '' }} class="accent-blue-600" /> Autorisé
                        </label>
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="radio" name="autorise" value="0" {{ old('autorise', $editingPersonne->autorise ? '1' : '0') == '0' ? 'checked' : '' }} class="accent-red-500" /> Bloqué
                        </label>
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-3">
                <a href="{{ route('eleves.index') }}"
                    class="text-sm text-gray-600 px-4 py-2">Annuler</a>
                <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                    Enregistrer les changements
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
    @if(session('success'))
    showToast(@json(session('success')));
    @endif

    @if(session('error'))
    showToast(@json(session('error')), 'error');
    @endif

    @if($errors -> any())
    showToast('Échec de l’action. Vérifiez les champs.', 'error');
    @endif
</script>
@endpush
@endsection
