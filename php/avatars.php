<?php
function getPresetAvatars() {
    $colors = [
        ["#1e293b", "#38bdf8"], ["#0f172a", "#f43f5e"], ["#1e3a8a", "#fbbf24"], ["#14532d", "#4ade80"],
        ["#4c1d95", "#c084fc"], ["#7c2d12", "#fb923c"], ["#831843", "#f472b6"], ["#134e4a", "#2dd4bf"],
        ["#312e81", "#818cf8"], ["#701a75", "#e879f9"], ["#3f6212", "#a3e635"], ["#7f1d1d", "#f87171"],
        ["#0c4a6e", "#7dd3fc"], ["#581c87", "#d8b4fe"], ["#064e3b", "#34d399"], ["#78350f", "#fcd34d"],
        ["#172554", "#60a5fa"], ["#881337", "#fda4af"], ["#111827", "#9ca3af"], ["#286da8", "#a9d5f7"]
    ];
    $avatars = [];
    foreach ($colors as $i => $c) {
        $num = $i + 1;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
             . '<rect width="100" height="100" rx="50" fill="' . $c[0] . '"/>'
             . '<circle cx="50" cy="38" r="18" fill="' . $c[1] . '"/>'
             . '<path d="M20 88 C20 66, 80 66, 80 88" fill="' . $c[1] . '"/>'
             . '</svg>';
        $avatars["preset_" . $num] = "data:image/svg+xml;utf8," . rawurlencode($svg);
    }
    return $avatars;
}

function getUserAvatarUrl($avatarValue, $userName = "U") {
    $presets = getPresetAvatars();
    if ($avatarValue && isset($presets[$avatarValue])) {
        return $presets[$avatarValue];
    }
    if ($avatarValue && file_exists(__DIR__ . "/../" . $avatarValue)) {
        return $avatarValue;
    }
    $letter = strtoupper(mb_substr(trim($userName ?: "U"), 0, 1));
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
         . '<rect width="100" height="100" rx="50" fill="#286da8"/>'
         . '<text x="50" y="64" font-family="Arial,sans-serif" font-size="44" font-weight="bold" fill="#ffffff" text-anchor="middle">' . htmlspecialchars($letter) . '</text>'
         . '</svg>';
    return "data:image/svg+xml;utf8," . rawurlencode($svg);
}