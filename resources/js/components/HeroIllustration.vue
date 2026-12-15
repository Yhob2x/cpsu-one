<template>
    <!-- Neutral campus scene drawn for CPSU ONE. Not official university artwork. -->
    <svg viewBox="0 0 240 150" aria-hidden="true" focusable="false">
        <circle cx="120" cy="96" r="92" class="fill-brand-soft" />
        <circle cx="178" cy="40" r="16" class="fill-gold" />
        <path
            d="M0 130 Q60 100 120 118 T240 112 V150 H0 Z"
            class="fill-primary"
            opacity=".25"
        />
        <path
            d="M0 138 Q70 116 130 130 T240 128 V150 H0 Z"
            class="fill-primary"
            opacity=".45"
        />
        <!-- building -->
        <g class="fill-primary">
            <path d="M68 70 L120 44 L172 70 Z" />
            <rect x="72" y="70" width="96" height="6" />
            <rect x="74" y="118" width="92" height="6" />
            <rect x="70" y="124" width="100" height="5" />
        </g>
        <g class="fill-background">
            <rect x="80" y="78" width="8" height="40" />
            <rect x="96" y="78" width="8" height="40" />
            <rect x="136" y="78" width="8" height="40" />
            <rect x="152" y="78" width="8" height="40" />
            <rect x="112" y="92" width="16" height="26" rx="8" />
        </g>
        <circle cx="120" cy="60" r="5" class="fill-gold" />
        <!-- flag -->
        <rect x="119" y="20" width="2" height="26" class="fill-primary" />
        <path d="M121 20 h16 l-4 5 l4 5 h-16 Z" class="fill-gold" />
        <!-- trees -->
        <g class="fill-primary" opacity=".8">
            <circle cx="40" cy="112" r="12" />
            <rect x="39" y="112" width="2" height="16" />
            <circle cx="202" cy="108" r="14" />
            <rect x="201" y="108" width="2" height="18" />
        </g>
    </svg>
</template>
