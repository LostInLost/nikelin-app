<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <x-heroicon-o-bell class="h-5 w-5" />
                Notifikasi Terbaru
            </div>
        </x-slot>

        <div class="space-y-3">
            @forelse($notifications as $notification)
                @php
                    $data = $notification->data;
                    $iconColor = match($data['type'] ?? '') {
                        'new_approval' => 'text-warning-500',
                        'approved' => 'text-success-500',
                        'rejected' => 'text-danger-500',
                        default => 'text-gray-500'
                    };

                    $icon = match($data['type'] ?? '') {
                        'new_approval' => 'heroicon-o-exclamation-triangle',
                        'approved' => 'heroicon-o-check-circle',
                        'rejected' => 'heroicon-o-x-circle',
                        default => 'heroicon-o-bell'
                    };
                @endphp

                <div class="flex items-start gap-3 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer"
                     onclick="window.open('{{ $data['action_url'] ?? '#' }}', '_blank')">
                    <div class="flex-shrink-0">
                        @svg($icon, 'h-5 w-5 ' . $iconColor)
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                {{ $data['title'] ?? 'Notifikasi' }}
                            </h4>
                            <span class="text-xs text-gray-500 dark:text-gray-400 ml-2 flex-shrink-0">
                                {{ $notification->created_at->diffForHumans() }}
                            </span>
                        </div>

                        <p class="text-sm text-gray-600 dark:text-gray-300 mt-1 line-clamp-2">
                            {{ $data['body'] ?? '' }}
                        </p>

                        @if(!empty($data['notes']))
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">
                                Catatan: {{ Str::limit($data['notes'], 100) }}
                            </p>
                        @endif

                        <div class="flex items-center justify-between mt-2">
                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full
                                {{ match($data['type'] ?? '') {
                                    'new_approval' => 'bg-warning-100 text-warning-800 dark:bg-warning-900 dark:text-warning-200',
                                    'approved' => 'bg-success-100 text-success-800 dark:bg-success-900 dark:text-success-200',
                                    'rejected' => 'bg-danger-100 text-danger-800 dark:bg-danger-900 dark:text-danger-200',
                                    default => 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200'
                                } }}">
                                {{ match($data['type'] ?? '') {
                                    'new_approval' => 'Perlu Persetujuan',
                                    'approved' => 'Disetujui',
                                    'rejected' => 'Ditolak',
                                    default => 'Notifikasi'
                                } }}
                            </span>

                            <span class="text-xs text-gray-400 dark:text-gray-500">
                                ID: {{ Str::limit($notification->id, 8) }}
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-8">
                    @svg('heroicon-o-bell-slash', 'h-8 w-8 text-gray-400 mx-auto mb-3')
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada notifikasi baru
                    </p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-2">
                        Notifikasi akan muncul di sini ketika ada pembaruan
                    </p>
                </div>
            @endforelse

            @if($notifications->count() > 0)
                <div class="text-center pt-3 border-t border-gray-200 dark:border-gray-700">
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Notifikasi akan diperbarui otomatis setiap 30 detik
                    </p>
                </div>
            @endif
        </div>
    </x-filament::section>


</x-filament-widgets::widget>
