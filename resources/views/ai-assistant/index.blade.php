<x-app-layout title="AI Assistant">
    <div x-data="aiAssistantApp({
            conversations: @js($conversations),
            sendUrl: @js(route('ai-assistant.send')),
            showUrlTemplate: @js(route('ai-assistant.conversations.show', ['conversation' => '__ID__'])),
            destroyUrlTemplate: @js(route('ai-assistant.conversations.destroy', ['conversation' => '__ID__'])),
            csrfToken: @js(csrf_token()),
            userInitials: @js(auth()->user()->initials()),
        })"
         class="relative flex h-[calc(100vh-8.5rem)] min-h-[540px] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        {{-- Mobile backdrop when history sidebar is open --}}
        <div x-show="sidebarOpen" x-cloak x-transition.opacity
             @click="sidebarOpen = false"
             class="absolute inset-0 z-20 bg-slate-900/40 backdrop-blur-[1px] lg:hidden"></div>

        {{-- Left Panel: Conversation History Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="absolute inset-y-0 left-0 z-30 flex w-72 shrink-0 flex-col border-r border-slate-200 bg-slate-50/95 transition-transform duration-200 lg:static lg:bg-slate-50/70">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 p-3">
                <button type="button" @click="startNewChat()"
                        class="flex flex-1 items-center justify-center gap-2 rounded-lg bg-brand-600 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700">
                    <x-icon name="plus" class="h-4 w-4" />
                    <span>New Chat</span>
                </button>
                <button type="button" @click="sidebarOpen = false"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-200/70 hover:text-slate-600 lg:hidden"
                        aria-label="Close history">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <div class="px-3 pt-3 pb-1.5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Recent Conversations</p>
            </div>

            <div class="flex-1 space-y-1 overflow-y-auto px-2 pb-3">
                <template x-if="conversations.length === 0">
                    <div class="px-3 py-8 text-center text-xs text-slate-400">
                        No conversations yet.<br>Ask a question to start.
                    </div>
                </template>

                <template x-for="conv in conversations" :key="conv.id">
                    <div @click="selectConversation(conv.id)"
                         :class="activeConversationId === conv.id
                             ? 'bg-white text-brand-700 shadow-sm ring-1 ring-brand-200'
                             : 'text-slate-700 hover:bg-slate-200/60'"
                         class="group flex cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 transition">
                        <x-icon name="chat-bubble" class="h-4 w-4 shrink-0 text-slate-400" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-medium" x-text="conv.title"></p>
                            <p class="text-[10px] text-slate-400" x-text="conv.updated_at"></p>
                        </div>
                        <button type="button"
                                @click.stop="deleteConversation(conv.id)"
                                class="rounded p-1 text-slate-400 opacity-70 transition hover:bg-rose-50 hover:text-rose-600 group-hover:opacity-100"
                                title="Delete conversation">
                            <x-icon name="trash" class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </template>
            </div>

            <div class="border-t border-slate-200 px-3 py-2.5 text-[11px] text-slate-400">
                <div class="flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span>Live ERP Tools • RBAC Protected</span>
                </div>
            </div>
        </aside>

        {{-- Main Chat Area --}}
        <section class="flex min-w-0 flex-1 flex-col bg-white">
            {{-- Chat Header --}}
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 sm:px-6">
                <div class="flex min-w-0 items-center gap-2.5">
                    <button type="button" @click="sidebarOpen = !sidebarOpen"
                            class="rounded-lg border border-slate-200 p-1.5 text-slate-500 hover:bg-slate-50 lg:hidden"
                            aria-label="Toggle chat history">
                        <x-icon name="bars" class="h-4 w-4" />
                    </button>
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-brand-600 to-indigo-600 text-white shadow-sm">
                        <x-icon name="sparkles" class="h-4 w-4" />
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-semibold text-slate-900"
                            x-text="activeTitle || 'Garment ERP AI Assistant'"></h1>
                        <p class="text-[11px] text-slate-500">Ask in English or Sinhala about live factory data</p>
                    </div>
                </div>

                <button type="button" @click="startNewChat()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50 sm:hidden">
                    <x-icon name="plus" class="h-3.5 w-3.5" />
                    <span>New</span>
                </button>
            </div>

            {{-- Status Banner when AI Assistant is disabled or not configured --}}
            @if (! $aiEnabled || ! $aiConfigured)
                <div class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 sm:px-6">
                    <div class="mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-icon name="exclamation" class="h-4 w-4 shrink-0 text-amber-600" />
                            <span>
                                @if (! $aiEnabled)
                                    The AI Assistant is currently disabled by your administrator.
                                @else
                                    No Anthropic API key is configured yet. Please ask an administrator to configure it in Settings.
                                @endif
                            </span>
                        </div>
                        @can('settings.manage')
                            <a href="{{ route('settings.ai-assistant.edit') }}"
                               class="inline-flex items-center gap-1 rounded-md bg-amber-100 px-2.5 py-1 font-semibold text-amber-900 hover:bg-amber-200">
                                Configure Settings &rarr;
                            </a>
                        @endcan
                    </div>
                </div>
            @endif

            {{-- Messages Viewport --}}
            <div x-ref="messagesContainer" class="flex-1 overflow-y-auto px-4 py-5 sm:px-6">
                {{-- Loading existing conversation --}}
                <div x-show="loadingConversation" x-cloak class="flex h-full items-center justify-center">
                    <div class="flex items-center gap-2 text-sm text-slate-500">
                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-brand-600 border-t-transparent"></span>
                        <span>Loading conversation...</span>
                    </div>
                </div>

                {{-- Empty State Welcome Screen --}}
                <div x-show="!loadingConversation && messages.length === 0"
                     class="mx-auto flex h-full max-w-2xl flex-col items-center justify-center py-6 text-center">
                    <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-600 to-indigo-600 text-white shadow-md shadow-brand-500/20">
                        <x-icon name="sparkles" class="h-7 w-7" />
                    </div>
                    <h2 class="text-xl font-bold text-slate-900">How can I help with your factory today?</h2>
                    <p class="mt-1.5 max-w-md text-sm text-slate-500">
                        I can look up live sales, low-stock raw materials, finished goods, daily production, attendance, supplier/customer dues, and P&amp;L — based on your role permissions.
                    </p>

                    {{-- Quick Prompt Chips --}}
                    <div class="mt-6 flex flex-wrap justify-center gap-2">
                        <button type="button" @click="useQuickPrompt('Today\'s sales?')"
                                class="rounded-full border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-medium text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
                            Today's sales?
                        </button>
                        <button type="button" @click="useQuickPrompt('Low stock materials?')"
                                class="rounded-full border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-medium text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
                            Low stock materials?
                        </button>
                        <button type="button" @click="useQuickPrompt('Today\'s attendance?')"
                                class="rounded-full border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-medium text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
                            Today's attendance?
                        </button>
                        <button type="button" @click="useQuickPrompt('Supplier dues summary')"
                                class="rounded-full border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-medium text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
                            Supplier dues summary
                        </button>
                        @can('reports.profit_loss')
                            <button type="button" @click="useQuickPrompt('This month\'s profit and loss summary')"
                                    class="rounded-full border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-medium text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
                                This month's P&amp;L
                            </button>
                        @endcan
                    </div>
                </div>

                {{-- Message List --}}
                <div x-show="!loadingConversation && messages.length > 0" class="mx-auto max-w-3xl space-y-5">
                    <template x-for="(msg, idx) in messages" :key="msg.id || ('tmp-' + idx)">
                        <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                            <div :class="msg.role === 'user' ? 'flex-row-reverse' : 'flex-row'"
                                 class="flex max-w-[88%] items-start gap-2.5 sm:max-w-[80%]">

                                {{-- Avatar --}}
                                <template x-if="msg.role === 'user'">
                                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-600 text-[11px] font-semibold text-white"
                                          x-text="userInitials"></span>
                                </template>
                                <template x-if="msg.role !== 'user'">
                                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-600 to-indigo-600 text-white shadow-sm">
                                        <x-icon name="sparkles" class="h-3.5 w-3.5" />
                                    </span>
                                </template>

                                {{-- Bubble --}}
                                <div class="min-w-0">
                                    <div :class="msg.role === 'user'
                                            ? 'rounded-2xl rounded-tr-sm bg-brand-600 px-4 py-2.5 text-sm text-white shadow-sm'
                                            : 'rounded-2xl rounded-tl-sm border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm text-slate-800 shadow-sm'">
                                        <template x-if="msg.role === 'user'">
                                            <div class="whitespace-pre-wrap break-words leading-relaxed" x-text="msg.content"></div>
                                        </template>
                                        <template x-if="msg.role !== 'user'">
                                            <div class="ai-markdown space-y-2 break-words leading-relaxed"
                                                 x-html="renderMarkdown(msg.content)"></div>
                                        </template>
                                    </div>

                                    {{-- Timestamp & Tool badges --}}
                                    <div :class="msg.role === 'user' ? 'justify-end' : 'justify-start'"
                                         class="mt-1 flex flex-wrap items-center gap-1.5 px-1 text-[10px] text-slate-400">
                                        <span x-text="msg.time"></span>
                                        <template x-if="msg.tools_used && msg.tools_used.length > 0">
                                            <span class="inline-flex items-center gap-1 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-500"
                                                  x-text="'Tools: ' + msg.tools_used.join(', ')"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Animated Typing / Loading Indicator --}}
                    <div x-show="sending" x-cloak class="flex justify-start">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-600 to-indigo-600 text-white shadow-sm">
                                <x-icon name="sparkles" class="h-3.5 w-3.5" />
                            </span>
                            <div class="rounded-2xl rounded-tl-sm border border-slate-200 bg-slate-50 px-4 py-3 shadow-sm">
                                <div class="flex items-center gap-1.5">
                                    <span class="h-2 w-2 animate-bounce rounded-full bg-brand-500 [animation-delay:-0.3s]"></span>
                                    <span class="h-2 w-2 animate-bounce rounded-full bg-brand-500 [animation-delay:-0.15s]"></span>
                                    <span class="h-2 w-2 animate-bounce rounded-full bg-brand-500"></span>
                                    <span class="ml-1.5 text-xs text-slate-500">Checking factory data...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Error Banner --}}
            <div x-show="errorMessage" x-cloak
                 class="mx-4 mb-2 flex items-center justify-between gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs text-rose-700 sm:mx-6">
                <span x-text="errorMessage"></span>
                <button type="button" @click="errorMessage = ''" class="text-rose-500 hover:text-rose-700">
                    <x-icon name="x" class="h-4 w-4" />
                </button>
            </div>

            {{-- Bottom Input Bar --}}
            <div class="border-t border-slate-200 bg-white px-4 py-3 sm:px-6">
                <form @submit.prevent="sendMessage()" class="mx-auto flex max-w-3xl items-end gap-2">
                    <div class="relative flex-1">
                        <textarea x-ref="promptInput"
                                  x-model="draft"
                                  @input="autoResize($event.target)"
                                  @keydown.enter="handleEnter($event)"
                                  :disabled="sending || {{ (! $aiEnabled || ! $aiConfigured) ? 'true' : 'false' }}"
                                  rows="1"
                                  placeholder="{{ ! $aiEnabled ? 'AI Assistant is currently disabled...' : (! $aiConfigured ? 'Anthropic API key is not configured yet...' : 'Ask about sales, stock, production, attendance, dues... (Enter to send, Shift+Enter for new line)') }}"
                                  class="block max-h-36 w-full resize-none rounded-xl border border-slate-300 bg-slate-50/50 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 disabled:opacity-60"></textarea>
                    </div>
                    <button type="submit"
                            :disabled="sending || draft.trim().length === 0 || {{ (! $aiEnabled || ! $aiConfigured) ? 'true' : 'false' }}"
                            class="inline-flex h-10 shrink-0 items-center justify-center gap-1.5 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <x-icon name="paper-airplane" class="h-4 w-4" />
                        <span class="hidden sm:inline">Send</span>
                    </button>
                </form>
                <p class="mx-auto mt-1.5 max-w-3xl text-center text-[11px] text-slate-400">
                    Read-only assistant powered by Claude. Always verify critical financial figures in official reports.
                </p>
            </div>
        </section>
    </div>

    @push('scripts')
    <script>
        window.aiAssistantApp = function (config) {
            return {
                conversations: config.conversations || [],
                activeConversationId: null,
                activeTitle: '',
                messages: [],
                draft: '',
                sending: false,
                loadingConversation: false,
                sidebarOpen: false,
                errorMessage: '',
                userInitials: config.userInitials || 'U',

                startNewChat() {
                    this.activeConversationId = null;
                    this.activeTitle = '';
                    this.messages = [];
                    this.errorMessage = '';
                    this.sidebarOpen = false;
                    this.$nextTick(() => this.$refs.promptInput?.focus());
                },

                async selectConversation(id) {
                    if (this.sending) return;
                    this.errorMessage = '';
                    this.loadingConversation = true;
                    this.sidebarOpen = false;

                    try {
                        const url = config.showUrlTemplate.replace('__ID__', id);
                        const res = await fetch(url, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) {
                            throw new Error('Could not load conversation.');
                        }
                        const data = await res.json();
                        this.activeConversationId = data.conversation.id;
                        this.activeTitle = data.conversation.title;
                        this.messages = data.messages || [];
                        this.scrollToBottom();
                    } catch (e) {
                        this.errorMessage = e.message || 'Failed to load conversation.';
                    } finally {
                        this.loadingConversation = false;
                    }
                },

                async deleteConversation(id) {
                    if (!confirm('Delete this conversation and all its messages?')) return;

                    try {
                        const url = config.destroyUrlTemplate.replace('__ID__', id);
                        const res = await fetch(url, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                        });
                        if (!res.ok) throw new Error('Failed to delete conversation.');

                        this.conversations = this.conversations.filter(c => c.id !== id);
                        if (this.activeConversationId === id) {
                            this.startNewChat();
                        }
                    } catch (e) {
                        this.errorMessage = e.message || 'Failed to delete conversation.';
                    }
                },

                useQuickPrompt(text) {
                    this.draft = text;
                    this.sendMessage();
                },

                handleEnter(event) {
                    if (!event.shiftKey) {
                        event.preventDefault();
                        this.sendMessage();
                    }
                },

                autoResize(el) {
                    el.style.height = 'auto';
                    el.style.height = Math.min(el.scrollHeight, 144) + 'px';
                },

                async sendMessage() {
                    const text = this.draft.trim();
                    if (!text || this.sending) return;

                    this.errorMessage = '';
                    this.sending = true;
                    this.draft = '';
                    if (this.$refs.promptInput) {
                        this.$refs.promptInput.style.height = 'auto';
                    }

                    const nowTime = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false });
                    const tempId = 'temp-' + Date.now();
                    this.messages.push({
                        id: tempId,
                        role: 'user',
                        content: text,
                        time: nowTime,
                    });
                    this.scrollToBottom();

                    try {
                        const res = await fetch(config.sendUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                message: text,
                                conversation_id: this.activeConversationId,
                            }),
                        });

                        const data = await res.json();

                        if (!res.ok) {
                            this.errorMessage = data.message || 'Assistant request failed. Please try again.';
                            if (data.conversation_id && !this.activeConversationId) {
                                this.activeConversationId = data.conversation_id;
                            }
                            return;
                        }

                        // Replace optimistic user message with persisted one
                        const idx = this.messages.findIndex(m => m.id === tempId);
                        if (idx !== -1 && data.user_message) {
                            this.messages.splice(idx, 1, data.user_message);
                        }

                        if (data.assistant_message) {
                            this.messages.push(data.assistant_message);
                        }

                        if (data.conversation) {
                            this.activeConversationId = data.conversation.id;
                            this.activeTitle = data.conversation.title;

                            const existingIdx = this.conversations.findIndex(c => c.id === data.conversation.id);
                            if (existingIdx !== -1) {
                                this.conversations.splice(existingIdx, 1);
                            }
                            this.conversations.unshift(data.conversation);
                        }

                        this.scrollToBottom();
                    } catch (e) {
                        this.errorMessage = 'Network error while contacting AI Assistant.';
                    } finally {
                        this.sending = false;
                        this.$nextTick(() => this.$refs.promptInput?.focus());
                    }
                },

                scrollToBottom() {
                    this.$nextTick(() => {
                        const el = this.$refs.messagesContainer;
                        if (el) {
                            el.scrollTop = el.scrollHeight;
                        }
                    });
                },

                escapeHtml(str) {
                    return String(str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                },

                formatInline(text) {
                    return text
                        .replace(/`([^`]+)`/g, '<code class="rounded bg-slate-200/80 px-1 py-0.5 font-mono text-xs text-slate-800">$1</code>')
                        .replace(/\*\*([^*]+)\*\*/g, '<strong class="font-semibold text-slate-900">$1</strong>')
                        .replace(/\*([^*]+)\*/g, '<em>$1</em>');
                },

                renderMarkdown(raw) {
                    if (!raw) return '';
                    const lines = this.escapeHtml(raw).split(/\r?\n/);
                    const html = [];
                    let i = 0;

                    while (i < lines.length) {
                        const line = lines[i].trim();

                        if (!line) {
                            i++;
                            continue;
                        }

                        // Markdown Pipe Table
                        if (line.includes('|') && i + 1 < lines.length && /^\s*\|?[\s:-]+\|[\s|:-]*$/.test(lines[i + 1])) {
                            const parseRow = (row) => row.trim().replace(/^\|/, '').replace(/\|$/, '').split('|').map(c => this.formatInline(c.trim()));
                            const headers = parseRow(lines[i]);
                            i += 2; // skip header & separator
                            const rows = [];
                            while (i < lines.length && lines[i].includes('|') && lines[i].trim() !== '') {
                                rows.push(parseRow(lines[i]));
                                i++;
                            }
                            let tableHtml = '<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white"><table class="min-w-full divide-y divide-slate-200 text-xs"><thead class="bg-slate-100"><tr>';
                            headers.forEach(h => {
                                tableHtml += '<th class="px-3 py-1.5 text-left font-semibold text-slate-700">' + h + '</th>';
                            });
                            tableHtml += '</tr></thead><tbody class="divide-y divide-slate-100">';
                            rows.forEach(r => {
                                tableHtml += '<tr>';
                                r.forEach(c => {
                                    tableHtml += '<td class="px-3 py-1.5 text-slate-700">' + c + '</td>';
                                });
                                tableHtml += '</tr>';
                            });
                            tableHtml += '</tbody></table></div>';
                            html.push(tableHtml);
                            continue;
                        }

                        // Headings (###, ##, #)
                        const headingMatch = line.match(/^(#{1,3})\s+(.*)$/);
                        if (headingMatch) {
                            html.push('<p class="font-semibold text-slate-900">' + this.formatInline(headingMatch[2]) + '</p>');
                            i++;
                            continue;
                        }

                        // Unordered list (- or *)
                        if (/^[-*]\s+/.test(line)) {
                            const items = [];
                            while (i < lines.length && /^\s*[-*]\s+/.test(lines[i])) {
                                items.push('<li>' + this.formatInline(lines[i].trim().replace(/^[-*]\s+/, '')) + '</li>');
                                i++;
                            }
                            html.push('<ul class="list-disc space-y-1 pl-5">' + items.join('') + '</ul>');
                            continue;
                        }

                        // Ordered list (1. 2.)
                        if (/^\d+\.\s+/.test(line)) {
                            const items = [];
                            while (i < lines.length && /^\s*\d+\.\s+/.test(lines[i])) {
                                items.push('<li>' + this.formatInline(lines[i].trim().replace(/^\d+\.\s+/, '')) + '</li>');
                                i++;
                            }
                            html.push('<ol class="list-decimal space-y-1 pl-5">' + items.join('') + '</ol>');
                            continue;
                        }

                        // Regular paragraph
                        const paraLines = [];
                        while (
                            i < lines.length &&
                            lines[i].trim() !== '' &&
                            !/^(#{1,3})\s+/.test(lines[i].trim()) &&
                            !/^[-*]\s+/.test(lines[i].trim()) &&
                            !/^\d+\.\s+/.test(lines[i].trim()) &&
                            !(lines[i].includes('|') && i + 1 < lines.length && /^\s*\|?[\s:-]+\|[\s|:-]*$/.test(lines[i + 1]))
                        ) {
                            paraLines.push(this.formatInline(lines[i].trim()));
                            i++;
                        }
                        html.push('<p>' + paraLines.join('<br>') + '</p>');
                    }

                    return html.join('');
                },
            };
        }
    </script>
    @endpush
</x-app-layout>
