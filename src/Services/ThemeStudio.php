<?php

declare(strict_types=1);

/**
 * Catálogo do Estúdio White-Label: paletas, temas de fundo, estilos de card, fontes, bordas e layouts.
 */
final class ThemeStudio
{
    public static function colorPresets(): array
    {
        return [
            ['name' => 'Vermelho Neon',   'primary' => '#f0283c', 'secondary' => '#ff6b4a'],
            ['name' => 'Roxo Cyber',      'primary' => '#8b5cf6', 'secondary' => '#ec4899'],
            ['name' => 'Azul Royal',      'primary' => '#3b82f6', 'secondary' => '#06b6d4'],
            ['name' => 'Verde Emerald',   'primary' => '#10b981', 'secondary' => '#34d399'],
            ['name' => 'Dourado VIP',     'primary' => '#f59e0b', 'secondary' => '#fde047'],
            ['name' => 'Rosa Magenta',    'primary' => '#ec4899', 'secondary' => '#f43f5e'],
            ['name' => 'Ciano Elétrico',  'primary' => '#06b6d4', 'secondary' => '#3b82f6'],
            ['name' => 'Laranja Sunset',  'primary' => '#f97316', 'secondary' => '#ef4444'],
            ['name' => 'Lima Matrix',     'primary' => '#84cc16', 'secondary' => '#10b981'],
            ['name' => ' Índigo Astral',  'primary' => '#6366f1', 'secondary' => '#a855f7'],
        ];
    }

    public static function bgThemes(): array
    {
        return [
            'midnight' => [
                'label'   => 'Midnight Abyss (Preto Profundo)',
                'bg_main' => '#090a0f',
                'surface' => '#11131c',
            ],
            'obsidian' => [
                'label'   => 'Obsidian Navy (Azul Noturno)',
                'bg_main' => '#070d19',
                'surface' => '#0e172a',
            ],
            'carbon' => [
                'label'   => 'Carbon Matte (Grafite Neutro)',
                'bg_main' => '#101012',
                'surface' => '#18181b',
            ],
            'amethyst' => [
                'label'   => 'Amethyst Dark (Roxo Espacial)',
                'bg_main' => '#0d0717',
                'surface' => '#170f29',
            ],
            'emerald_dark' => [
                'label'   => 'Matrix Forest (Verde Escuro)',
                'bg_main' => '#05110e',
                'surface' => '#0b1d18',
            ],
        ];
    }

    public static function cardStyles(): array
    {
        return [
            'glass'   => 'Dark Glassmorphism (Vidro translúcido com blur)',
            'neon'    => 'Cyber Neon (Bordas iluminadas com glow da marca)',
            'minimal' => 'Minimal Matte (Superfície sólida estilo SaaS clean)',
            'aurora'  => 'Aurora Gradient ( Reflexo cromático duplo no topo)',
        ];
    }

    public static function fonts(): array
    {
        return [
            'Inter' => [
                'label' => 'Inter — Moderna & Equilibrada',
                'css'   => "'Inter', system-ui, -apple-system, sans-serif",
                'url'   => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap',
            ],
            'Plus Jakarta Sans' => [
                'label' => 'Plus Jakarta Sans — SaaS Elegante',
                'css'   => "'Plus Jakarta Sans', system-ui, sans-serif",
                'url'   => 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
            ],
            'Space Grotesk' => [
                'label' => 'Space Grotesk — Gamer & Tech',
                'css'   => "'Space Grotesk', system-ui, sans-serif",
                'url'   => 'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap',
            ],
            'Outfit' => [
                'label' => 'Outfit — Geométrica Futurista',
                'css'   => "'Outfit', system-ui, sans-serif",
                'url'   => 'https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap',
            ],
            'JetBrains Mono' => [
                'label' => 'JetBrains Mono — Cyber Terminal',
                'css'   => "'JetBrains Mono', monospace",
                'url'   => 'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&display=swap',
            ],
        ];
    }

    public static function borderRadii(): array
    {
        return [
            'sharp'   => ['label' => 'Sharp / Gamer (Cantos Retos)',        'lg' => '6px',  'md' => '4px'],
            'rounded' => ['label' => 'Rounded / Moderno (Padrão)',          'lg' => '18px', 'md' => '12px'],
            'pill'    => ['label' => 'Ultra Smooth (Super Arredondado)',    'lg' => '26px', 'md' => '16px'],
        ];
    }

    public static function navLayouts(): array
    {
        return [
            'sidebar' => 'Sidebar Lateral (Menu vertical à esquerda)',
            'topbar'  => 'Topbar Horizontal (Navegação no topo + tela ampla)',
        ];
    }

    public static function loginLayouts(): array
    {
        return [
            'centered' => 'Card Centralizado (Clássico com Banner)',
            'split'    => 'Split Screen 50/50 (Vitrine da Marca + Formulário)',
            'floating' => 'Imersivo Fullscreen (Fundo expandido com vidro flutuante)',
        ];
    }

    public static function resolveVars(array $tenant): array
    {
        $primary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($tenant['primary_color'] ?? ''))
            ? $tenant['primary_color']
            : '#f0283c';

        $secondary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($tenant['secondary_color'] ?? ''))
            ? $tenant['secondary_color']
            : $primary;

        $bgs = self::bgThemes();
        $bgKey = isset($bgs[$tenant['bg_theme'] ?? '']) ? $tenant['bg_theme'] : 'midnight';
        $bg = $bgs[$bgKey];

        $fonts = self::fonts();
        $fontKey = isset($fonts[$tenant['font_family'] ?? '']) ? $tenant['font_family'] : 'Inter';
        $font = $fonts[$fontKey];

        $radii = self::borderRadii();
        $radKey = isset($radii[$tenant['border_radius'] ?? '']) ? $tenant['border_radius'] : 'rounded';
        $rad = $radii[$radKey];

        $cardStyles = self::cardStyles();
        $cardStyle = isset($cardStyles[$tenant['card_style'] ?? '']) ? $tenant['card_style'] : 'glass';

        $navLayouts = self::navLayouts();
        $navLayout = isset($navLayouts[$tenant['nav_layout'] ?? '']) ? $tenant['nav_layout'] : 'sidebar';

        $loginLayouts = self::loginLayouts();
        $loginLayout = isset($loginLayouts[$tenant['login_layout'] ?? '']) ? $tenant['login_layout'] : 'centered';

        return [
            'primary'       => $primary,
            'primary_rgb'   => View::hexToRgb($primary),
            'secondary'     => $secondary,
            'secondary_rgb' => View::hexToRgb($secondary),
            'bg_main'       => $bg['bg_main'],
            'bg_surface'    => $bg['surface'],
            'font_css'      => $font['css'],
            'font_url'      => $font['url'],
            'radius_lg'     => $rad['lg'],
            'radius_md'     => $rad['md'],
            'card_style'    => $cardStyle,
            'nav_layout'    => $navLayout,
            'login_layout'  => $loginLayout,
        ];
    }
}
