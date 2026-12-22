<x-admin-layout>
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.2em] text-accent mb-2">Réseaux sociaux</p>
                <h1 class="text-2xl md:text-3xl font-black text-primary">Synchronisation Facebook</h1>
                <p class="text-sm text-muted-foreground mt-2">Les publications détectées sont proposées ici avant leur mise en ligne.</p>
            </div>
            <form method="POST" action="{{ route('admin.facebook-sync.run') }}">
                @csrf
                <button class="rounded-xl bg-[#0D2A52] px-5 py-3 text-sm font-bold text-white hover:bg-[#163d70]">Synchroniser maintenant</button>
            </form>
        </div>

        <div class="grid gap-4 md:grid-cols-3 mb-6">
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground">À valider</p>
                <p class="mt-2 text-3xl font-black text-primary">{{ $pendingCount }}</p>
            </div>
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Dernière vérification</p>
                <p class="mt-2 text-sm font-bold text-primary">{{ $lastSyncAt ? \Illuminate\Support\Carbon::parse($lastSyncAt)->format('d/m/Y à H:i') : 'Jamais' }}</p>
            </div>
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Connexion Facebook</p>
                <p class="mt-2 text-sm font-bold {{ $configured ? 'text-emerald-600' : 'text-red-600' }}">{{ $configured ? 'Identifiants configurés' : 'Configuration incomplète' }}</p>
            </div>
        </div>

        @if($lastError)
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $lastError }}</div>
        @endif
        @if(!$configured)
            <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Ajoute FACEBOOK_PAGE_ID et FACEBOOK_PAGE_ACCESS_TOKEN dans les variables d’environnement du serveur. Ne place jamais le jeton dans le code source.
            </div>
        @endif

        <div class="flex flex-wrap gap-2 mb-5">
            @foreach(['pending' => 'À valider', 'approved' => 'Validées', 'rejected' => 'Écartées', 'all' => 'Toutes'] as $key => $label)
                <a href="{{ route('admin.facebook-sync.index', ['status' => $key]) }}"
                   class="rounded-full px-4 py-2 text-xs font-bold {{ $status === $key ? 'bg-[#0D2A52] text-white' : 'bg-white text-primary border border-black/10' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="space-y-4">
            @forelse($posts as $post)
                <article class="rounded-2xl border border-black/5 bg-white p-5 md:p-6">
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span class="rounded-full bg-blue-50 px-3 py-1 text-[10px] font-black uppercase text-blue-700">{{ $post->suggested_type }}</span>
                                <span class="rounded-full px-3 py-1 text-[10px] font-black uppercase {{ $post->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($post->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">{{ $post->status }}</span>
                                <span class="text-xs text-muted-foreground">{{ $post->facebook_created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <h2 class="font-bold text-primary">{{ $post->title }}</h2>
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($post->message, 1600) }}</p>
                            @if($post->permalink_url)
                                <a class="inline-block mt-3 text-xs font-bold text-blue-700 underline" href="{{ $post->permalink_url }}" target="_blank" rel="noopener">Voir sur Facebook</a>
                            @endif
                        </div>
                    </div>

                    @if($post->status === 'pending')
                        <form method="POST" action="{{ route('admin.facebook-sync.approve', $post) }}" class="mt-5 grid gap-3 border-t border-black/5 pt-5 md:grid-cols-2">
                            @csrf
                            <label class="text-xs font-bold text-primary">Titre
                                <input name="title" value="{{ $post->title }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                            </label>
                            <label class="text-xs font-bold text-primary">Rubrique de destination
                                <select name="destination" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                    <option value="announcement" {{ $post->suggested_type === 'formation' ? 'selected' : '' }}>Actualités / Formation</option>
                                    <option value="event" {{ $post->suggested_type === 'event' ? 'selected' : '' }}>Événements</option>
                                    <option value="gallery" {{ $post->suggested_type === 'gallery' ? 'selected' : '' }}>Galerie</option>
                                </select>
                            </label>
                            <label class="text-xs font-bold text-primary md:col-span-2">Texte à publier
                                <textarea name="content" rows="4" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">{{ $post->message }}</textarea>
                            </label>
                            <label class="text-xs font-bold text-primary">Catégorie d’actualité
                                <select name="category" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                    @foreach(\App\Models\Announcement::PREDEFINED_CATEGORIES as $category)
                                        <option value="{{ $category }}" {{ $category === 'Formation' && $post->suggested_type === 'formation' ? 'selected' : '' }}>{{ $category }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-xs font-bold text-primary">Date de l’événement (obligatoire pour Événements)
                                <input type="date" name="event_date" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                            </label>
                            <div class="md:col-span-2 flex flex-wrap gap-2">
                                <button class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white">Valider et publier sur le site</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.facebook-sync.reject', $post) }}" class="mt-2">
                            @csrf
                            <button class="rounded-lg border border-red-200 px-4 py-2 text-xs font-bold text-red-700">Écarter cette publication</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">Aucune publication dans cette vue.</div>
            @endforelse
        </div>

        <div class="mt-6">{{ $posts->links() }}</div>
    </div>
</x-admin-layout>
