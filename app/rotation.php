<?php
// Rotation engine shared by the Rotation Planner and the Reports page.
// Returns ['hist'=>past records (newest first, with 'ago'), 'allowed'=>[...], 'blocked'=>[...]].
function compute_recommendations($conn, $sel) {
    $allowed = []; $blocked = [];
    // Past crops, newest first. Each distinct season label counts as one season.
    $hist = rows($conn, "SELECT h.*, c.name AS crop_name, c.family_id, p.name AS family_name
                         FROM crop_history h JOIN crops c ON c.id=h.crop_id JOIN plant_families p ON p.id=c.family_id
                         WHERE h.field_id = ? ORDER BY h.planting_date DESC, h.id DESC", 'i', $sel);
    $labelIndex = [];
    foreach ($hist as &$h) {
        if (!isset($labelIndex[$h['season_label']])) $labelIndex[$h['season_label']] = count($labelIndex);
        $h['ago'] = $labelIndex[$h['season_label']] + 1;   // 1 = most recent season
    }
    unset($h);
    $seasons = $hist;

    $rules = rows($conn, "SELECT * FROM rotation_rules WHERE active = 1");
    $crops = rows($conn, "SELECT c.*, p.name AS family_name FROM crops c JOIN plant_families p ON p.id=c.family_id ORDER BY c.name");
    $fam = [];
    foreach (rows($conn, "SELECT id, name FROM plant_families") as $f) $fam[$f['id']] = $f['name'];

    // Families used in the most recent season (there can be several)
    $lastFamilies = [];
    foreach ($hist as $h) if ($h['ago'] === 1) $lastFamilies[$h['family_id']] = $h;

    foreach ($crops as $c) {
        $why_not = [];
        $why_ok = [];
        $score = 0;
        $cf = (int)$c['family_id'];

        // 1) same-family gap: a family-specific rule overrides the general one
        $gap = 0; $gapRule = null;
        foreach ($rules as $ru) {
            if ($ru['rule_type'] === 'same_family_gap' && (int)$ru['family_id'] === $cf && (int)$ru['gap_seasons'] > $gap) { $gap = (int)$ru['gap_seasons']; $gapRule = $ru; }
        }
        if (!$gapRule) {
            foreach ($rules as $ru) {
                if ($ru['rule_type'] === 'same_family_gap' && $ru['family_id'] === null && (int)$ru['gap_seasons'] > $gap) { $gap = (int)$ru['gap_seasons']; $gapRule = $ru; }
            }
        }
        if ($gapRule) {
            foreach ($hist as $h) {
                if ((int)$h['family_id'] === $cf && $h['ago'] <= $gap) {
                    $ago = $h['ago'] === 1 ? 'last season' : $h['ago'] . ' seasons ago';
                    $why_not[] = "{$h['family_name']} was grown here $ago ({$h['crop_name']}, {$h['season_label']}). Rule: wait $gap season(s). " . $gapRule['reason'];
                    break;
                }
            }
        }

        // 2) avoid_after / 3) prefer_after, judged against the most recent season
        foreach ($rules as $ru) {
            if ((int)$ru['family_id'] !== $cf || !$ru['other_family_id']) continue;
            if (!isset($lastFamilies[$ru['other_family_id']])) continue;
            $prev = $lastFamilies[$ru['other_family_id']];
            if ($ru['rule_type'] === 'avoid_after') {
                $why_not[] = "Last season's {$prev['crop_name']} ({$prev['family_name']}): " . $ru['reason'];
            } elseif ($ru['rule_type'] === 'prefer_after') {
                $why_ok[] = "Follows {$prev['crop_name']} ({$prev['family_name']}): " . $ru['reason'];
                $score++;
            }
        }

        if ($why_not) {
            $blocked[] = ['crop' => $c, 'reasons' => $why_not];
        } else {
            if (!$hist) $why_ok[] = "No history recorded for this field yet, so there is nothing to conflict with.";
            elseif (!$why_ok) $why_ok[] = "No rotation rule conflicts with this field's recorded history.";
            $allowed[] = ['crop' => $c, 'reasons' => $why_ok, 'score' => $score];
        }
    }
    usort($allowed, fn($a, $b) => $b['score'] <=> $a['score'] ?: strcmp($a['crop']['name'], $b['crop']['name']));
    return ['hist' => $hist, 'allowed' => $allowed, 'blocked' => $blocked];
}
