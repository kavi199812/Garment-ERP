<x-app-layout title="AI Assistant Settings">
    <div class="mx-auto max-w-3xl space-y-6"
         x-data="aiSettingsApp({
             enabled: @js((bool) old('ai_enabled', $aiEnabled)),
             modelPreset: @js(old('anthropic_model_preset', $isCustomModel ? 'custom' : $currentModel)),
             testUrl: @js(route('settings.ai-assistant.test')),
             csrfToken: @js(csrf_token()),
         })">

        {{-- Page Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900">AI Assistant Settings</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    Configure Anthropic Claude API credentials, model selection, and rate limits. API keys are stored encrypted in the database.
                </p>
            </div>
            @if ($aiEnabled && ($hasDbKey || $hasEnvFallback))
                @can('ai_assistant.use')
                    <a href="{{ route('ai-assistant.index') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-brand-200 bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100">
                        <x-icon name="sparkles" class="h-4 w-4" />
                        <span>Open AI Assistant</span>
                    </a>
                @endcan
            @endif
        </div>

        {{-- Settings Card --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <form method="POST" action="{{ route('settings.ai-assistant.update') }}" class="divide-y divide-slate-200">
                @csrf
                @method('PUT')

                {{-- Enable Toggle --}}
                <div class="flex items-center justify-between gap-4 p-6">
                    <div>
                        <label for="ai_enabled" class="text-sm font-semibold text-slate-900">Enable AI Assistant</label>
                        <p class="mt-0.5 text-xs text-slate-500">
                            When turned off, the AI Assistant button is hidden from the top navbar and chat requests are paused.
                        </p>
                    </div>
                    <div class="flex items-center">
                        <input type="hidden" name="ai_enabled" value="0">
                        <button type="button"
                                role="switch"
                                :aria-checked="enabled.toString()"
                                @click="enabled = !enabled"
                                :class="enabled ? 'bg-brand-600' : 'bg-slate-200'"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            <span :class="enabled ? 'translate-x-5' : 'translate-x-0'"
                                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200"></span>
                        </button>
                        <input type="checkbox" id="ai_enabled" name="ai_enabled" value="1" x-model="enabled" @checked((bool) old('ai_enabled', $aiEnabled)) class="sr-only">
                    </div>
                </div>

                {{-- API Key (Encrypted) --}}
                <div class="space-y-3 p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="anthropic_api_key" class="text-sm font-semibold text-slate-900">Anthropic API Key</label>
                        @if ($hasDbKey)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Configured (Encrypted in DB)
                            </span>
                        @elseif ($hasEnvFallback)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-200">
                                <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                Configured (via .env fallback)
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-200">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                Not Set
                            </span>
                        @endif
                    </div>

                    <input type="password"
                           id="anthropic_api_key"
                           name="anthropic_api_key"
                           value=""
                           autocomplete="new-password"
                           placeholder="{{ $maskedPreview ? $maskedPreview . ' (leave blank to keep current key)' : 'sk-ant-api03-...' }}"
                           class="block w-full rounded-lg border border-slate-300 px-3.5 py-2 font-mono text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">

                    <p class="text-xs text-slate-500">
                        For security, the saved key is never displayed back in the browser. Leave this field blank to keep the existing key unchanged.
                    </p>

                    @error('anthropic_api_key')
                        <p class="text-xs text-rose-600">{{ $message }}</p>
                    @enderror

                    @if ($hasDbKey)
                        <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-rose-600">
                            <input type="checkbox" name="clear_api_key" value="1"
                                   class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            <span>Clear saved database API key on save</span>
                        </label>
                    @endif
                </div>

                {{-- Model Selection --}}
                <div class="space-y-3 p-6">
                    <div>
                        <label for="anthropic_model_preset" class="text-sm font-semibold text-slate-900">Claude Model</label>
                        <p class="mt-0.5 text-xs text-slate-500">Choose a preset Anthropic model or enter a custom model identifier.</p>
                    </div>

                    <select id="anthropic_model_preset"
                            name="anthropic_model_preset"
                            x-model="modelPreset"
                            data-no-select2
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                        @foreach ($presetModels as $id => $label)
                            <option value="{{ $id }}">{{ $label }} ({{ $id }})</option>
                        @endforeach
                        <option value="custom">Custom Model ID...</option>
                    </select>

                    <div x-show="modelPreset === 'custom'" x-cloak class="pt-1">
                        <label for="anthropic_model_custom" class="mb-1 block text-xs font-medium text-slate-700">Custom Model ID</label>
                        <input type="text"
                               id="anthropic_model_custom"
                               name="anthropic_model_custom"
                               value="{{ old('anthropic_model_custom', $isCustomModel ? $currentModel : '') }}"
                               placeholder="e.g., claude-3-5-sonnet-20241022"
                               class="block w-full rounded-lg border border-slate-300 px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                        @error('anthropic_model_custom')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Rate Limit --}}
                <div class="space-y-2 p-6">
                    <label for="ai_rate_limit_per_minute" class="text-sm font-semibold text-slate-900">Max Messages Per Minute (Per User)</label>
                    <p class="text-xs text-slate-500">Prevents accidental API cost spikes. Recommended: 10–30 messages per minute.</p>
                    <div class="max-w-xs">
                        <input type="number"
                               id="ai_rate_limit_per_minute"
                               name="ai_rate_limit_per_minute"
                               min="1"
                               max="120"
                               required
                               value="{{ old('ai_rate_limit_per_minute', $rateLimitPerMinute) }}"
                               class="block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    </div>
                    @error('ai_rate_limit_per_minute')
                        <p class="text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Footer Actions + AJAX Test Connection --}}
                <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50/70 px-6 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button"
                                @click="testConnection()"
                                :disabled="testing"
                                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:opacity-60">
                            <span x-show="testing" x-cloak class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-brand-600 border-t-transparent"></span>
                            <x-icon x-show="!testing" name="sparkles" class="h-4 w-4 text-brand-600" />
                            <span x-text="testing ? 'Testing...' : 'Test Connection'">Test Connection</span>
                        </button>

                        <template x-if="testResult">
                            <span :class="testResult.ok
                                    ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                                    : 'bg-rose-50 text-rose-700 ring-rose-200'"
                                  class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
                                  x-text="testResult.message"></span>
                        </template>
                    </div>

                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">
                        Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        window.aiSettingsApp = function (config) {
            return {
                enabled: config.enabled,
                modelPreset: config.modelPreset,
                testing: false,
                testResult: null,

                async testConnection() {
                    this.testing = true;
                    this.testResult = null;

                    try {
                        const res = await fetch(config.testUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                        });
                        const data = await res.json();
                        this.testResult = {
                            ok: Boolean(res.ok && data.ok),
                            message: data.message || (res.ok ? 'Connection successful.' : 'Connection failed.'),
                        };
                    } catch (e) {
                        this.testResult = {
                            ok: false,
                            message: 'Network error while testing connection.',
                        };
                    } finally {
                        this.testing = false;
                    }
                },
            };
        }
    </script>
    @endpush
</x-app-layout>
