<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { usePage } from '@inertiajs/vue3';
import {
    ArrowLeftIcon as ArrowLeft,
    ChatsIcon as Chats,
    CloseIcon as Close,
    ExternalLinkIcon as ExternalLink,
    EyeOffIcon as EyeOff,
    FaceHappyIcon as FaceHappy,
    FileIcon,
    ImageIcon,
    LinkIcon,
    MailIcon as Mail,
    MailOpenIcon as MailOpen,
    MenuDotsIcon as MenuDots,
    PaperclipIcon as Paperclip,
    PencilIcon as Pencil,
    TrashIcon as Trash,
    PaperPlaneIcon as PaperPlane,
    SearchIcon as Search,
    UsersThreeIcon as UsersThree,
} from 'dafyn/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    reactive,
    ref,
    watch,
} from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { getInitials } from '@/composables/useInitials';
import { toast } from 'vue-sonner';

type Chat = {
    id: string;
    title: string;
    group: boolean;
    /** Microsoft user id of the other person in a 1:1 chat (for the photo). */
    person: string | null;
    preview: string | null;
    /** The newest message is the employee's own. */
    mine: boolean;
    at: string | null;
    unread: boolean;
    /** Teams link for this chat, for calls and files. */
    url: string | null;
};
type Message = {
    id: string;
    from: string;
    person: string;
    mine: boolean;
    text: string;
    at: string;
    edited: boolean;
    files: { name: string; url: string }[];
    /** Ids of pictures pasted into the message (Graph hosted contents). */
    images: string[];
};
type Feed = {
    enabled: boolean;
    connected: boolean;
    chat: string | null;
    error: string | null;
    chats?: Chat[];
    messages?: Message[];
};

const props = withDefaults(
    defineProps<{
        /** panel: the floating window (one pane); page: the full /chat page (two panes from md). */
        variant?: 'panel' | 'page';
        /** Whether the user can see it now: polls faster and loads messages only then. */
        active?: boolean;
        initialChat?: string | null;
    }>(),
    { variant: 'panel', active: true, initialChat: null },
);
const emit = defineEmits<{ close: []; unread: [count: number] }>();

const page = usePage();
const panel = computed(() => props.variant === 'panel');
const enabled = computed(() => page.props.teams.enabled);
const connected = ref(page.props.teams.connected);
const chats = ref<Chat[]>([]);
const messages = ref<Message[]>([]);
const selected = ref<string | null>(props.initialChat);
const error = ref<string | null>(null);
const loaded = ref(false);
const loadingMessages = ref(false);

// A chat just started from the directory, kept for the header while Teams does not list it yet.
const started = ref<Chat | null>(null);
const current = computed(
    () =>
        chats.value.find((c) => c.id === selected.value) ??
        (started.value?.id === selected.value ? started.value : undefined),
);

// --- Server calls (JSON; Laravel reads the XSRF-TOKEN cookie as the CSRF token) ---
const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
const api = (url: string, init: RequestInit = {}) =>
    fetch(url, {
        credentials: 'same-origin',
        ...init,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrf(),
            ...init.headers,
        },
    });

let busy = false;
const load = async (parts: string, read = false) => {
    if (busy && !read) return;
    busy = true;
    try {
        const q = new URLSearchParams({ parts });
        if (selected.value) q.set('chat', selected.value);
        if (read) q.set('read', '1');
        const res = await api(appUrl(`/chat/feed?${q}`));
        if (!res.ok) return;
        const data: Feed = await res.json();
        connected.value = data.connected;
        error.value = data.error;
        if (data.chats) chats.value = data.chats;
        if (data.messages && data.chat === selected.value) {
            const grew = data.messages.length !== messages.value.length;
            messages.value = data.messages;
            if (grew) toBottom();
        }
    } catch {
        // Offline or the session ended: keep what is shown; the next poll tries again.
    } finally {
        busy = false;
        loaded.value = true;
    }
};

// Polling instead of Graph subscriptions: subscriptions for chats can be metered and need a public webhook.
// shortcut: up to 10 s delay for new messages; switch to change notifications only if CPSU accepts that cost.
let tick = 0;
let timer: number | undefined;
const poll = () => {
    if (!enabled.value || !connected.value || document.hidden) return;
    tick++;
    if (props.active && selected.value)
        load(tick % 3 === 0 ? 'chats,messages' : 'messages');
    else if (props.active ? tick % 3 === 0 : tick % 6 === 0) load('chats'); // 30 s open, 60 s closed (badge)
};
onMounted(() => {
    if (enabled.value && connected.value)
        load(
            selected.value ? 'chats,messages' : 'chats',
            !!selected.value && props.active,
        );
    timer = window.setInterval(poll, 10_000);
});
onBeforeUnmount(() => window.clearInterval(timer));

const open = (c: Chat) => {
    cancelEdit();
    selected.value = c.id;
    messages.value = [];
    loadingMessages.value = true;
    c.unread = false;
    if (!panel.value)
        history.replaceState(
            history.state,
            '',
            appUrl(`/chat?chat=${encodeURIComponent(c.id)}`),
        );
    load('messages', true).finally(() => (loadingMessages.value = false));
    nextTick(() => typeReady());
};
// With a mouse, put the cursor in the message box. Not on phones: focusing pops up the keyboard over the
// conversation (and iOS zooms the page), so there the employee taps the box when ready to type.
const typeReady = () => {
    if (window.matchMedia('(pointer: fine)').matches) box.value?.focus();
};
const back = () => {
    cancelEdit();
    selected.value = null;
    if (!panel.value) history.replaceState(history.state, '', appUrl('/chat'));
};

const disconnect = async () => {
    await api(appUrl('/chat/connect'), { method: 'DELETE' });
    connected.value = false;
    chats.value = [];
    selected.value = null;
};

// --- Chat menu (⋯), like Teams. Shown at once; undone if Teams refuses. ---
const chatAction = async (c: Chat, action: 'read' | 'unread' | 'hide') => {
    const before = { unread: c.unread, list: chats.value };
    error.value = null;
    if (action === 'hide')
        chats.value = chats.value.filter((x) => x.id !== c.id);
    else c.unread = action === 'unread';
    // An open chat counts as read, and a hidden one is gone: leave it.
    if (action !== 'read' && selected.value === c.id) back();
    try {
        const res = await api(
            appUrl(`/chat/${encodeURIComponent(c.id)}/action`),
            {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action }),
            },
        );
        if (!res.ok) throw new Error();
    } catch {
        c.unread = before.unread;
        chats.value = before.list;
        error.value = 'Teams could not be reached. Try again.';
    }
};
const copyLink = async (url: string) => {
    try {
        await navigator.clipboard.writeText(url);
        toast.success('Link copied');
    } catch {
        toast.error('The link could not be copied.');
    }
};

// --- Unread ---
const isUnread = (c: Chat) => c.unread && c.id !== selected.value;
const unreadCount = computed(() => chats.value.filter(isUnread).length);
watch(unreadCount, (n) => emit('unread', n), { immediate: true });

// The floating panel lists the 5 most recent chats until "See all messages"; search still finds any chat.
const RECENT = 5;
const search = ref('');
const showAll = ref(false);
const unreadOnly = ref(false);
const shown = computed(() => {
    const q = search.value.trim().toLowerCase();
    const list = unreadOnly.value ? chats.value.filter(isUnread) : chats.value;
    if (q) return list.filter((c) => c.title.toLowerCase().includes(q));
    if (unreadOnly.value) return list;
    return panel.value && !showAll.value
        ? chats.value.slice(0, RECENT)
        : chats.value;
});

// --- CPSU directory: searching also finds personnel with no chat yet; picking one opens (or creates) the 1:1 chat ---
type Person = { id: string; name: string; email: string | null };
const people = ref<Person[]>([]);
const searchingPeople = ref(false);
let peopleTimer: number | undefined;
let peopleQuery = '';
watch(search, (value) => {
    const q = value.trim();
    window.clearTimeout(peopleTimer);
    peopleQuery = q;
    if (q.length < 2) {
        people.value = [];
        searchingPeople.value = false;
        return;
    }
    searchingPeople.value = true;
    peopleTimer = window.setTimeout(async () => {
        try {
            const res = await api(
                appUrl(`/chat/people?${new URLSearchParams({ q })}`),
            );
            const data = await res.json().catch(() => ({}));
            if (q === peopleQuery) people.value = data.people ?? [];
        } catch {
            if (q === peopleQuery) people.value = [];
        } finally {
            if (q === peopleQuery) searchingPeople.value = false;
        }
    }, 300);
});
// People who already have a 1:1 chat in the results are not listed twice.
const newPeople = computed(() => {
    const inList = new Set(shown.value.map((c) => c.person));
    return people.value.filter((p) => !inList.has(p.id));
});
const starting = ref<string | null>(null);
const startWith = async (p: Person) => {
    starting.value = p.id;
    error.value = null;
    try {
        const res = await api(appUrl('/chat/start'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ person: p.id }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.chat) {
            error.value =
                data.message ?? 'The chat could not be opened. Try again.';
            return;
        }
        let chat = chats.value.find((c) => c.id === data.chat);
        if (!chat) {
            // A new chat has no messages, so Teams may not list it yet: show it until it does.
            chat = started.value = {
                id: data.chat,
                title: p.name,
                group: false,
                person: p.id,
                preview: null,
                mine: false,
                at: null,
                unread: false,
                url: null,
            };
            chats.value.unshift(chat);
        }
        search.value = '';
        open(chat);
    } catch {
        error.value = 'The chat could not be opened. Check your connection.';
    } finally {
        starting.value = null;
    }
};

// --- Profile photos: served by CPSU ONE (/chat/photo/{id}); initials show until one loads, or when there is none ---
const noPhoto = reactive(new Set<string>());
const photoUrl = (id: string | null) =>
    id && !noPhoto.has(id) ? appUrl(`/chat/photo/${id}`) : null;

// --- Pasted pictures: loaded through CPSU ONE (/chat/image); one that fails shows "open in Teams" instead ---
const imageUrl = (messageId: string, content: string) =>
    appUrl(
        `/chat/image?${new URLSearchParams({ chat: selected.value ?? '', message: messageId, content })}`,
    );
const brokenImages = reactive(new Set<string>());
// The picture open in the in-app viewer.
const viewing = ref<{ src: string; alt: string } | null>(null);
// A picture that loads at the bottom pushes the thread up: follow it, unless the reader scrolled up.
const onImageLoad = (e: Event) => {
    const t = thread.value;
    const h = (e.target as HTMLImageElement).offsetHeight;
    if (t && t.scrollHeight - t.scrollTop - t.clientHeight < h + 80) toBottom();
};

// --- Composer ---
// Same limits as the server (TeamsChatController::send), checked here so nothing large is uploaded in vain.
const MAX_FILES = 3;
const MAX_BYTES = 10 * 1024 * 1024;
const text = ref('');
const files = ref<File[]>([]);
const sending = ref(false);
const sendError = ref<string | null>(null);
const box = ref<HTMLTextAreaElement | null>(null);
const picker = ref<HTMLInputElement | null>(null);
const dragging = ref(false);
const canSend = computed(
    () => !sending.value && (!!text.value.trim() || files.value.length > 0),
);

const grow = () => {
    if (!box.value) return;
    box.value.style.height = 'auto';
    box.value.style.height = `${Math.min(box.value.scrollHeight, 160)}px`;
};
const addFiles = (list: FileList | File[] | null | undefined) => {
    if (editing.value) return; // an edit changes the text only
    sendError.value = null;
    for (const f of Array.from(list ?? [])) {
        if (files.value.length >= MAX_FILES) {
            sendError.value = `Attach up to ${MAX_FILES} files at a time.`;
            break;
        }
        if (f.size > MAX_BYTES) {
            sendError.value = `${f.name} is larger than 10 MB.`;
            continue;
        }
        files.value.push(f);
    }
    if (picker.value) picker.value.value = '';
    typeReady();
};
// Pasting a screenshot attaches it, like Teams.
const onPaste = (e: ClipboardEvent) => {
    if (e.clipboardData?.files.length) {
        e.preventDefault();
        addFiles(e.clipboardData.files);
    }
};
const onDrop = (e: DragEvent) => {
    dragging.value = false;
    addFiles(e.dataTransfer?.files);
};
const size = (bytes: number) =>
    bytes < 1024 * 1024
        ? `${Math.max(1, Math.round(bytes / 1024))} KB`
        : `${(bytes / 1024 / 1024).toFixed(1)} MB`;

const EMOJIS = [
    '😀',
    '😂',
    '😊',
    '😍',
    '🥰',
    '😉',
    '🤔',
    '😅',
    '😢',
    '😮',
    '😡',
    '🙏',
    '👍',
    '👎',
    '👏',
    '🙌',
    '💪',
    '🎉',
    '❤️',
    '🔥',
    '✅',
    '👀',
    '☕',
    '🌞',
];
const insertEmoji = (emoji: string) => {
    const el = box.value;
    const at = el?.selectionStart ?? text.value.length;
    text.value =
        text.value.slice(0, at) +
        emoji +
        text.value.slice(el?.selectionEnd ?? at);
    nextTick(() => {
        el?.focus();
        el?.setSelectionRange(at + emoji.length, at + emoji.length);
    });
};

// --- Edit and delete your own messages (Teams keeps files; messages with pasted pictures are edited in Teams) ---
const editing = ref<Message | null>(null);
const deleting = ref<Message | null>(null);
const deleteBusy = ref(false);
const canEdit = (m: Message) => m.mine && !!m.text && !m.images.length;

function cancelEdit() {
    if (!editing.value) return;
    editing.value = null;
    text.value = '';
    sendError.value = null;
    nextTick(grow);
}
const startEdit = (m: Message) => {
    editing.value = m;
    text.value = m.text;
    files.value = [];
    sendError.value = null;
    nextTick(() => {
        grow();
        box.value?.focus();
    });
};
const saveEdit = async () => {
    const m = editing.value;
    if (!m || !selected.value || !text.value.trim()) return;
    sending.value = true;
    sendError.value = null;
    try {
        const res = await api(
            appUrl(
                `/chat/${encodeURIComponent(selected.value)}/messages/${encodeURIComponent(m.id)}`,
            ),
            {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ text: text.value }),
            },
        );
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            sendError.value =
                data.errors?.text?.[0] ??
                data.message ??
                'Your message was not changed. Try again.';
            return;
        }
        m.text = text.value.trim();
        m.edited = true;
        editing.value = null;
        text.value = '';
        nextTick(grow);
        load('messages');
    } catch {
        sendError.value =
            'Your message was not changed. Check your connection.';
    } finally {
        sending.value = false;
    }
};
const deleteMessage = async () => {
    const m = deleting.value;
    if (!m || !selected.value) return;
    deleteBusy.value = true;
    try {
        const res = await api(
            appUrl(
                `/chat/${encodeURIComponent(selected.value)}/messages/${encodeURIComponent(m.id)}`,
            ),
            { method: 'DELETE' },
        );
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            error.value =
                data.message ?? 'Your message was not deleted. Try again.';
            return;
        }
        messages.value = messages.value.filter((x) => x.id !== m.id);
        if (editing.value?.id === m.id) cancelEdit();
        load('chats');
    } catch {
        error.value = 'Your message was not deleted. Check your connection.';
    } finally {
        deleteBusy.value = false;
        deleting.value = null;
    }
};

const send = async () => {
    if (editing.value) return saveEdit();
    if (!selected.value || !canSend.value) return;
    sending.value = true;
    sendError.value = null;
    const body = new FormData();
    body.append('text', text.value);
    files.value.forEach((f) => body.append('files[]', f));
    try {
        const res = await api(
            appUrl(`/chat/${encodeURIComponent(selected.value)}/messages`),
            { method: 'POST', body },
        );
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const firstError = Object.values(
                (data.errors ?? {}) as Record<string, string[]>,
            )[0]?.[0];
            sendError.value =
                firstError ??
                data.message ??
                'Your message was not sent. Try again.';
            return;
        }
        text.value = '';
        files.value = [];
        nextTick(grow);
        await load('chats,messages');
        toBottom();
    } catch {
        sendError.value = 'Your message was not sent. Check your connection.';
    } finally {
        sending.value = false;
    }
};
// Enter sends; Shift+Enter starts a new line (and IME composition is left alone).
const onKey = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && editing.value) {
        e.preventDefault();
        e.stopPropagation(); // Esc leaves editing, not the panel
        cancelEdit();
        return;
    }
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
        e.preventDefault();
        send();
    }
};

// --- Thread ---
const thread = ref<HTMLElement | null>(null);
const toBottom = () =>
    nextTick(() => thread.value?.scrollTo({ top: thread.value.scrollHeight }));
watch(
    () => props.active,
    (on) => {
        if (on && connected.value) {
            load(selected.value ? 'chats,messages' : 'chats');
            toBottom();
        }
    },
);

const sameDay = (a: Date, b: Date) => a.toDateString() === b.toDateString();
const yesterday = () => new Date(Date.now() - 86_400_000);
const clock = (d: Date) =>
    d.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
// Chat list: time today, "Yesterday", weekday this week, else the date.
const listTime = (at: string | null) => {
    if (!at) return '';
    const d = new Date(at);
    if (sameDay(d, new Date())) return clock(d);
    if (sameDay(d, yesterday())) return 'Yesterday';
    if (Date.now() - d.getTime() < 6 * 86_400_000)
        return d.toLocaleDateString(undefined, { weekday: 'short' });
    return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
};
const dayLabel = (d: Date) => {
    if (sameDay(d, new Date())) return 'Today';
    if (sameDay(d, yesterday())) return 'Yesterday';
    return d.toLocaleDateString(undefined, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
    });
};
// Messages with a day divider before each new day and the sender shown once per run.
const rows = computed(() =>
    messages.value.map((m, i) => {
        const prev = messages.value[i - 1];
        const next = messages.value[i + 1];
        const d = new Date(m.at);
        const newDay = !prev || !sameDay(new Date(prev.at), d);
        return {
            ...m,
            day: newDay ? dayLabel(d) : null,
            time: clock(d),
            first: newDay || prev.from !== m.from || prev.mine !== m.mine,
            last: !next || next.from !== m.from || next.mine !== m.mine,
        };
    }),
);

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';
const iconButton = `flex size-10 shrink-0 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground active:bg-muted ${focusRing}`;
// Two panes only on the full page from md; the panel is always one pane at a time.
const listClass = computed(() =>
    selected.value ? (panel.value ? 'hidden' : 'max-md:hidden') : '',
);
const paneBorder = computed(() =>
    panel.value ? 'border-border' : 'border-muted md:border-background',
);
const softBg = computed(() =>
    panel.value ? 'bg-muted' : 'bg-muted md:bg-background',
);
</script>

<template>
    <div
        class="flex h-full min-h-0 w-full flex-col bg-background"
        :class="{ 'md:bg-muted/60': !panel }"
    >
        <!-- Not set up / not connected -->
        <div v-if="!enabled || !connected" class="flex flex-1 flex-col">
            <div
                v-if="panel"
                class="flex items-center justify-between px-4 py-3"
            >
                <h2 class="text-lg font-semibold">Messages</h2>
                <button
                    type="button"
                    :class="iconButton"
                    aria-label="Close messages"
                    @click="emit('close')"
                >
                    <Close class="size-5" aria-hidden="true" />
                </button>
            </div>
            <div class="flex flex-1 items-center justify-center p-4">
                <EmptyState
                    v-if="!enabled"
                    :icon="Chats"
                    title="Messages is not set up yet"
                    description="The CPSU ONE administrators have not connected CPSU ONE to Microsoft 365 yet."
                    class="w-full"
                />
                <EmptyState
                    v-else
                    :icon="Chats"
                    title="Connect your Teams account"
                    description="Sign in once with your CPSU Microsoft 365 account. After that, your Teams chats open here without signing in again."
                    class="w-full"
                >
                    <Button as-child class="mt-2">
                        <a :href="appUrl('/chat/connect')"
                            >Connect Microsoft Teams</a
                        >
                    </Button>
                </EmptyState>
            </div>
        </div>

        <div v-else class="flex min-h-0 flex-1">
            <!-- Chat list -->
            <aside
                class="flex w-full min-w-0 flex-col"
                :class="[
                    listClass,
                    panel
                        ? ''
                        : 'md:w-80 md:shrink-0 md:border-r md:border-background',
                ]"
                aria-label="Chats"
            >
                <div class="flex flex-col gap-3 px-4 pt-4 pb-3">
                    <div class="flex items-center gap-1">
                        <h2
                            class="flex-1 text-lg font-semibold tracking-tight"
                            :class="{ 'max-md:text-2xl': !panel }"
                        >
                            Messages
                            <span
                                v-if="unreadCount"
                                class="ml-1 rounded-full bg-primary px-2 py-0.5 align-middle text-xs font-semibold text-primary-foreground"
                            >
                                {{ unreadCount }}
                                <span class="sr-only">unread</span>
                            </span>
                        </h2>
                        <template v-if="panel">
                            <button
                                type="button"
                                :class="iconButton"
                                aria-label="Close messages"
                                @click="emit('close')"
                            >
                                <Close class="size-5" aria-hidden="true" />
                            </button>
                        </template>
                    </div>
                    <label class="relative block">
                        <span class="sr-only">Search chats</span>
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search chats"
                            class="h-10 w-full rounded-full pr-4 pl-9 text-sm placeholder:text-muted-foreground"
                            :class="[
                                focusRing,
                                panel
                                    ? 'bg-muted'
                                    : 'bg-muted/60 md:bg-background',
                            ]"
                        />
                    </label>
                    <div
                        class="flex gap-2"
                        role="group"
                        aria-label="Filter chats"
                    >
                        <button
                            v-for="f in [
                                { label: 'All', on: false },
                                { label: 'Unread', on: true },
                            ]"
                            :key="f.label"
                            type="button"
                            class="min-h-8 rounded-full px-3 text-sm font-medium transition-colors"
                            :class="[
                                focusRing,
                                unreadOnly === f.on
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground hover:text-foreground',
                            ]"
                            :aria-pressed="unreadOnly === f.on"
                            @click="unreadOnly = f.on"
                        >
                            {{ f.label }}
                        </button>
                    </div>
                </div>

                <p
                    v-if="error"
                    role="alert"
                    class="mx-4 mb-2 rounded-xl bg-destructive/10 px-3 py-2 text-sm text-destructive"
                >
                    {{ error }}
                </p>

                <div
                    v-if="!loaded"
                    class="flex flex-1 items-center justify-center"
                >
                    <Spinner class="size-6 text-muted-foreground" />
                    <span class="sr-only">Loading chats</span>
                </div>
                <ul
                    v-else-if="
                        shown.length || newPeople.length || searchingPeople
                    "
                    class="min-h-0 flex-1 overflow-y-auto px-2 pb-2"
                >
                    <li v-for="c in shown" :key="c.id" class="group relative">
                        <button
                            type="button"
                            class="flex min-h-16 w-full items-center gap-3 rounded-2xl px-2 py-2.5 text-left transition-colors hover:bg-muted active:bg-muted pointer-coarse:pr-12"
                            :class="[
                                focusRing,
                                c.id === selected
                                    ? 'bg-brand-soft hover:bg-brand-soft'
                                    : '',
                            ]"
                            :aria-current="
                                c.id === selected ? 'true' : undefined
                            "
                            @click="open(c)"
                        >
                            <span
                                class="relative flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-soft text-sm font-semibold text-primary"
                                aria-hidden="true"
                            >
                                <UsersThree v-if="c.group" class="size-5" />
                                <template v-else>{{
                                    getInitials(c.title)
                                }}</template>
                                <img
                                    v-if="!c.group && photoUrl(c.person)"
                                    :src="photoUrl(c.person)!"
                                    alt=""
                                    loading="lazy"
                                    class="absolute inset-0 size-full object-cover"
                                    @error="noPhoto.add(c.person!)"
                                />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline gap-2">
                                    <span
                                        class="min-w-0 flex-1 truncate text-sm"
                                        :class="
                                            isUnread(c)
                                                ? 'font-semibold'
                                                : 'font-medium'
                                        "
                                        >{{ c.title }}</span
                                    >
                                    <!-- Mouse: the ⋯ button takes the time's place on hover, as in Teams. -->
                                    <span
                                        class="shrink-0 text-xs pointer-fine:group-focus-within:opacity-0 pointer-fine:group-hover:opacity-0"
                                        :class="
                                            isUnread(c)
                                                ? 'font-semibold text-primary'
                                                : 'text-muted-foreground'
                                        "
                                        >{{ listTime(c.at) }}</span
                                    >
                                </span>
                                <span class="mt-0.5 flex items-center gap-2">
                                    <span
                                        class="min-w-0 flex-1 truncate text-xs"
                                        :class="
                                            isUnread(c)
                                                ? 'font-medium text-foreground'
                                                : 'text-muted-foreground'
                                        "
                                    >
                                        <template v-if="c.preview"
                                            >{{ c.mine ? 'You: ' : ''
                                            }}{{ c.preview }}</template
                                        >
                                        <template v-else
                                            >No messages yet</template
                                        >
                                    </span>
                                    <span
                                        v-if="isUnread(c)"
                                        class="size-2.5 shrink-0 rounded-full bg-primary"
                                    >
                                        <span class="sr-only">Unread</span>
                                    </span>
                                </span>
                            </span>
                        </button>

                        <!-- Outside the row button (a button cannot hold another); always shown on touch screens. -->
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-2 flex size-9 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100 hover:bg-background hover:text-foreground data-[state=open]:bg-background data-[state=open]:opacity-100 pointer-coarse:size-10 pointer-coarse:opacity-100"
                                    :class="focusRing"
                                    :aria-label="`More options for ${c.title}`"
                                >
                                    <MenuDots
                                        class="size-5"
                                        aria-hidden="true"
                                    />
                                </button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-56">
                                <DropdownMenuItem v-if="c.url" as-child>
                                    <a
                                        :href="c.url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <ExternalLink aria-hidden="true" />
                                        Open in Teams
                                        <span class="sr-only"
                                            >(opens in a new tab)</span
                                        >
                                    </a>
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-if="c.unread"
                                    @select="chatAction(c, 'read')"
                                >
                                    <MailOpen aria-hidden="true" />
                                    Mark as read
                                </DropdownMenuItem>
                                <!-- Not when the last message is the employee's own: the list could not show it as unread. -->
                                <DropdownMenuItem
                                    v-else-if="c.preview && !c.mine"
                                    @select="chatAction(c, 'unread')"
                                >
                                    <Mail aria-hidden="true" />
                                    Mark as unread
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-if="c.url"
                                    @select="copyLink(c.url)"
                                >
                                    <LinkIcon aria-hidden="true" />
                                    Copy link
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    @select="chatAction(c, 'hide')"
                                >
                                    <EyeOff aria-hidden="true" />
                                    Hide
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </li>
                    <template v-if="search.trim().length >= 2">
                        <li
                            class="flex items-center gap-2 px-2 pt-3 pb-1 text-xs font-semibold text-muted-foreground"
                        >
                            People in CPSU
                            <Spinner v-if="searchingPeople" class="size-3.5" />
                        </li>
                        <li v-for="p in newPeople" :key="p.id">
                            <button
                                type="button"
                                class="flex min-h-16 w-full items-center gap-3 rounded-2xl px-2 py-2.5 text-left transition-colors hover:bg-muted active:bg-muted disabled:opacity-60"
                                :class="focusRing"
                                :disabled="starting !== null"
                                @click="startWith(p)"
                            >
                                <span
                                    class="relative flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-soft text-sm font-semibold text-primary"
                                    aria-hidden="true"
                                >
                                    {{ getInitials(p.name) }}
                                    <img
                                        v-if="photoUrl(p.id)"
                                        :src="photoUrl(p.id)!"
                                        alt=""
                                        loading="lazy"
                                        class="absolute inset-0 size-full object-cover"
                                        @error="noPhoto.add(p.id)"
                                    />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block truncate text-sm font-medium"
                                        >{{ p.name }}</span
                                    >
                                    <span
                                        class="block truncate text-xs text-muted-foreground"
                                        >{{ p.email ?? 'Start a chat' }}</span
                                    >
                                </span>
                                <Spinner
                                    v-if="starting === p.id"
                                    class="size-4 text-muted-foreground"
                                />
                            </button>
                        </li>
                        <li
                            v-if="!searchingPeople && !newPeople.length"
                            class="px-2 py-2 text-xs text-muted-foreground"
                        >
                            No one else in CPSU matches “{{ search.trim() }}”.
                        </li>
                    </template>
                    <li
                        v-if="
                            panel &&
                            !search.trim() &&
                            !unreadOnly &&
                            chats.length > RECENT
                        "
                        class="px-1 pt-1"
                    >
                        <button
                            type="button"
                            class="flex min-h-10 w-full items-center justify-center rounded-xl text-sm font-medium text-primary hover:bg-muted active:bg-muted"
                            :class="focusRing"
                            :aria-expanded="showAll"
                            @click="showAll = !showAll"
                        >
                            {{
                                showAll
                                    ? 'Show recent only'
                                    : 'See all messages'
                            }}
                        </button>
                    </li>
                </ul>
                <div v-else class="flex-1 px-4">
                    <EmptyState
                        :icon="search ? Search : Chats"
                        :title="
                            search
                                ? 'No matching chats'
                                : unreadOnly
                                  ? 'All caught up'
                                  : 'No chats yet'
                        "
                        :description="
                            search
                                ? `No chat name contains “${search}”.`
                                : unreadOnly
                                  ? 'You have no unread chats.'
                                  : 'Start a chat in Teams and it will appear here.'
                        "
                    />
                </div>

                <div
                    class="flex items-center justify-between gap-2 border-t px-4 py-1 text-xs text-muted-foreground"
                    :class="paneBorder"
                >
                    <span>Connected to Microsoft Teams</span>
                    <button
                        type="button"
                        class="min-h-10 rounded-md px-2 underline-offset-4 hover:text-foreground hover:underline active:text-foreground"
                        :class="focusRing"
                        @click="disconnect"
                    >
                        Disconnect
                    </button>
                </div>
            </aside>

            <!-- Conversation -->
            <section
                v-if="selected"
                class="flex min-h-0 min-w-0 flex-1 flex-col"
                :aria-label="current?.title ?? 'Chat'"
            >
                <header
                    class="flex items-center gap-2 border-b px-2 py-2"
                    :class="[paneBorder, panel ? '' : 'md:px-4 md:py-3']"
                >
                    <button
                        type="button"
                        :class="[iconButton, panel ? '' : 'md:hidden']"
                        aria-label="Back to chats"
                        @click="back"
                    >
                        <ArrowLeft class="size-5" aria-hidden="true" />
                    </button>
                    <span
                        class="relative flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-soft text-sm font-semibold text-primary"
                        aria-hidden="true"
                    >
                        <UsersThree v-if="current?.group" class="size-5" />
                        <template v-else>{{
                            getInitials(current?.title ?? '')
                        }}</template>
                        <img
                            v-if="
                                current &&
                                !current.group &&
                                photoUrl(current.person)
                            "
                            :src="photoUrl(current.person)!"
                            alt=""
                            class="absolute inset-0 size-full object-cover"
                            @error="noPhoto.add(current.person!)"
                        />
                    </span>
                    <h3 class="min-w-0 flex-1 truncate font-semibold">
                        {{ current?.title ?? 'Chat' }}
                    </h3>
                    <button
                        v-if="panel"
                        type="button"
                        :class="iconButton"
                        aria-label="Close messages"
                        @click="emit('close')"
                    >
                        <Close class="size-5" aria-hidden="true" />
                    </button>
                </header>

                <ol
                    ref="thread"
                    class="flex min-h-0 flex-1 flex-col overflow-x-hidden overflow-y-auto px-3 py-4"
                    :class="{ 'md:px-6': !panel }"
                    aria-live="polite"
                >
                    <li
                        v-if="loadingMessages && !messages.length"
                        class="m-auto"
                    >
                        <Spinner class="size-6 text-muted-foreground" />
                        <span class="sr-only">Loading messages</span>
                    </li>
                    <template v-for="m in rows" :key="m.id">
                        <li
                            v-if="m.day"
                            class="my-3 self-center rounded-full px-3 py-1 text-xs text-muted-foreground"
                            :class="softBg"
                        >
                            {{ m.day }}
                        </li>
                        <li
                            class="group/msg flex max-w-[85%] items-end gap-2"
                            :class="[
                                m.mine
                                    ? 'flex-row-reverse self-end'
                                    : 'self-start',
                                m.first ? 'mt-3' : 'mt-0.5',
                                panel ? '' : 'md:max-w-[65%]',
                            ]"
                        >
                            <!-- Sender photo at the end of each run (others only); a spacer keeps the run aligned. -->
                            <span
                                v-if="!m.mine"
                                class="relative mb-5 flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full text-2xs font-semibold"
                                :class="
                                    m.last ? 'bg-brand-soft text-primary' : ''
                                "
                                aria-hidden="true"
                            >
                                <template v-if="m.last">
                                    {{ getInitials(m.from) }}
                                    <img
                                        v-if="photoUrl(m.person)"
                                        :src="photoUrl(m.person)!"
                                        alt=""
                                        loading="lazy"
                                        class="absolute inset-0 size-full object-cover"
                                        @error="noPhoto.add(m.person)"
                                    />
                                </template>
                            </span>
                            <span
                                class="flex min-w-0 flex-col"
                                :class="m.mine ? 'items-end' : 'items-start'"
                            >
                                <span
                                    v-if="m.first && !m.mine && current?.group"
                                    class="mb-1 px-3 text-xs font-medium text-muted-foreground"
                                    >{{ m.from }}</span
                                >
                                <p
                                    v-if="m.text"
                                    class="max-w-full rounded-3xl px-4 py-2 text-sm leading-relaxed wrap-anywhere whitespace-pre-line"
                                    :class="[
                                        m.mine
                                            ? 'bg-primary text-primary-foreground'
                                            : softBg,
                                        m.mine && !m.last
                                            ? 'rounded-br-lg'
                                            : '',
                                        m.mine && !m.first
                                            ? 'rounded-tr-lg'
                                            : '',
                                        !m.mine && !m.last
                                            ? 'rounded-bl-lg'
                                            : '',
                                        !m.mine && !m.first
                                            ? 'rounded-tl-lg'
                                            : '',
                                    ]"
                                    :title="m.time"
                                >
                                    <span class="sr-only"
                                        >{{ m.mine ? 'You' : m.from }},
                                        {{ m.time }}:</span
                                    >
                                    {{ m.text }}
                                </p>
                                <a
                                    v-for="f in m.files"
                                    :key="f.url"
                                    :href="f.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="mt-1 flex max-w-full min-w-52 items-center gap-3 rounded-2xl border border-border bg-background px-3 py-2.5 text-left transition-colors hover:bg-muted active:bg-muted"
                                    :class="focusRing"
                                >
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-primary"
                                        aria-hidden="true"
                                    >
                                        <FileIcon class="size-5" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate text-sm font-medium"
                                            >{{ f.name }}</span
                                        >
                                        <span
                                            class="block text-xs text-muted-foreground"
                                            >Open file
                                            <span class="sr-only"
                                                >(opens in a new tab)</span
                                            ></span
                                        >
                                    </span>
                                    <ExternalLink
                                        class="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                </a>
                                <template v-for="img in m.images" :key="img">
                                    <button
                                        v-if="!brokenImages.has(img)"
                                        type="button"
                                        class="mt-1 block max-w-full cursor-zoom-in overflow-hidden rounded-2xl border border-border bg-muted"
                                        :class="focusRing"
                                        :aria-label="`View picture from ${m.mine ? 'you' : m.from}`"
                                        @click="
                                            viewing = {
                                                src: imageUrl(m.id, img),
                                                alt: `Picture from ${m.mine ? 'you' : m.from}`,
                                            }
                                        "
                                    >
                                        <img
                                            :src="imageUrl(m.id, img)"
                                            :alt="`Picture from ${m.mine ? 'you' : m.from}`"
                                            loading="lazy"
                                            class="block max-h-72 max-w-full object-contain"
                                            @load="onImageLoad"
                                            @error="brokenImages.add(img)"
                                        />
                                    </button>
                                    <span
                                        v-else
                                        class="mt-1 flex items-center gap-2 rounded-2xl border border-border bg-background px-3 py-2 text-sm text-muted-foreground"
                                    >
                                        <ImageIcon
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                        Picture (shown in the Teams app)
                                    </span>
                                </template>
                                <span
                                    v-if="m.last || m.edited"
                                    class="mt-1 px-3 text-2xs text-muted-foreground"
                                    >{{ m.last ? m.time : ''
                                    }}{{ m.last && m.edited ? ' · ' : ''
                                    }}{{ m.edited ? 'Edited' : '' }}</span
                                >
                            </span>

                            <!-- Your own messages: edit or delete (shown on hover/focus; always on touch screens). -->
                            <DropdownMenu v-if="m.mine">
                                <DropdownMenuTrigger as-child>
                                    <button
                                        type="button"
                                        class="mb-5 flex size-8 shrink-0 items-center justify-center self-center rounded-full text-muted-foreground opacity-0 transition-opacity group-focus-within/msg:opacity-100 group-hover/msg:opacity-100 hover:bg-muted hover:text-foreground data-[state=open]:bg-muted data-[state=open]:opacity-100 pointer-coarse:size-10 pointer-coarse:opacity-100"
                                        :class="focusRing"
                                        :aria-label="`Options for your message sent ${m.time}`"
                                    >
                                        <MenuDots
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-44">
                                    <DropdownMenuItem
                                        v-if="canEdit(m)"
                                        @select="startEdit(m)"
                                    >
                                        <Pencil aria-hidden="true" />
                                        Edit
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        variant="destructive"
                                        @select="deleting = m"
                                    >
                                        <Trash aria-hidden="true" />
                                        Delete
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </li>
                    </template>
                    <li
                        v-if="loaded && !loadingMessages && !messages.length"
                        class="m-auto text-sm text-muted-foreground"
                    >
                        No messages yet. Say hello.
                    </li>
                </ol>

                <!-- Composer, laid out like Teams: one box with the text, the attachments and the actions. -->
                <form
                    class="px-3 pt-2 pb-3"
                    :class="{ 'md:px-6 md:pb-5': !panel }"
                    @submit.prevent="send"
                    @dragover.prevent="dragging = true"
                    @dragleave="dragging = false"
                    @drop.prevent="onDrop"
                >
                    <div
                        class="rounded-xl border bg-background shadow-xs transition-colors focus-within:border-primary"
                        :class="
                            dragging
                                ? 'border-dashed border-primary bg-brand-soft'
                                : 'border-border'
                        "
                    >
                        <div
                            v-if="editing"
                            class="flex items-center gap-2 border-b border-border py-1.5 pr-1.5 pl-3 text-xs"
                        >
                            <Pencil
                                class="size-3.5 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1 truncate">
                                <span class="font-semibold text-primary"
                                    >Editing message</span
                                >
                                <span class="text-muted-foreground">
                                    · Enter to save, Esc to cancel</span
                                >
                            </span>
                            <button
                                type="button"
                                :class="[iconButton, 'size-8']"
                                aria-label="Cancel editing"
                                @click="cancelEdit"
                            >
                                <Close class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                        <ul
                            v-if="files.length"
                            class="flex flex-wrap gap-2 px-3 pt-3"
                            aria-label="Attached files"
                        >
                            <li
                                v-for="(f, i) in files"
                                :key="`${f.name}-${i}`"
                                class="flex max-w-full items-center gap-2 rounded-lg bg-muted py-1.5 pr-1 pl-2.5"
                            >
                                <FileIcon
                                    class="size-4 shrink-0 text-primary"
                                    aria-hidden="true"
                                />
                                <span class="max-w-40 truncate text-sm">{{
                                    f.name
                                }}</span>
                                <span
                                    class="shrink-0 text-xs text-muted-foreground"
                                    >{{ size(f.size) }}</span
                                >
                                <button
                                    type="button"
                                    class="flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-background hover:text-foreground active:bg-background"
                                    :class="focusRing"
                                    :aria-label="`Remove ${f.name}`"
                                    @click="files.splice(i, 1)"
                                >
                                    <Close class="size-4" aria-hidden="true" />
                                </button>
                            </li>
                        </ul>

                        <div class="flex items-end gap-0.5 py-1.5 pr-1.5 pl-3">
                            <label :for="`chat-text-${variant}`" class="sr-only"
                                >Message</label
                            >
                            <textarea
                                :id="`chat-text-${variant}`"
                                ref="box"
                                v-model="text"
                                rows="1"
                                maxlength="4000"
                                :placeholder="
                                    dragging
                                        ? 'Drop files to attach'
                                        : 'Type a message'
                                "
                                enterkeyhint="send"
                                class="max-h-40 min-h-10 min-w-0 flex-1 resize-none bg-transparent py-2.5 text-base leading-5 placeholder:text-muted-foreground focus:outline-none md:text-sm"
                                @input="grow"
                                @keydown="onKey"
                                @paste="onPaste"
                            />

                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <button
                                        type="button"
                                        :class="[
                                            iconButton,
                                            'rounded-lg max-sm:hidden',
                                        ]"
                                        aria-label="Emoji"
                                    >
                                        <FaceHappy
                                            class="size-5"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    side="top"
                                    class="grid w-auto grid-cols-6 gap-1 p-2"
                                >
                                    <button
                                        v-for="e in EMOJIS"
                                        :key="e"
                                        type="button"
                                        class="flex size-10 items-center justify-center rounded-md text-xl hover:bg-muted active:bg-muted"
                                        :class="focusRing"
                                        :aria-label="`Insert ${e}`"
                                        @click="insertEmoji(e)"
                                    >
                                        {{ e }}
                                    </button>
                                </DropdownMenuContent>
                            </DropdownMenu>

                            <input
                                ref="picker"
                                type="file"
                                multiple
                                class="sr-only"
                                tabindex="-1"
                                aria-hidden="true"
                                @change="
                                    addFiles(
                                        ($event.target as HTMLInputElement)
                                            .files,
                                    )
                                "
                            />
                            <button
                                type="button"
                                :class="[
                                    iconButton,
                                    'rounded-lg disabled:pointer-events-none disabled:opacity-40',
                                ]"
                                aria-label="Attach file"
                                :disabled="!!editing"
                                @click="picker?.click()"
                            >
                                <Paperclip class="size-5" aria-hidden="true" />
                            </button>

                            <span
                                class="mx-1 mb-2.5 h-5 w-px shrink-0 bg-border"
                                aria-hidden="true"
                            />
                            <button
                                type="submit"
                                class="flex size-10 shrink-0 items-center justify-center rounded-lg transition hover:bg-muted active:scale-95 disabled:text-muted-foreground disabled:hover:bg-transparent"
                                :class="[
                                    focusRing,
                                    canSend ? 'text-primary' : '',
                                ]"
                                :disabled="!canSend"
                                :aria-label="sending ? 'Sending' : 'Send'"
                            >
                                <Spinner v-if="sending" class="size-5" />
                                <PaperPlane
                                    v-else
                                    class="size-5"
                                    :variant="canSend ? 'solid' : 'line'"
                                    aria-hidden="true"
                                />
                            </button>
                        </div>
                    </div>
                    <p
                        v-if="sendError"
                        role="alert"
                        class="mt-1.5 px-1 text-xs text-destructive"
                    >
                        {{ sendError }}
                    </p>
                </form>
            </section>

            <div
                v-else-if="!panel"
                class="hidden flex-1 items-center justify-center p-6 md:flex"
            >
                <EmptyState
                    :icon="Chats"
                    title="Pick a chat"
                    description="Choose a chat on the left to read and reply."
                    class="bg-transparent"
                />
            </div>
        </div>

        <!-- In-app picture viewer -->
        <Dialog
            :open="viewing !== null"
            @update:open="(on: boolean) => !on && (viewing = null)"
        >
            <DialogContent
                :show-close-button="false"
                class="flex max-h-[95dvh] w-auto max-w-[95vw] items-center justify-center border-0 bg-transparent p-0 shadow-none sm:max-w-[95vw]"
            >
                <DialogTitle class="sr-only">{{ viewing?.alt }}</DialogTitle>
                <img
                    v-if="viewing"
                    :src="viewing.src"
                    :alt="viewing.alt"
                    class="max-h-[90dvh] max-w-[95vw] rounded-xl object-contain"
                />
                <DialogClose
                    class="absolute -top-2 -right-2 flex size-10 items-center justify-center rounded-full bg-background text-foreground shadow-md hover:bg-muted"
                    :class="focusRing"
                    aria-label="Close picture"
                >
                    <Close class="size-5" aria-hidden="true" />
                </DialogClose>
            </DialogContent>
        </Dialog>

        <!-- Delete one of your messages -->
        <Dialog
            :open="deleting !== null"
            @update:open="
                (o: boolean) => !o && !deleteBusy && (deleting = null)
            "
        >
            <DialogContent class="gap-4 sm:max-w-sm">
                <DialogHeader class="text-left">
                    <DialogTitle>Delete this message?</DialogTitle>
                    <DialogDescription>
                        It is deleted for everyone in the chat. Teams shows
                        “This message has been deleted”.
                    </DialogDescription>
                </DialogHeader>
                <p
                    v-if="deleting?.text"
                    class="line-clamp-3 rounded-xl bg-muted/60 px-3 py-2 text-sm whitespace-pre-line"
                >
                    {{ deleting.text }}
                </p>
                <DialogFooter class="flex-row justify-end gap-2">
                    <Button
                        variant="outline"
                        :disabled="deleteBusy"
                        @click="deleting = null"
                    >
                        Cancel
                    </Button>
                    <Button
                        variant="destructive"
                        :disabled="deleteBusy"
                        @click="deleteMessage"
                    >
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
