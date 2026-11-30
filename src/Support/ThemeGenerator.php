<?php

namespace MenaEhab\InertiaToolkit\Support;

class ThemeGenerator
{
    /**
     * Curated color theme presets using OKLCH hue & chroma values.
     *
     * @var array<string, array{label: string, hue: int|float, chroma: float}>
     */
    public const PRESETS = [
        'violet' => ['label' => 'Royal Violet (Purple)', 'hue' => 292, 'chroma' => 0.24],
        'emerald' => ['label' => 'Emerald Green', 'hue' => 160, 'chroma' => 0.18],
        'blue' => ['label' => 'Ocean Blue', 'hue' => 250, 'chroma' => 0.22],
        'amber' => ['label' => 'Warm Amber', 'hue' => 70, 'chroma' => 0.19],
        'rose' => ['label' => 'Modern Rose', 'hue' => 15, 'chroma' => 0.22],
        'slate' => ['label' => 'Minimal Slate (Neutral)', 'hue' => 240, 'chroma' => 0.02],
    ];

    public static function generate(string $preset = 'violet', string $mode = 'both'): string
    {
        $config = self::PRESETS[$preset] ?? self::PRESETS['violet'];
        $h = $config['hue'];
        $c = $config['chroma'];
        $softC = round(min($c, 0.03), 3);
        $midC = round(min($c * 0.25, 0.06), 3);

        $darkVariant = $mode === 'light' ? '' : "\n@custom-variant dark (&:is(.dark *));\n";

        $lightBlock = self::lightTokens($h, $c, $softC);
        $darkBlock = self::darkTokens($h, $c, $midC);

        $cssVariables = match ($mode) {
            'light' => ":root {\n{$lightBlock}\n}",
            'dark' => ":root {\n{$darkBlock}\n}",
            default => ":root {\n{$lightBlock}\n}\n\n.dark {\n{$darkBlock}\n}",
        };

        return <<<CSS
@import 'tailwindcss';

@import 'tw-animate-css';

@source '../views';
@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
{$darkVariant}
@theme {
    --font-sans:
        'Cairo', 'Instrument Sans', 'Segoe UI', Tahoma, Arial, ui-sans-serif, system-ui, sans-serif,
        'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol',
        'Noto Color Emoji';

    --radius-lg: var(--radius);
    --radius-md: calc(var(--radius) - 2px);
    --radius-sm: calc(var(--radius) - 4px);

    --color-background: var(--background);
    --color-foreground: var(--foreground);
    --color-card: var(--card);
    --color-card-foreground: var(--card-foreground);
    --color-popover: var(--popover);
    --color-popover-foreground: var(--popover-foreground);
    --color-primary: var(--primary);
    --color-primary-foreground: var(--primary-foreground);
    --color-secondary: var(--secondary);
    --color-secondary-foreground: var(--secondary-foreground);
    --color-muted: var(--muted);
    --color-muted-foreground: var(--muted-foreground);
    --color-accent: var(--accent);
    --color-accent-foreground: var(--accent-foreground);
    --color-destructive: var(--destructive);
    --color-destructive-foreground: var(--destructive-foreground);
    --color-border: var(--border);
    --color-input: var(--input);
    --color-ring: var(--ring);
    --color-chart-1: var(--chart-1);
    --color-chart-2: var(--chart-2);
    --color-chart-3: var(--chart-3);
    --color-chart-4: var(--chart-4);
    --color-chart-5: var(--chart-5);
    --color-sidebar: var(--sidebar);
    --color-sidebar-foreground: var(--sidebar-foreground);
    --color-sidebar-primary: var(--sidebar-primary);
    --color-sidebar-primary-foreground: var(--sidebar-primary-foreground);
    --color-sidebar-accent: var(--sidebar-accent);
    --color-sidebar-accent-foreground: var(--sidebar-accent-foreground);
    --color-sidebar-border: var(--sidebar-border);
    --color-sidebar-ring: var(--sidebar-ring);
}

{$cssVariables}

@layer base {
    * {
        @apply border-border outline-ring/50;
    }

    body {
        @apply bg-background text-foreground;
    }
}
CSS;
    }

    private static function lightTokens(int|float $h, float $c, float $softC): string
    {
        $accentC = round(min($c, 0.22), 3);

        return <<<TOKENS
    --background: oklch(0.99 0.005 {$h});
    --foreground: oklch(0.18 {$softC} {$h});
    --card: oklch(1 0 0);
    --card-foreground: oklch(0.18 {$softC} {$h});
    --popover: oklch(1 0 0);
    --popover-foreground: oklch(0.18 {$softC} {$h});
    --primary: oklch(0.48 {$c} {$h});
    --primary-foreground: oklch(0.99 0 0);
    --secondary: oklch(0.95 {$softC} {$h});
    --secondary-foreground: oklch(0.38 {$accentC} {$h});
    --muted: oklch(0.96 0.015 {$h});
    --muted-foreground: oklch(0.48 0.03 {$h});
    --accent: oklch(0.95 {$softC} {$h});
    --accent-foreground: oklch(0.38 {$accentC} {$h});
    --destructive: oklch(0.577 0.245 27.325);
    --destructive-foreground: oklch(0.99 0 0);
    --border: oklch(0.91 0.015 {$h});
    --input: oklch(0.91 0.015 {$h});
    --ring: oklch(0.55 {$c} {$h});
    --chart-1: oklch(0.48 {$c} {$h});
    --chart-2: oklch(0.60 {$accentC} {$h});
    --chart-3: oklch(0.72 0.14 {$h});
    --chart-4: oklch(0.38 {$accentC} {$h});
    --chart-5: oklch(0.82 0.09 {$h});
    --radius: 0.625rem;
    --sidebar: oklch(0.17 0.04 {$h});
    --sidebar-foreground: oklch(0.88 0.02 {$h});
    --sidebar-primary: oklch(0.52 {$c} {$h});
    --sidebar-primary-foreground: oklch(0.99 0 0);
    --sidebar-accent: oklch(0.24 0.05 {$h});
    --sidebar-accent-foreground: oklch(0.98 0.01 {$h});
    --sidebar-border: oklch(0.25 0.04 {$h});
    --sidebar-ring: oklch(0.52 {$c} {$h});
TOKENS;
    }

    private static function darkTokens(int|float $h, float $c, float $midC): string
    {
        $darkC = round(min($c, 0.23), 3);

        return <<<TOKENS
    --background: oklch(0.13 0.045 {$h});
    --foreground: oklch(0.985 0.01 {$h});
    --card: oklch(0.17 {$midC} {$h});
    --card-foreground: oklch(0.985 0.01 {$h});
    --popover: oklch(0.17 {$midC} {$h});
    --popover-foreground: oklch(0.985 0.01 {$h});
    --primary: oklch(0.58 {$darkC} {$h});
    --primary-foreground: oklch(0.99 0 0);
    --secondary: oklch(0.24 {$midC} {$h});
    --secondary-foreground: oklch(0.95 0.02 {$h});
    --muted: oklch(0.20 0.04 {$h});
    --muted-foreground: oklch(0.72 0.03 {$h});
    --accent: oklch(0.25 {$midC} {$h});
    --accent-foreground: oklch(0.95 0.02 {$h});
    --destructive: oklch(0.45 0.18 27.3);
    --destructive-foreground: oklch(0.98 0 0);
    --border: oklch(0.26 0.04 {$h});
    --input: oklch(0.26 0.04 {$h});
    --ring: oklch(0.58 {$darkC} {$h});
    --chart-1: oklch(0.58 {$darkC} {$h});
    --chart-2: oklch(0.68 0.18 {$h});
    --chart-3: oklch(0.76 0.14 {$h});
    --chart-4: oklch(0.48 {$darkC} {$h});
    --chart-5: oklch(0.84 0.09 {$h});
    --radius: 0.625rem;
    --sidebar: oklch(0.14 0.04 {$h});
    --sidebar-foreground: oklch(0.90 0.02 {$h});
    --sidebar-primary: oklch(0.58 {$darkC} {$h});
    --sidebar-primary-foreground: oklch(0.99 0 0);
    --sidebar-accent: oklch(0.22 {$midC} {$h});
    --sidebar-accent-foreground: oklch(0.98 0.01 {$h});
    --sidebar-border: oklch(0.24 0.04 {$h});
    --sidebar-ring: oklch(0.58 {$darkC} {$h});
TOKENS;
    }
}
