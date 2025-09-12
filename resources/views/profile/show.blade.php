<x-app-layout>

        @if (session('ok'))
        <x-toast :message="session('ok')" />
        @endif
        @if (session('status') === 'profile-updated')
        <x-toast message="Profile updated." />
        @endif
        @if ($errors->any())
        <x-toast type="error" message="There was a problem saving your changes." />
        @endif

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">My Profile</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 space-y-8">

            {{-- Header card --}}
            <div class="bg-white shadow-sm rounded-2xl p-6">
                <div class="flex items-center gap-6">
                    @php
                        $avatar = $user->avatar_path
                            ? asset('storage/'.$user->avatar_path)
                            : 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=E5E7EB&color=111827';
                    @endphp
                    <img src="{{ $avatar }}" class="h-20 w-20 rounded-full object-cover ring-1 ring-gray-200" alt="avatar">

                    <div class="flex-1">
                        <div class="text-2xl font-semibold">{{ $user->name }}</div>
                        @if($user->bio)
                            <p class="mt-1 text-gray-600">{{ $user->bio }}</p>
                        @else
                            <p class="mt-1 text-gray-500 italic">Add a short bio so people know what you’re into.</p>
                        @endif

                        <a href="{{ route('profile.edit') }}"
                           class="inline-flex mt-3 px-4 py-2 rounded-2xl bg-violet-700 text-white hover:bg-violet-800">
                            Edit profile
                        </a>
                    </div>
                </div>
            </div>

            {{-- Grid cards --}}
            <div class="grid md:grid-cols-3 gap-6">

                {{-- My Groups --}}
                <x-card title="My Groups">
                    @forelse($groups as $g)
                        <a href="{{ route('groups.show', $g) }}"
                           class="block p-3 rounded-xl hover:bg-gray-50 transition">
                            <div class="flex items-center justify-between">
                                <div class="font-medium truncate">{{ $g->name }}</div>
                                @if(optional($g->pivot)->is_moderator)
                                <x-badge tone="info">Moderator</x-badge>

                                @endif
                            </div>
                        </a>
                    @empty
                        <x-empty-state
                            title="No groups yet"
                            desc="Join or create a group to get started."
                        />
                    @endforelse
                </x-card>
            
                {{-- My Contributions --}}
                <x-card title="My Contributions">
                    @forelse($contributions as $c)
                        <div class="p-3 rounded-xl hover:bg-gray-50 transition">
                            <div class="font-medium truncate">{{ $c->title ?? 'Untitled' }}</div>
                            <div class="text-xs text-gray-500 mt-0.5">{{ $c->created_at->diffForHumans() }}</div>
                        </div>
                    @empty
                        <x-empty-state
                            title="No contributions yet"
                            desc="Share your first helpful note."
                        />
                    @endforelse
                </x-card>
            
                {{-- My Tasks --}}
                <x-card title="My Tasks">
                    <div class="space-y-3">
                        <div class="text-sm text-gray-700">
                            You’ve completed
                            <span class="font-semibold">{{ $tasksDone }}</span>
                            of
                            <span class="font-semibold">{{ $tasksTotal }}</span>
                            tasks.
                        </div>
            
                        @if(Route::has('tasks.index') && $tasksTotal > 0)
                            <a href="{{ route('tasks.index') }}"
                               class="inline-flex px-3 py-2 rounded-xl border hover:bg-gray-50">
                                View tasks
                            </a>
                        @endif
            
                        @if($tasksTotal === 0)
                            <x-empty-state
                                title="No tasks assigned"
                                desc="Once you join groups with tasks, they’ll show up here."
                            />
                        @endif
                    </div>
                </x-card>
            
            </div>
            
        </div>
    </div>
</x-app-layout>
