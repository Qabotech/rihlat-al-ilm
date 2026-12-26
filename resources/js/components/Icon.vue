<script setup>
// Inline SVG icons (no icon font/CDN). Directional icons (chevron, arrow)
// flip automatically in RTL via the `rtl:` Tailwind variant.
const props = defineProps({ name: { type: String, required: true }, size: { type: Number, default: 20 } });

const paths = {
    chevron: 'M9 6l6 6-6 6',
    arrow: 'M5 12h14M13 6l6 6-6 6',
    home: 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
    book: 'M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zM4 5v16M8 7h7',
    courses: 'M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5',
    award: 'M12 15a6 6 0 100-12 6 6 0 000 12zM8.5 14L7 22l5-3 5 3-1.5-8',
    wallet: 'M3 7h18v12H3zM3 7l2-3h12l2 3M16 13h2',
    user: 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
    logout: 'M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10',
    globe: 'M12 21a9 9 0 100-18 9 9 0 000 18zM3 12h18M12 3c2.5 3 2.5 15 0 18M12 3c-2.5 3-2.5 15 0 18',
    check: 'M5 12l5 5 9-11',
    clock: 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2',
    lock: 'M6 11h12v10H6zM8 11V7a4 4 0 018 0v4',
    download: 'M12 4v11M7 10l5 5 5-5M5 20h14',
    users: 'M9 11a4 4 0 100-8 4 4 0 000 8zM2 21a7 7 0 0114 0M17 11a3 3 0 100-6M22 21a6 6 0 00-5-6',
    chart: 'M4 20V10M10 20V4M16 20v-7M22 20H2',
    plus: 'M12 5v14M5 12h14',
    shield: 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z',
    menu: 'M4 7h16M4 12h16M4 17h16',
    x: 'M6 6l12 12M18 6L6 18',
    calendar: 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
    bell: 'M6 16V11a6 6 0 0112 0v5l2 2H4zM10 20a2 2 0 004 0',
    doc: 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7',
    trash: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13',
    edit: 'M4 20h4L19 9l-4-4L4 16zM14 6l4 4',
    link: 'M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1',
};
const directional = ['chevron', 'arrow'];
</script>

<template>
    <svg :width="props.size" :height="props.size" viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
         :class="directional.includes(props.name) ? 'rtl:-scale-x-100' : ''">
        <path :d="paths[props.name]" />
    </svg>
</template>
