<div class="space-y-3">
    @forelse($revisions as $revision)
        <div class="rounded-lg border p-3">
            <p class="font-semibold">{{ $revision->created_at->format('d M Y H:i') }}</p>
            <p class="text-sm text-gray-500">Status: {{ $revision->snapshot['status'] ?? 'unknown' }} | Title: {{ $revision->snapshot['title'] ?? 'Untitled' }}</p>
            <form method="POST" action="{{ route('post-revisions.restore', $revision) }}" class="mt-2">
                @csrf
                <button class="text-sm font-semibold text-primary">Restore this revision</button>
            </form>
        </div>
    @empty
        <p>No revisions recorded yet.</p>
    @endforelse
</div>
