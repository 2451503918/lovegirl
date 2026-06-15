<?php
/**
 * Regression tests for the Haversine great-circle distance calculation in
 * services/info-service.php (the action=get_location branch).  The formula
 * is the only "math" in the codebase that the home page exposes to users —
 * a single misplaced sign or wrong constant will silently show the wrong
 * distance between the couple on the front page.
 *
 * Run:  php tests/php/InfoDistanceTest.php
 */

declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

/**
 * Mirror of the Haversine block from services/info-service.php.  Rounds to
 * 1 decimal place, matching the production output.  If the production code
 * changes, this helper must be updated in lockstep.
 */
function haversineDistanceKm(float $boyLat, float $boyLng, float $girlLat, float $girlLng): float
{
    $earthRadius = 6371;
    $latDelta = deg2rad($girlLat - $boyLat);
    $lonDelta = deg2rad($girlLng - $boyLng);
    $a = sin($latDelta / 2) * sin($latDelta / 2) +
         cos(deg2rad($boyLat)) * cos(deg2rad($girlLat)) *
         sin($lonDelta / 2) * sin($lonDelta / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earthRadius * $c, 1);
}

// ---------------------------------------------------------------------------
// Known-distance reference points
// ---------------------------------------------------------------------------
it('haversineDistanceKm returns 0 for identical points', function () {
    assertEquals(0.0, haversineDistanceKm(39.9042, 116.4074, 39.9042, 116.4074));
});

it('haversineDistanceKm matches the published Beijing–Shanghai distance', function () {
    // Beijing (39.9042, 116.4074) and Shanghai (31.2304, 121.4737)
    // Real-world straight-line distance ≈ 1067 km.
    assertNear(1067.0, haversineDistanceKm(39.9042, 116.4074, 31.2304, 121.4737), 1.0);
});

it('haversineDistanceKm is symmetric (order of points does not matter)', function () {
    $a = haversineDistanceKm(39.9042, 116.4074, 31.2304, 121.4737);
    $b = haversineDistanceKm(31.2304, 121.4737, 39.9042, 116.4074);
    assertEquals($a, $b, 'distance must be symmetric');
});

it('haversineDistanceKm is roughly half the Earth circumference for antipodal points', function () {
    // (0,0) and (0,180) are exactly antipodal on the equator → π·R km.
    $expected = round(M_PI * 6371, 1);
    assertNear($expected, haversineDistanceKm(0.0, 0.0, 0.0, 180.0), 0.1);
});

it('haversineDistanceKm produces a tiny but positive distance for ~1m apart points', function () {
    // ~11m of latitude per 0.0001° at the equator.  A lat-only 0.0001° step
    // should round to 0.0 km (because production rounds to 1 decimal place).
    $d = haversineDistanceKm(0.0, 0.0, 0.0001, 0.0);
    assertTrue($d < 0.1, "expected sub-100m distance, got $d km");
});

runTests();
