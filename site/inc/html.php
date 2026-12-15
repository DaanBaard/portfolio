<?php
/**
 * Opschonen van artikel-HTML.
 *
 * De editor levert al nette HTML, maar de server vertrouwt daar niet op: alles wat
 * binnenkomt gaat door deze witte lijst. Alleen tekstopmaak, links en afbeeldingen
 * blijven over; scripts, stijlen, event-handlers en onbekende tags verdwijnen.
 * Geplakte afbeeldingen (data:-URL's) worden als bestand in /uploads opgeslagen.
 */
declare(strict_types=1);

const HTML_ALLOWED = ['p', 'br', 'h2', 'h3', 'strong', 'em', 'u', 's', 'a', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'img', 'hr'];
const HTML_RENAME  = ['b' => 'strong', 'i' => 'em', 'strike' => 's', 'del' => 's', 'h1' => 'h2', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3'];
const HTML_DROP    = ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input', 'button',
                      'textarea', 'select', 'option', 'svg', 'math', 'template', 'noscript', 'meta', 'link', 'base', 'title', 'head'];
const HTML_MAX_DATA_IMAGES = 30;

/**
 * @param array<string> $savedImages wordt aangevuld met bestandsnamen van opgeslagen geplakte afbeeldingen
 */
function clean_html(string $html, array &$savedImages = []): string
{
    if (trim($html) === '') {
        return '';
    }
    $doc = new DOMDocument('1.0', 'UTF-8');
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $root = $doc->getElementById('__root');
    if (!$root) {
        return '';
    }
    clean_children($root, $doc, $savedImages);

    $out = '';
    foreach (iterator_to_array($root->childNodes) as $child) {
        $out .= $doc->saveHTML($child);
    }
    // Lege alinea's aan begin en eind weghalen.
    $out = preg_replace('~^(\s*<p>(\s|<br>)*</p>)+|(<p>(\s|<br>)*</p>\s*)+$~i', '', $out) ?? $out;
    return trim($out);
}

function clean_children(DOMNode $parent, DOMDocument $doc, array &$saved): void
{
    foreach (iterator_to_array($parent->childNodes) as $node) {
        if ($node instanceof DOMText && !($node instanceof DOMCdataSection)) {
            // Harde spaties uit de editor/Word worden gewone spaties.
            $node->nodeValue = str_replace("\u{00A0}", ' ', $node->nodeValue ?? '');
            continue;
        }
        if (!($node instanceof DOMElement)) {
            $parent->removeChild($node);   // commentaar, CDATA, processing instructions
            continue;
        }

        $tag = strtolower($node->nodeName);
        if (in_array($tag, HTML_DROP, true)) {
            $parent->removeChild($node);
            continue;
        }
        if (isset(HTML_RENAME[$tag])) {
            $node = rename_element($node, HTML_RENAME[$tag], $doc);
            $tag = HTML_RENAME[$tag];
        }
        if (!in_array($tag, HTML_ALLOWED, true)) {
            // Onbekende tag (span, div, font, …): inhoud houden, tag weg.
            clean_children($node, $doc, $saved);
            while ($node->firstChild) {
                $parent->insertBefore($node->firstChild, $node);
            }
            $parent->removeChild($node);
            continue;
        }

        // Attributen: alles weg behalve een gecontroleerde href, src en alt.
        $href = $tag === 'a' ? clean_link($node->getAttribute('href')) : '';
        $src  = $tag === 'img' ? clean_image_src($node->getAttribute('src'), $saved) : '';
        $alt  = $tag === 'img' ? mb_substr(trim($node->getAttribute('alt')), 0, 200) : '';
        foreach (iterator_to_array($node->attributes) as $attr) {
            $node->removeAttribute($attr->nodeName);
        }
        if ($tag === 'img') {
            if ($src === '') {
                $parent->removeChild($node);
                continue;
            }
            $node->setAttribute('src', $src);
            $node->setAttribute('alt', $alt);
            $node->setAttribute('loading', 'lazy');
            continue;
        }
        if ($tag === 'a') {
            if ($href === '') {
                clean_children($node, $doc, $saved);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }
            $node->setAttribute('href', $href);
            if (preg_match('~^https?://~i', $href)) {
                $node->setAttribute('rel', 'noopener');
            }
        }
        clean_children($node, $doc, $saved);
    }
}

function rename_element(DOMElement $node, string $name, DOMDocument $doc): DOMElement
{
    $new = $doc->createElement($name);
    foreach (iterator_to_array($node->attributes) as $attr) {
        $new->setAttribute($attr->nodeName, $attr->nodeValue ?? '');
    }
    while ($node->firstChild) {
        $new->appendChild($node->firstChild);
    }
    $node->parentNode?->replaceChild($new, $node);
    return $new;
}

function clean_link(string $href): string
{
    $href = trim($href);
    if ($href === '') {
        return '';
    }
    if (preg_match('~^mailto:[^\s<>"]+@[^\s<>"]+$~i', $href)) {
        return $href;
    }
    return safe_url($href);
}

/** Toegestaan: eigen uploads, https-afbeeldingen en geplakte data:-afbeeldingen (die worden opgeslagen). */
function clean_image_src(string $src, array &$saved): string
{
    $src = trim($src);
    $own = '~^(?:' . preg_quote(site_url(''), '~') . '|' . preg_quote(site_path(), '~') . '|\.\./|/)?uploads/([A-Za-z0-9._-]+)$~';
    if (preg_match($own, $src, $m) && is_file(UPLOAD_DIR . '/' . $m[1])) {
        return 'uploads/' . $m[1];
    }
    if (preg_match('~^https://[^\s"<>]+$~i', $src)) {
        return $src;
    }
    if (str_starts_with($src, 'data:image/') && count($saved) < HTML_MAX_DATA_IMAGES) {
        $name = save_data_image($src);
        if ($name !== '') {
            $saved[] = $name;
            return 'uploads/' . $name;
        }
    }
    return '';
}

function save_data_image(string $dataUri): string
{
    if (!preg_match('~^data:image/(png|jpeg|jpg|gif|webp);base64,([A-Za-z0-9+/=\s]+)$~', $dataUri, $m)) {
        return '';
    }
    $bytes = base64_decode(preg_replace('/\s+/', '', $m[2]) ?? '', true);
    if ($bytes === false || $bytes === '' || strlen($bytes) > MAX_UPLOAD_BYTES) {
        return '';
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '';
    if (!isset($allowed[$mime]) || @getimagesizefromstring($bytes) === false) {
        return '';
    }
    if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0755, true)) {
        return '';
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (@file_put_contents(UPLOAD_DIR . '/' . $name, $bytes) === false) {
        return '';
    }
    @chmod(UPLOAD_DIR . '/' . $name, 0644);
    return $name;
}

/** Bestandsnamen in /uploads waarnaar een stuk HTML verwijst. */
function uploads_in(string $html): array
{
    preg_match_all('~src="uploads/([A-Za-z0-9._-]+)"~', $html, $m);
    return array_values(array_unique($m[1]));
}
