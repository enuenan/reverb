<x-layouts.app :title="__('Dashboard')">
    {{-- <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <div class="grid auto-rows-min gap-4 md:grid-cols-3">
            <div
                class="relative aspect-video overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                <x-placeholder-pattern
                    class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
            </div>
            <div
                class="relative aspect-video overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                <x-placeholder-pattern
                    class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
            </div>
            <div
                class="relative aspect-video overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                <x-placeholder-pattern
                    class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
            </div>
        </div>
        <div
            class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
            <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
        </div>
    </div> --}}

    <button x-data="syncButton()" x-on:click="start()" :disabled="loading"
        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-lg transition duration-200 flex items-center disabled:opacity-50 disabled:cursor-not-allowed">
        <svg x-show="!loading" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
            </path>
        </svg>

        <svg x-show="loading" class="animate-spin w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" stroke-opacity="0.25"></circle>
            <path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="4" stroke-linecap="round"></path>
        </svg>

        <span x-text="loading ? 'Syncing...' : 'Start My Sync'" id="btnText"></span>
    </button>
    <script>
        function syncButton() {
            return {
                loading: false,
                async start() {
                    if (this.loading) return;
                    this.loading = true;

                    try {
                        const response = await fetch("{{ route('sync.start') }}", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "X-CSRF-TOKEN": "{{ csrf_token() }}"
                            },
                            body: JSON.stringify({})
                        });
                        console.log(response);

                        if (!response.ok) throw new Error("Sync failed");

                        const data = await response.json();
                        console.log("Sync started:", data);
                    } catch (error) {
                        console.error(error);
                        alert("Failed to start sync.");
                    } finally {
                        this.loading = false;
                    }
                }
            }
        }
    </script>


    <!-- Sync Status Display -->
    <div x-data="syncStatus({{ auth()->id() ?? 'null' }})" x-init="init()" class="mt-4 p-4 bg-gray-100 rounded shadow">
        <template x-if="status">
            <div>
                <p class="font-semibold">Status: <span x-text="status" class="capitalize"></span></p>
                <p class="text-sm text-gray-600" x-text="message"></p>
                <p class="text-xs text-gray-500 mt-1" x-text="'Last updated: ' + (timestamp || '')"></p>
            </div>
        </template>
        <template x-if="!status">
            <p class="text-gray-500">No active sync</p>
        </template>
    </div>

    <script>
        function syncStatus(userId) {
            console.log('Initializing sync status for user:', userId);

            return {
                status: null,
                message: null,
                init() {
                    if (!userId) {
                        console.log('No user ID provided');
                        return;
                    }

                    console.log('Setting up Echo listener for channel: sync.status.' + userId);

                    // Save reference to Alpine component
                    const self = this;

                    // Listen to private channel
                    Echo.private('sync.status.' + userId)
                        .listen('SyncEvent', (event) => {
                            console.log('Received sync event:', event);

                            // Update Alpine state
                            self.status = event.status;
                            self.message = event.message;

                            // Optional: Clear status after 5 seconds if finished
                            if (event.status === 'finished') {
                                setTimeout(() => {
                                    self.status = null;
                                    self.message = null;
                                }, 5000);
                            }
                        })
                        .error((error) => {
                            console.error('Echo error:', error);
                        });

                    console.log('Echo listener initialized');
                }
            }
        }
    </script>

</x-layouts.app>