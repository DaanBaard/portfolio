<?php
/**
 * Statusoverzicht van alle sites (/status/).
 *
 * Per site:
 *  - Online?    De server haalt de homepage op (en meldt een ongeldig certificaat apart).
 *  - Versie     Uit versie.json op de live site; zo zie je wat er echt op de server staat.
 *  - Bijgewerkt Datum van de laatste commit op main in de map van die site (GitHub, publieke API).
 *               Elke push naar main wordt automatisch gepubliceerd, dus dat is de publicatiedatum.
 *  - Staat er op GitHub een nieuwere versie.json dan live, dan meldt de pagina dat de publicatie
 *    nog loopt of misging.
 *
 * Resultaten worden in data/status-cache.json bewaard: de sites hoogstens eens per minuut,
 * GitHub hoogstens eens per 10 minuten (de publieke API staat 60 verzoeken per uur toe).
 *
 * Nieuwe site? Voeg hem toe aan STATUS_SITES en zet een versie.json in zijn map.
 */
declare(strict_types=1);

const STATUS_REPO = 'DaanBaard/portfolio';
const STATUS_BRANCH = 'main';
const STATUS_LIVE_TTL = 60;
const STATUS_GITHUB_TTL = 600;
const STATUS_TIMEOUT = 8;

/** naam => [adres, map in de repository] */
const STATUS_SITES = [
    'Portfolio' => ['https://daan.gitaarwinkels.com/', 'site'],
    'whjdsv'    => ['https://whjdsv.gitaarwinkels.com/', 'subdomeinen/whjdsv'],
    'Huub'      => ['https://huub.gitaarwinkels.com/', 'subdomeinen/huub'],
    'Jitse'     => ['https://jitse.gitaarwinkels.com/', 'subdomeinen/jitse'],
    'Loof'      => ['https://notes.gitaarwinkels.com/', 'subdomeinen/notes'],
];

function status_cache_file(): string
{
    return DATA_DIR . '/status-cache.json';
}

function status_cache_read(): array
{
    $raw = @file_get_contents(status_cache_file());
    $data = $raw === false ? null : json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function status_cache_write(array $data): void
{
    @file_put_contents(status_cache_file(), json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/**
 * Haalt een reeks adressen tegelijk op.
 * @param array<string,string> $urls sleutel => adres
 * @param array<string,bool>   $insecure sleutels waarvoor het certificaat niet gecontroleerd wordt
 * @return array<string,array{code:int,ms:int,body:string,error:string,errno:int,date:string}>
 */
function status_fetch_many(array $urls, array $insecure = [], array $headers = []): array
{
    $out = [];
    if (!function_exists('curl_multi_init')) {
        foreach ($urls as $k => $u) {
            $out[$k] = ['code' => 0, 'ms' => 0, 'body' => '', 'error' => 'curl ontbreekt op de server', 'errno' => -1, 'date' => ''];
        }
        return $out;
    }
    $mh = curl_multi_init();
    $handles = [];
    foreach ($urls as $k => $u) {
        $ch = curl_init($u);
        $respHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => STATUS_TIMEOUT,
            CURLOPT_USERAGENT => 'statusoverzicht-daan',
            CURLOPT_HTTPHEADER => array_merge(['Cache-Control: no-cache'], $headers),
            CURLOPT_SSL_VERIFYPEER => empty($insecure[$k]),
            CURLOPT_SSL_VERIFYHOST => empty($insecure[$k]) ? 2 : 0,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$k] = $ch;
    }
    do {
        $st = curl_multi_exec($mh, $running);
        if ($running) {
            curl_multi_select($mh, 1.0);
        }
    } while ($running && $st === CURLM_OK);

    // Foutcodes per handle staan alleen in de berichtenrij van curl_multi
    $errnos = [];
    while ($info = curl_multi_info_read($mh)) {
        $errnos[(int) spl_object_id($info['handle'])] = (int) $info['result'];
    }
    foreach ($handles as $k => $ch) {
        $errno = $errnos[spl_object_id($ch)] ?? 0;
        $out[$k] = [
            'code' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
            'ms' => (int) round((float) curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000),
            'body' => $errno === 0 ? (string) curl_multi_getcontent($ch) : '',
            'error' => $errno === 0 ? '' : curl_strerror($errno),
            'errno' => $errno,
        ];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

/** Fouten van curl die op een certificaatprobleem wijzen. */
function status_is_cert_error(int $errno): bool
{
    // 51 = peer verification, 58/59 = cert/cipher, 60 = CA, 77 = CA-bestand, 83 = issuer, 90 = pinned key
    return in_array($errno, [35, 51, 58, 60, 77, 83, 90], true);
}

/** @return array{versie:string,datum:string}|null */
function status_parse_version(string $body): ?array
{
    $j = json_decode($body, true);
    if (!is_array($j) || !isset($j['versie']) || !is_string($j['versie'])) {
        return null;
    }
    return [
        'versie' => mb_substr($j['versie'], 0, 30),
        'datum' => is_string($j['datum'] ?? null) ? mb_substr($j['datum'], 0, 30) : '',
    ];
}

/** Controleert alle sites live. */
function status_check_live(): array
{
    $urls = [];
    foreach (STATUS_SITES as $name => [$url]) {
        $urls["$name|home"] = $url;
        $urls["$name|versie"] = $url . 'versie.json';
    }
    $res = status_fetch_many($urls);

    // Bij een certificaatfout nog eens zonder controle, om te zien of de site verder wel werkt
    $retry = [];
    foreach ($res as $k => $r) {
        if (status_is_cert_error($r['errno'])) {
            $retry[$k] = $urls[$k];
        }
    }
    if ($retry) {
        foreach (status_fetch_many($retry, array_fill_keys(array_keys($retry), true)) as $k => $r) {
            $r['cert_error'] = $res[$k]['error'];
            $res[$k] = $r;
        }
    }

    $out = [];
    foreach (STATUS_SITES as $name => [$url]) {
        $home = $res["$name|home"];
        $ver = $res["$name|versie"];
        if ($home['code'] >= 200 && $home['code'] < 400) {
            $state = isset($home['cert_error']) ? 'cert' : 'up';
        } elseif ($home['code'] > 0) {
            $state = 'error';
        } else {
            $state = 'down';
        }
        $out[$name] = [
            'state' => $state,
            'code' => $home['code'],
            'ms' => $home['ms'],
            'detail' => $home['code'] > 0 ? '' : $home['error'],
            'cert_error' => $home['cert_error'] ?? '',
            'live' => $ver['code'] === 200 ? status_parse_version($ver['body']) : null,
        ];
    }
    return $out;
}

/** Laatste commit op main per map, en de versie.json zoals die op GitHub staat. */
function status_check_github(): array
{
    $urls = [];
    foreach (STATUS_SITES as $name => [, $path]) {
        $urls["$name|commit"] = 'https://api.github.com/repos/' . STATUS_REPO . '/commits?per_page=1&sha=' . STATUS_BRANCH . '&path=' . rawurlencode($path);
        $urls["$name|versie"] = 'https://raw.githubusercontent.com/' . STATUS_REPO . '/' . STATUS_BRANCH . '/' . $path . '/versie.json';
    }
    $res = status_fetch_many($urls, [], ['Accept: application/vnd.github+json']);

    $out = [];
    foreach (STATUS_SITES as $name => $_) {
        $c = $res["$name|commit"];
        $commit = null;
        if ($c['code'] === 200) {
            $list = json_decode($c['body'], true);
            if (is_array($list) && isset($list[0]['commit']['committer']['date'])) {
                $commit = [
                    'date' => (string) $list[0]['commit']['committer']['date'],
                    'message' => mb_substr(strtok((string) ($list[0]['commit']['message'] ?? ''), "\n") ?: '', 0, 140),
                    'url' => (string) ($list[0]['html_url'] ?? ''),
                ];
            }
        }
        $v = $res["$name|versie"];
        $out[$name] = [
            'ok' => $c['code'] === 200,
            'commit' => $commit,
            'main' => $v['code'] === 200 ? status_parse_version($v['body']) : null,
        ];
    }
    return $out;
}

/**
 * Geeft het overzicht, uit de cache waar dat kan.
 * @param bool $force sites nu opnieuw controleren (hoogstens eens per 15 seconden)
 */
function status_overview(bool $force = false): array
{
    $cache = status_cache_read();
    $now = time();
    $changed = false;

    $liveAge = $now - (int) ($cache['live_at'] ?? 0);
    if ($liveAge >= STATUS_LIVE_TTL || ($force && $liveAge >= 15) || !isset($cache['live'])) {
        $cache['live'] = status_check_live();
        $cache['live_at'] = $now;
        $changed = true;
    }
    if ($now - (int) ($cache['github_at'] ?? 0) >= STATUS_GITHUB_TTL || !isset($cache['github'])) {
        $gh = status_check_github();
        // Lukt GitHub even niet (bijv. limiet bereikt), houd dan de vorige gegevens en probeer over een paar minuten opnieuw
        foreach ($gh as $name => $g) {
            if (!$g['ok'] && isset($cache['github'][$name])) {
                $gh[$name] = $cache['github'][$name];
                $gh[$name]['stale'] = true;
            }
        }
        $cache['github'] = $gh;
        $cache['github_at'] = $now;
        $changed = true;
    }
    if ($changed) {
        status_cache_write($cache);
    }

    $rows = [];
    foreach (STATUS_SITES as $name => [$url]) {
        $live = $cache['live'][$name] ?? null;
        $gh = $cache['github'][$name] ?? null;
        $rows[] = [
            'name' => $name,
            'url' => $url,
            'live' => $live,
            'github' => $gh,
        ];
    }
    return ['rows' => $rows, 'checked_at' => (int) $cache['live_at']];
}

function status_nl_datetime(string $iso): string
{
    $t = strtotime($iso);
    if ($t === false) {
        return $iso;
    }
    return nl_date(date('Y-m-d H:i:s', $t)) . ', ' . date('H:i', $t);
}

/** Tabelrijen als HTML; gebruikt bij het laden van de pagina én bij het verversen. */
function status_rows_html(array $overview): string
{
    $labels = ['up' => 'Online', 'cert' => 'Online, certificaat ongeldig', 'error' => 'Fout', 'down' => 'Offline'];
    ob_start();
    foreach ($overview['rows'] as $r) {
        $live = $r['live'] ?? [];
        $gh = $r['github'] ?? [];
        $state = $live['state'] ?? 'down';
        $host = (string) parse_url($r['url'], PHP_URL_HOST);
        $liveVer = $live['live']['versie'] ?? null;
        $mainVer = $gh['main']['versie'] ?? null;
        $commit = $gh['commit'] ?? null;
        ?>
      <tr class="st-row is-<?= e($state) ?>">
        <th scope="row">
          <span class="st-name"><?= e($r['name']) ?></span>
          <a class="st-host" href="<?= e($r['url']) ?>" rel="noopener"><?= e($host) ?></a>
        </th>
        <td data-label="Status">
          <span class="st-badge"><span class="st-dot" aria-hidden="true"></span><?= e($labels[$state] ?? $state) ?></span>
          <span class="st-sub">
            <?php if (($live['code'] ?? 0) > 0): ?>HTTP <?= (int) $live['code'] ?> · <?= (int) $live['ms'] ?> ms<?php else: ?><?= e($live['detail'] ?? 'nog niet gecontroleerd') ?><?php endif; ?>
          </span>
        </td>
        <td data-label="Versie">
          <span class="st-version"><?= $liveVer !== null ? e($liveVer) : '—' ?></span>
          <?php if ($liveVer === null && $state !== 'down'): ?>
            <span class="st-sub">geen versie.json op de site</span>
          <?php elseif ($mainVer !== null && $liveVer !== null && $mainVer !== $liveVer): ?>
            <span class="st-sub is-warn"><?= e($mainVer) ?> staat klaar op GitHub, maar is nog niet live</span>
          <?php endif; ?>
        </td>
        <td data-label="Bijgewerkt">
          <?php if ($commit): ?>
            <time datetime="<?= e($commit['date']) ?>"><?= e(status_nl_datetime($commit['date'])) ?></time>
            <?php if ($commit['url'] !== ''): ?>
              <a class="st-sub st-commit" href="<?= e($commit['url']) ?>" rel="noopener"><?= e($commit['message']) ?></a>
            <?php else: ?>
              <span class="st-sub"><?= e($commit['message']) ?></span>
            <?php endif; ?>
          <?php elseif (!empty($live['live']['datum'])): ?>
            <?= e(nl_date($live['live']['datum'])) ?>
            <span class="st-sub">volgens versie.json (GitHub niet bereikbaar)</span>
          <?php else: ?>
            —
          <?php endif; ?>
        </td>
      </tr>
<?php
    }
    return (string) ob_get_clean();
}

function status_summary(array $overview): string
{
    $n = count($overview['rows']);
    $up = 0;
    foreach ($overview['rows'] as $r) {
        if (in_array($r['live']['state'] ?? '', ['up', 'cert'], true)) {
            $up++;
        }
    }
    return $up === $n ? "Alle $n sites zijn online." : "$up van de $n sites zijn online.";
}
