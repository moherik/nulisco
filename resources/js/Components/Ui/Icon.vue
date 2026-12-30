<script setup>
import { computed } from 'vue';
import {
    AlertTriangle,
    ArrowLeft,
    Ban,
    Bell,
    Bookmark,
    Check,
    ChevronRight,
    Ellipsis,
    Flag,
    Globe,
    Hash,
    Heart,
    Home,
    Image as ImageIcon,
    Lock,
    LogOut,
    Mail,
    MessageCircle,
    Pen,
    Plus,
    Quote,
    Repeat2,
    Search,
    Send,
    Settings,
    Share,
    Shield,
    Sparkles,
    SquarePen,
    Trash2,
    TrendingUp,
    User,
    Users,
    X,
} from '@lucide/vue';

const props = defineProps({
    name: { type: String, required: true },
    size: { type: [Number, String], default: 22 },
});

const icons = {
    home: Home,
    search: Search,
    bell: Bell,
    bookmark: Bookmark,
    user: User,
    plus: Plus,
    logout: LogOut,
    settings: Settings,
    shield: Shield,
    heart: Heart,
    message: MessageCircle,
    repeat: Repeat2,
    share: Share,
    check: Check,
    mail: Mail,
    lock: Lock,
    pen: Pen,
    sparkles: Sparkles,
    image: ImageIcon,
    trash: Trash2,
    x: X,
    send: Send,
    globe: Globe,
    edit: SquarePen,
    'arrow-left': ArrowLeft,
    more: Ellipsis,
    users: Users,
    quote: Quote,
    hash: Hash,
    trending: TrendingUp,
    'chevron-right': ChevronRight,
    flag: Flag,
    'alert-triangle': AlertTriangle,
    ban: Ban,
};

const icon = computed(() => icons[props.name] ?? null);
</script>

<template>
    <component :is="icon" v-if="icon" :size="size" aria-hidden="true" />
</template>
