<?php

declare(strict_types=1);

const STATS_USER = "h-zahar";

function num($n): string
{
    return number_format((float) $n);
}

function esc($t): string
{
    return htmlspecialchars((string) $t, ENT_QUOTES | ENT_XML1, "UTF-8");
}

function frame(string $inner, int $height = 120): string
{
    $h1 = $height - 1;
    return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="300" height="$height" viewBox="0 0 300 $height">
  <style>
    .t { fill: #FB8C00; }
    .l { fill: #57606A; }
    .v { fill: #1F2328; }
    @media (prefers-color-scheme: dark) {
      .l { fill: #9198A1; }
      .v { fill: #F0F6FC; }
    }
  </style>
  <rect x="0" y="0" width="300" height="$h1" fill="none"/>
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
        ["Commits", num($s["commits"])],
        ["Pull requests", num($s["pullRequests"])],
        ["Contributed to", num($s["contributedTo"]) . " repos"],
    ];

    $rowsSvg = "";
    foreach ($rows as $i => [$label, $value]) {
        $y = 52 + $i * 26;
        $rowsSvg .= "    <text class=\"l\" x=\"0\" y=\"$y\" font-size=\"14\">" . esc($label) . "</text>\n"
            . "    <text class=\"v\" x=\"220\" y=\"$y\" font-size=\"14\" font-weight=\"700\" text-anchor=\"end\">" . esc($value) . "</text>\n";
    }

    return frame("    <text class=\"t\" x=\"0\" y=\"20\" font-size=\"15\" font-weight=\"600\">GitHub activity</text>\n" . $rowsSvg);
}

header("Content-Type: image/svg+xml; charset=utf-8");

$data = fetchRank();

if ($data === null) {
    header("Cache-Control: public, max-age=300, s-maxage=300");
    echo frame('    <text class="l" x="0" y="60" font-size="14">Stats are refreshing, check back soon</text>');
    exit;
}

header("Cache-Control: public, max-age=3600, s-maxage=3600, stale-while-revalidate=86400");
echo renderCard($data);
