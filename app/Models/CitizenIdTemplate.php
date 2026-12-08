<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CitizenIdTemplate extends Model
{
    protected $table = 'eb_citizen_id_templates';

    protected $fillable = [
        'orientation_front', 'bg_front', 'html_front', 'layout_front',
        'orientation_back',  'bg_back',  'html_back',  'layout_back',
        'css_shared', 'js_shared', 'font_links', 'date_format',
    ];

    /** Date styles for the card: key => [label, PHP format]. */
    public const DATE_FORMATS = [
        'short' => ['Short month: Dec 08, 2026',  'M d, Y'],
        'long'  => ['Whole month: December 08, 2026', 'F d, Y'],
    ];

    /** PHP date format for every date on the card (birthday, issued, valid until, added date fields). */
    public function dateFormat(): string
    {
        return self::DATE_FORMATS[$this->date_format ?? 'short'][1] ?? 'M d, Y';
    }

    protected $casts = [
        'layout_front' => 'array',
        'layout_back'  => 'array',
    ];

    /**
     * Compile a visual layout (array of positioned elements) into the absolute-
     * positioned HTML that print.blade.php already knows how to fill. Each element
     * becomes one <div> placed with inline styles, so no shared CSS is required and
     * the print output is fully deterministic from the layout.
     *
     * Element shape:
     *   kind:     text | field | photo | qr
     *   text:     literal text or placeholder(s) like "ADDRESS: {{address}}"
     *   x,y,w:    position + width in card pixels (324x204 landscape)
     *   fontSize, fontFamily, bold, italic, align, color, underline
 *   cssId, cssClass: optional id / class for the template's custom CSS
     */
    /** Flags an element can be limited to ("Show only if" in the designer). */
    public const SHOW_IF = ['pwd', 'solo-parent', 'senior', 'voter'];

    /** Fonts offered without a link (installed on almost every computer). */
    public const SYSTEM_FONTS = ['Arial', 'Arial Black', 'Times New Roman', 'Georgia', 'Verdana', 'Tahoma', 'Courier New'];

    /**
     * Google Fonts stylesheet links found in whatever was pasted: the plain link,
     * the <link href="…"> tag or the @import line Google gives. Anything that is
     * not a fonts.googleapis.com stylesheet is ignored.
     */
    public static function parseFontLinks(?string $text): array
    {
        $text = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5);
        preg_match_all('~https://fonts\.googleapis\.com/css2?\?[^\s"\'<>()]+~i', $text, $m);
        return array_values(array_unique($m[0]));
    }

    /** Font names in the links, e.g. css2?family=Open+Sans:wght@400;700&family=Lora → [Open Sans, Lora]. */
    public static function fontFamilies(array $links): array
    {
        $out = [];
        foreach ($links as $url) {
            $query = (string) parse_url($url, PHP_URL_QUERY);
            foreach (explode('&', $query) as $pair) {
                [$k, $v] = array_pad(explode('=', $pair, 2), 2, '');
                if (strtolower($k) !== 'family') continue;
                foreach (explode('|', urldecode(str_replace('+', ' ', $v))) as $fam) {
                    $name = self::cleanFontName(explode(':', $fam)[0]);
                    if ($name !== '') $out[] = $name;
                }
            }
        }
        return array_values(array_unique($out));
    }

    /** Letters, numbers, spaces and hyphens only, so a name is safe inside a style attribute. */
    public static function cleanFontName(?string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 \-]/', '', (string) $name)));
    }

    /** This template's stylesheet links. */
    public function fontUrls(): array
    {
        return self::parseFontLinks($this->font_links);
    }

    public static function compileLayout(?array $elements): string
    {
        if (empty($elements)) {
            return '';
        }

        $html = '';
        foreach ($elements as $el) {
            $x = (float) ($el['x'] ?? 0);
            $y = (float) ($el['y'] ?? 0);
            $w = (float) ($el['w'] ?? 100);

            $style = "position:absolute;left:{$x}px;top:{$y}px;width:{$w}px;";

            $kind = $el['kind'] ?? 'field';

            // Optional CSS hooks set in the designer (id / class), so the
            // template's custom CSS can target this element.
            $cssId    = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($el['cssId'] ?? ''));
            $cssClass = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9_\- ]/', '', (string) ($el['cssClass'] ?? ''))));
            // "Show only if" (PWD / solo parent / senior / voter): the print page
            // hides .show-if-X unless the citizen carries the matching flag-X.
            $showIf = (string) ($el['showIf'] ?? '');
            if ($kind !== 'signature' && in_array($showIf, self::SHOW_IF, true)) {
                $cssClass = trim($cssClass . ' show-if-' . $showIf);
            }
            $attrs    = ($cssId !== '' ? ' id="' . $cssId . '"' : '')
                      . ($cssClass !== '' ? ' class="' . $cssClass . '"' : '');

            if ($kind === 'photo') {
                $h = (float) ($el['h'] ?? 62);
                $html .= '<div' . $attrs . ' style="' . $style . "height:{$h}px;overflow:hidden;\">"
                       . '<img src="{{photo_url}}" style="width:100%;height:100%;object-fit:cover;display:block;">'
                       . '</div>';
                continue;
            }

            if ($kind === 'qr') {
                $px = (int) round($w);
                $html .= '<div' . $attrs . ' style="' . $style . "height:{$px}px;\">{{qr_img_{$px}}}</div>";
                continue;
            }

            if ($kind === 'signature') {
                // The print view fills {{signature_img}} with the uploaded <img>.
                // We position it here via the dragged coordinates; the print JS
                // drives #sig-overlay / #sig-img-inner inside this box.
                $h = (float) ($el['h'] ?? 24);
                $html .= '<div id="sig-overlay" class="signature' . ($cssClass !== '' ? ' ' . $cssClass : '') . '" style="' . $style . "height:{$h}px;\">{{signature_img}}</div>";
                continue;
            }

            // text / field: style the text box
            // line-height must equal the designer's .id-el (1.15) or
            // multi-line text sits at a different height when printed.
            $fs   = (float) ($el['fontSize'] ?? 6);
            $style .= "font-size:{$fs}px;line-height:1.15;";
            $font = self::cleanFontName($el['fontFamily'] ?? '');
            if ($font !== '') $style .= "font-family:'{$font}','Arial Narrow',Arial,sans-serif;";
            $style .= 'text-align:' . ($el['align'] ?? 'left') . ';';
            if (! empty($el['bold']))      $style .= 'font-weight:bold;';
            if (! empty($el['italic']))    $style .= 'font-style:italic;';
            if (! empty($el['underline'])) $style .= 'text-decoration:underline;';
            if (! empty($el['color']))     $style .= 'color:' . preg_replace('/[^#a-zA-Z0-9]/', '', $el['color']) . ';';
            if (! empty($el['bg'])) {
                $pad = isset($el['pad']) ? max(0, (float) $el['pad']) : 3;
                $style .= 'background:' . preg_replace('/[^#a-zA-Z0-9]/', '', $el['bg']) . ';'
                       . "padding:{$pad}px;box-sizing:border-box;";
            }

            // Content is rendered as raw HTML (advanced mode): tags, class, style,
            // and {{placeholders}} all pass through as typed. This is an admin-only
            // designer (can:citizens.edit), so no escaping is applied.
            $content = (string) ($el['text'] ?? '');

            // This item has its own date format: its date tags print as {{tag_short}} / {{tag_long}}.
            $itemFmt = (string) ($el['dateFormat'] ?? '');
            if (isset(self::DATE_FORMATS[$itemFmt])) {
                $dateTags = CitizenId::dateTags();
                $content = preg_replace_callback('/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/', function ($m) use ($dateTags, $itemFmt) {
                    $key = strtolower($m[1]);
                    $key = CitizenId::PLACEHOLDER_ALIASES[$key] ?? $key;
                    return in_array($key, $dateTags, true) ? '{{' . $key . '_' . $itemFmt . '}}' : $m[0];
                }, $content);
            }

            $html .= '<div' . $attrs . ' style="' . $style . '">' . $content . '</div>';
        }

        return $html;
    }
}
