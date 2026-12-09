<?php

namespace App\Helpers;

class NavHelper {
    public static function navItem(string $label, string $currPath, ?string $path = null): string {
        $href = $path ? sprintf("%s%s", BASE_URL, htmlspecialchars($path, ENT_QUOTES, "UTF-8")) : "#";

        $normalizedCurrPath = trim(explode("/", $currPath)[0], "/");
        $normalizedPath = $path ? trim(explode("/", $path)[0], "/") : "";

        $activeClass = ($normalizedPath && $normalizedCurrPath == $normalizedPath) ? "active" : "";

        return sprintf(
            "<a href='%s' class='nav-item %s'>%s</a>",
            $href,
            htmlspecialchars($activeClass),
            htmlspecialchars($label)
        );
    }
}
