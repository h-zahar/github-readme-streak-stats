<?php

declare(strict_types=1);

const STATS_USER = "h-zahar";
const STATS_NAME = "Hassan Zahar";

function num($n): string
{
    return number_format((float) $n);
}

function shortNum($n): string
{
    $n = (float) $n;
    if ($n >= 1e6) return number_format($n / 1e6, 1) . "M";
    if ($n >= 1e3) return number_format($n / 1e3, 1) . "k";
    return number_format($n);
}

function esc($t): string
{
    return htmlspecialchars((string) $t, ENT_QUOTES | ENT_XML1, "UTF-8");
}

function frame(string $inner): string
{
    return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="495" height="195" viewBox="0 0 495 195">
  <rect x="0.5" y="0.5" width="494" height="194" rx="4.5" fill="#FFFEFE" stroke="#E4E2E2"/>
  <g font-family="'Segoe UI', Ubuntu, 'Helvetica Neue', sans-serif">
$inner
  </g>
</svg>
SVG;
}

function fetchRank(): ?array
{
    $ch = curl_init("https://awesome-github-stats.azurewebsites.net/user-stats/" . STATS_USER . "/rank");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT => "h-zahar-stats-card",
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($body === false || $status !== 200) return null;

    $data = json_decode($body, true);
    if (!is_array($data) || !isset($data["userStats"], $data["level"])) return null;

    return $data;
}

function renderCard(array $data): string
{
    $s = $data["userStats"];
    $rows = [
        ["Total Stars:", shortNum($s["indirectStars"])],
        ["Total Commits:", num($s["commits"])],
        ["Pull Requests:", num($s["pullRequests"])],
        ["Issues:", num($s["issues"])],
        ["Contributed to:", num($s["contributedTo"])],
    ];

    $rowsSvg = "";
    foreach ($rows as $i => [$label, $value]) {
        $y = 68 + $i * 24;
        $cy = $y - 5;
        $rowsSvg .= "      <circle cx=\"30\" cy=\"$cy\" r=\"3\" fill=\"#FB8C00\"/>\n"
            . "      <text x=\"42\" y=\"$y\">$label</text>\n"
            . "      <text x=\"285\" y=\"$y\" font-weight=\"700\" text-anchor=\"end\">$value</text>\n";
    }

    $name = esc(STATS_NAME);
    $level = esc($data["level"]);
    $score = num(floor((float) $data["score"]));

    return frame(<<<SVG
    <text x="25" y="36" font-size="18" font-weight="600" fill="#FB8C00">{$name}'s GitHub Stats</text>
    <g font-size="14" fill="#151515">
$rowsSvg    </g>
    <line x1="320" y1="28" x2="320" y2="167" stroke="#E4E2E2"/>
    <circle cx="407" cy="80" r="42" fill="none" stroke="#FB8C00" stroke-width="5"/>
    <text x="407" y="80" font-size="28" font-weight="700" fill="#151515" text-anchor="middle" dominant-baseline="central">$level</text>
    <text x="407" y="150" font-size="16" font-weight="700" fill="#FB8C00" text-anchor="middle">Level</text>
    <text x="407" y="172" font-size="13" fill="#464646" text-anchor="middle">$score pts</text>
SVG);
}

header("Content-Type: image/svg+xml; charset=utf-8");

$data = fetchRank();

if ($data === null) {
    header("Cache-Control: public, max-age=300, s-maxage=300");
    echo frame('    <text x="247.5" y="102" font-size="14" fill="#464646" text-anchor="middle">Stats are refreshing, check back soon</text>');
    exit;
}

header("Cache-Control: public, max-age=3600, s-maxage=3600, stale-while-revalidate=86400");
echo renderCard($data);
