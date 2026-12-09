<?php

namespace App\Helpers;

use App\Database\Repositories\GuidelinesDB;

/**
 * Health Conditions and Guidelines for Meal Planning
 *
 * This file contains all conditions and limits for:
 * 1. Energy limits per day and meal type
 * 2. Frequency limits for food groups (monthly)
 *
 * These are guidelines (smernice) and not hard limits.
 * Warnings should be shown but menus should still be allowed to be created.
 *
 * Updated: Now uses GuidelinesDB for dynamic food group queries
 */

class Pogoji {

    /**
     * Average daily energy requirement for children (kcal)
     * Based on average of boys and girls across all age groups
     */
    const DAILY_ENERGY_TOTAL_KCAL = 2185.707;

    /**
     * Tolerance percentage for energy limits (+/- 10%)
     */
    const ENERGY_TOLERANCE_PERCENT = 10;

    /**
     * Meal period IDs from database
     */
    const MEAL_PERIOD_ZAJTRK = 'Zajtrk';
    const MEAL_PERIOD_MALICA = 'Malica';
    const MEAL_PERIOD_KOSILO = 'Kosilo';
    const MEAL_PERIOD_POPOLDANSKA_MALICA = 'Popoldanska malica';

    /**
     * Energy limits per meal type (in kcal)
     * Structure: [meal_period => [min, max]]
     */
    const ENERGY_LIMITS_PER_MEAL = [
        'Zajtrk' => [
            'min' => 295,
            'max' => 327,
            'percent' => 15
        ],
        'Malica' => [
            'min' => 295,
            'max' => 437,
            'percent_min' => 15,
            'percent_max' => 20
        ],
        'Kosilo' => [
            'min' => 590,
            'max' => 764,
            'percent_min' => 30,
            'percent_max' => 35
        ],
        'Popoldanska malica' => [
            'min' => 196,
            'max' => 218,
            'percent' => 10
        ]
    ];

    /**
     * Daily total energy limits (sum of all 3 meals: Malica + Kosilo + Popoldanska malica)
     * Min: 295 + 590 + 196 = 1081 kcal
     * Max: 437 + 764 + 218 = 1419 kcal
     */
    const ENERGY_LIMITS_DAILY = [
        'min' => 1081,  // Minimum daily energy (sum of minimums)
        'max' => 1419   // Maximum daily energy (sum of maximums)
    ];

    /**
     * Food groups for frequency tracking
     * These will eventually be stored in database tables
     */
    const FOOD_GROUPS = [
        'zelenjava' => 'Zelenjava',
        'strocnice' => 'Stročnice',
        'krompir' => 'Krompir',
        'sadje' => 'Sadje',
        'skrobna_zivila' => 'Škrobna živila',
        'polnozrnati_izdelki' => 'Polnozrnati izdelki',
        'mlecni_izdelki' => 'Mlečni izdelki',
        'ribe' => 'Ribe in izdelki iz rib',
        'meso' => 'Meso in mesni izdelki',
        'olja_masti' => 'Olja in masti',
        'orescki_semena' => 'Oreščki in semena',
        'sladkarije' => 'Sladkarije'
    ];

    /**
     * Food subgroups (podskupine)
     */
    const FOOD_SUBGROUPS = [
        'belo_meso' => 'Belo meso',
        'rdece_meso' => 'Rdeče meso'
    ];

    /**
     * Frequency limits for LUNCH (Kosilo) - monthly
     * Structure: [group_key => [min, max, type]]
     * type: 'count' for absolute number, 'percent' for percentage
     */
    const FREQUENCY_LIMITS_KOSILO = [
        'zelenjava' => [
            'min' => 16,
            'max' => null,
            'type' => 'count',
            'description' => 'Vsaj 16 krat v mesecu'
        ],
        'ribe' => [
            'min' => 2,
            'max' => 4,
            'type' => 'count',
            'description' => '2 krat do 4 krat'
        ],
        'strocnice' => [
            'min' => 6,
            'max' => null,
            'type' => 'count',
            'description' => 'Vsaj 6 krat'
        ],
        'belo_meso' => [
            'min' => 4,
            'max' => 4,
            'type' => 'count',
            'description' => 'Vsaj 4 krat',
            'subgroup' => true
        ],
        'rdece_meso' => [
            'min' => 3,
            'max' => null,
            'type' => 'count',
            'description' => 'Vsaj 3 krat',
            'subgroup' => true
        ],
        'krompir' => [
            'min' => null,
            'max' => 8,
            'type' => 'count',
            'description' => 'Največ 8 krat'
        ]
    ];

    /**
     * Frequency limits for OTHER MEALS (Zajtrk, Malica, Popoldanska malica) - monthly
     * Structure: [group_key => [min, max, type, percent]]
     */
    const FREQUENCY_LIMITS_OSTALO = [
        'zelenjava' => [
            'min' => null,
            'max' => null,
            'min_percent' => 50,
            'type' => 'percent',
            'description' => 'V vsaj polovici obrokov'
        ],
        'ribe' => [
            'min' => 2,
            'max' => 4,
            'type' => 'count',
            'description' => '2 do 4 krat'
        ],
        'belo_meso' => [
            'min' => 2,
            'max' => 6,
            'type' => 'count',
            'description' => '2-6 krat',
            'subgroup' => true
        ],
        'rdece_meso' => [
            'min' => 2,
            'max' => 6,
            'type' => 'count',
            'description' => '2-6 krat',
            'subgroup' => true
        ],
        'polnozrnati_izdelki' => [
            'min' => null,
            'max' => null,
            'min_percent' => 33.33,
            'type' => 'percent',
            'description' => 'V vsaj tretjino od ostalih obrokov'
        ],
        'strocnice' => [
            'min' => 2,
            'max' => null,
            'type' => 'count',
            'description' => 'Vsaj 2 krat'
        ],
        'mlecni_izdelki' => [
            'min' => 16,
            'max' => null,
            'type' => 'count',
            'description' => 'Vsaj 16 krat'
        ]
    ];

    /**
     * Check if daily energy is within limits
     *
     * @param float $energyKcal Total energy for the day in kcal
     * @param array $mealsByPeriod Array of meals grouped by meal period
     * @return array [is_valid, min_limit, max_limit, warnings]
     */
    public static function checkDailyEnergyLimits(float $energyKcal, array $mealsByPeriod): array {
        $minLimit = 0;
        $maxLimit = 0;
        $warnings = [];

        // Calculate daily min and max based on present meals
        foreach ($mealsByPeriod as $mealPeriod => $meals) {
            if (!empty($meals) && isset(self::ENERGY_LIMITS_PER_MEAL[$mealPeriod])) {
                $limits = self::ENERGY_LIMITS_PER_MEAL[$mealPeriod];
                $minLimit += $limits['min'];
                $maxLimit += $limits['max'];
            }
        }

        // Apply 10% tolerance
        $minWithTolerance = $minLimit * (1 - self::ENERGY_TOLERANCE_PERCENT / 100);
        $maxWithTolerance = $maxLimit * (1 + self::ENERGY_TOLERANCE_PERCENT / 100);

        $isValid = true;

        // Check if below minimum
        if ($energyKcal < $minWithTolerance) {
            $isValid = false;
            $warnings[] = [
                'type' => 'energy_min',
                'message' => sprintf(
                    'Smernice svetujejo, da naj se povprečni osebi ponudi vsaj %.0f kcal.',
                    $minLimit
                ),
                'actual' => round($energyKcal),
                'limit' => round($minLimit)
            ];
        }

        // Check if above maximum
        if ($energyKcal > $maxWithTolerance) {
            $isValid = false;
            $warnings[] = [
                'type' => 'energy_max',
                'message' => sprintf(
                    'Smernice svetujejo, da naj se povprečni osebi ponudi največ %.0f kcal.',
                    $maxLimit
                ),
                'actual' => round($energyKcal),
                'limit' => round($maxLimit)
            ];
        }

        return [
            'is_valid' => $isValid,
            'min_limit' => round($minLimit),
            'max_limit' => round($maxLimit),
            'min_with_tolerance' => round($minWithTolerance),
            'max_with_tolerance' => round($maxWithTolerance),
            'actual' => round($energyKcal),
            'warnings' => $warnings
        ];
    }

    /**
     * Check if all meals are filled for a day
     * We should only show warnings when all meals are entered
     *
     * @param array $mealsByPeriod Array of meals grouped by meal period
     * @return bool True if all expected meals are filled
     */
    public static function areAllMealsFilled(array $mealsByPeriod): bool {
        // Check if we have at least one meal per period
        // For now, we just check if array is not empty for each period
        // This can be refined based on your business logic

        $expectedPeriods = ['Malica', 'Kosilo', 'Popoldanska malica'];

        foreach ($expectedPeriods as $period) {
            if (empty($mealsByPeriod[$period])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check frequency limits for food groups in LUNCHES (Kosilo)
     *
     * @param array $monthData Array of all lunches in the month with food group data from GuidelinesDB
     * @param int $totalLunches Total number of lunches in the month
     * @return array [group => [is_valid, actual, min, max, warnings]]
     */
    public static function checkKosiloFrequency(array $monthData, int $totalLunches): array {
        $results = [];

        // Get food groups with kosilo limits from database
        $foodGroups = GuidelinesDB::getFoodGroupsWithKosiloLimits();

        // Also check subgroups
        $foodSubgroups = GuidelinesDB::getFoodSubgroupsWithKosiloLimits();

        // Check food groups
        foreach ($foodGroups as $group) {
            $groupSlug = $group['slug'];
            $actualCount = self::countGroupOccurrences($monthData, $groupSlug);
            $isValid = true;
            $warnings = [];

            $minLimit = $group['min_kosilo'];
            $maxLimit = $group['max_kosilo'];

            // Check minimum
            if ($minLimit !== null && $actualCount < $minLimit) {
                $isValid = false;
                $warnings[] = [
                    'type' => 'frequency_min',
                    'message' => sprintf(
                        'Vsak mesec naj se vključi vsaj %d kosil, ki vsebujejo jedi iz skupine %s. (%d/%d)',
                        $minLimit,
                        $group['name'],
                        $actualCount,
                        $minLimit
                    ),
                    'actual' => $actualCount,
                    'limit' => $minLimit
                ];
            }

            // Check maximum
            if ($maxLimit !== null && $actualCount > $maxLimit) {
                $isValid = false;
                $warnings[] = [
                    'type' => 'frequency_max',
                    'message' => sprintf(
                        'Vsak mesec naj se vključi največ %d kosil, ki vsebujejo jedi iz skupine %s. (%d/%d)',
                        $maxLimit,
                        $group['name'],
                        $actualCount,
                        $maxLimit
                    ),
                    'actual' => $actualCount,
                    'limit' => $maxLimit
                ];
            }

            $results[$groupSlug] = [
                'is_valid' => $isValid,
                'actual' => $actualCount,
                'min' => $minLimit,
                'max' => $maxLimit,
                'type' => 'count',
                'name' => $group['name'],
                'warnings' => $warnings
            ];
        }

        // Check food subgroups
        foreach ($foodSubgroups as $subgroup) {
            $subgroupSlug = $subgroup['slug'];
            $actualCount = GuidelinesDB::countFoodSubgroupOccurrences($monthData, $subgroupSlug);
            $isValid = true;
            $warnings = [];

            $minLimit = $subgroup['min_kosilo'];
            $maxLimit = $subgroup['max_kosilo'];

            // Check minimum
            if ($minLimit !== null && $actualCount < $minLimit) {
                $isValid = false;
                $warnings[] = [
                    'type' => 'frequency_min',
                    'message' => sprintf(
                        'Vsak mesec naj se vključi vsaj %d kosil, ki vsebujejo jedi iz podskupine %s. (%d/%d)',
                        $minLimit,
                        $subgroup['name'],
                        $actualCount,
                        $minLimit
                    ),
                    'actual' => $actualCount,
                    'limit' => $minLimit
                ];
            }

            // Check maximum
            if ($maxLimit !== null && $actualCount > $maxLimit) {
                $isValid = false;
                $warnings[] = [
                    'type' => 'frequency_max',
                    'message' => sprintf(
                        'Vsak mesec naj se vključi največ %d kosil, ki vsebujejo jedi iz podskupine %s. (%d/%d)',
                        $maxLimit,
                        $subgroup['name'],
                        $actualCount,
                        $maxLimit
                    ),
                    'actual' => $actualCount,
                    'limit' => $maxLimit
                ];
            }

            $results[$subgroupSlug] = [
                'is_valid' => $isValid,
                'actual' => $actualCount,
                'min' => $minLimit,
                'max' => $maxLimit,
                'type' => 'count',
                'name' => $subgroup['name'],
                'is_subgroup' => true,
                'warnings' => $warnings
            ];
        }

        return $results;
    }

    /**
     * Check frequency limits for food groups in OTHER MEALS (not Kosilo)
     *
     * @param array $monthData Array of all other meals in the month with food group data from GuidelinesDB
     * @param int $totalOtherMeals Total number of other meals in the month
     * @return array [group => [is_valid, actual, min, max, warnings]]
     */
    public static function checkOstaloFrequency(array $monthData, int $totalOtherMeals): array {
        $results = [];

        // Get food groups with ostalo limits from database
        $foodGroups = GuidelinesDB::getFoodGroupsWithOstaloLimits();

        // Also check subgroups
        $foodSubgroups = GuidelinesDB::getFoodSubgroupsWithOstaloLimits();

        // Check food groups
        foreach ($foodGroups as $group) {
            $groupSlug = $group['slug'];
            $actualCount = self::countGroupOccurrences($monthData, $groupSlug);
            $isValid = true;
            $warnings = [];

            $minLimit = $group['min_ostalo'];
            $maxLimit = $group['max_ostalo'];
            $minPercent = $group['min_ostalo_percent'];

            // Determine if this is a count-based or percent-based limit
            $isPercentBased = ($minPercent !== null);

            if ($isPercentBased) {
                // Check percentage
                $actualPercent = $totalOtherMeals > 0 ? ($actualCount / $totalOtherMeals) * 100 : 0;
                $requiredCount = ceil($totalOtherMeals * $minPercent / 100);

                if ($actualPercent < $minPercent) {
                    $isValid = false;
                    $warnings[] = [
                        'type' => 'frequency_percent',
                        'message' => sprintf(
                            'Vsak mesec naj se vključi vsaj %.0f%% obrokov (%.0f od %d), ki vsebujejo jedi iz skupine %s. (%.0f/%.0f)',
                            $minPercent,
                            $requiredCount,
                            $totalOtherMeals,
                            $group['name'],
                            $actualCount,
                            $requiredCount
                        ),
                        'actual' => $actualCount,
                        'actual_percent' => round($actualPercent, 1),
                        'required_percent' => $minPercent,
                        'required_count' => $requiredCount
                    ];
                }

                $results[$groupSlug] = [
                    'is_valid' => $isValid,
                    'actual' => $actualCount,
                    'min' => null,
                    'max' => null,
                    'min_percent' => $minPercent,
                    'type' => 'percent',
                    'name' => $group['name'],
                    'warnings' => $warnings
                ];
            } else {
                // Count-based limits
                // Check minimum
                if ($minLimit !== null && $actualCount < $minLimit) {
                    $isValid = false;
                    $warnings[] = [
                        'type' => 'frequency_min',
                        'message' => sprintf(
                            'Vsak mesec naj se vključi vsaj %d obrokov, ki vsebujejo jedi iz skupine %s. (%d/%d)',
                            $minLimit,
                            $group['name'],
                            $actualCount,
                            $minLimit
                        ),
                        'actual' => $actualCount,
                        'limit' => $minLimit
                    ];
                }

                // Check maximum
                if ($maxLimit !== null && $actualCount > $maxLimit) {
                    $isValid = false;
                    $warnings[] = [
                        'type' => 'frequency_max',
                        'message' => sprintf(
                            'Vsak mesec naj se vključi največ %d obrokov, ki vsebujejo jedi iz skupine %s. (%d/%d)',
                            $maxLimit,
                            $group['name'],
                            $actualCount,
                            $maxLimit
                        ),
                        'actual' => $actualCount,
                        'limit' => $maxLimit
                    ];
                }

                $results[$groupSlug] = [
                    'is_valid' => $isValid,
                    'actual' => $actualCount,
                    'min' => $minLimit,
                    'max' => $maxLimit,
                    'min_percent' => null,
                    'type' => 'count',
                    'name' => $group['name'],
                    'warnings' => $warnings
                ];
            }
        }

        // Check food subgroups
        foreach ($foodSubgroups as $subgroup) {
            $subgroupSlug = $subgroup['slug'];
            $actualCount = GuidelinesDB::countFoodSubgroupOccurrences($monthData, $subgroupSlug);
            $isValid = true;
            $warnings = [];

            $minLimit = $subgroup['min_ostalo'];
            $maxLimit = $subgroup['max_ostalo'];

            // Check minimum
            if ($minLimit !== null && $actualCount < $minLimit) {
                $isValid = false;
                $warnings[] = [
                    'type' => 'frequency_min',
                    'message' => sprintf(
                        'Vsak mesec naj se vključi vsaj %d obrokov, ki vsebujejo jedi iz podskupine %s. (%d/%d)',
                        $minLimit,
                        $subgroup['name'],
                        $actualCount,
                        $minLimit
                    ),
                    'actual' => $actualCount,
                    'limit' => $minLimit
                ];
            }

            // Check maximum
            if ($maxLimit !== null && $actualCount > $maxLimit) {
                $isValid = false;
                $warnings[] = [
                    'type' => 'frequency_max',
                    'message' => sprintf(
                        'Vsak mesec naj se vključi največ %d obrokov, ki vsebujejo jedi iz podskupine %s. (%d/%d)',
                        $maxLimit,
                        $subgroup['name'],
                        $actualCount,
                        $maxLimit
                    ),
                    'actual' => $actualCount,
                    'limit' => $maxLimit
                ];
            }

            $results[$subgroupSlug] = [
                'is_valid' => $isValid,
                'actual' => $actualCount,
                'min' => $minLimit,
                'max' => $maxLimit,
                'min_percent' => null,
                'type' => 'count',
                'name' => $subgroup['name'],
                'is_subgroup' => true,
                'warnings' => $warnings
            ];
        }

        return $results;
    }

    /**
     * Count how many times a food group appears in meal data
     * Important: One meal can contain multiple ingredients from same group,
     * but it counts as only 1 occurrence
     *
     * @param array $monthData Array of meals with food group information from GuidelinesDB
     * @param string $groupKey Food group slug to count
     * @return int Number of occurrences
     */
    private static function countGroupOccurrences(array $monthData, string $groupKey): int {
        // Use GuidelinesDB's counting method which handles the meal-level counting
        return GuidelinesDB::countFoodGroupOccurrences($monthData, $groupKey);
    }

    /**
     * Get human-readable label for food group
     *
     * @param string $groupKey Food group key
     * @return string Label
     */
    private static function getGroupLabel(string $groupKey): string {
        // Check in food groups
        if (isset(self::FOOD_GROUPS[$groupKey])) {
            return self::FOOD_GROUPS[$groupKey];
        }

        // Check in subgroups
        if (isset(self::FOOD_SUBGROUPS[$groupKey])) {
            return self::FOOD_SUBGROUPS[$groupKey];
        }

        return ucfirst($groupKey);
    }

    /**
     * Check all guidelines for a full month
     * This is the main function to call for complete validation
     *
     * @param array $monthMenuData Array of all menus for the month
     * @return array Complete validation results with all warnings
     */
    public static function checkMonthGuidelines(array $monthMenuData): array {
        $warnings = [];
        $energyViolations = [];
        $allValid = true;

        // 1. Check daily energy limits for each day
        foreach ($monthMenuData as $date => $dayData) {
            if (!self::areAllMealsFilled($dayData['meals'])) {
                continue; // Skip days that don't have all meals filled
            }

            $energyCheck = self::checkDailyEnergyLimits(
                $dayData['total_energy_kcal'],
                $dayData['meals']
            );

            if (!$energyCheck['is_valid']) {
                $allValid = false;
                $energyViolations[$date] = $energyCheck;
                $warnings = array_merge($warnings, $energyCheck['warnings']);
            }
        }

        // Add summary warning for energy if there are violations
        if (!empty($energyViolations)) {
            array_unshift($warnings, [
                'type' => 'energy_summary',
                'message' => 'Mesec vsebuje prevelike ali premajhne energijske vrednosti',
                'violation_count' => count($energyViolations),
                'violations' => $energyViolations
            ]);
        }

        // 2. Separate lunches and other meals
        $lunches = [];
        $otherMeals = [];

        foreach ($monthMenuData as $date => $dayData) {
            foreach ($dayData['meals'] as $mealPeriod => $meals) {
                if ($mealPeriod === 'Kosilo') {
                    $lunches = array_merge($lunches, $meals);
                } else {
                    $otherMeals = array_merge($otherMeals, $meals);
                }
            }
        }

        // 3. Check frequency for lunches
        $kosiloFrequency = self::checkKosiloFrequency($lunches, count($lunches));
        foreach ($kosiloFrequency as $group => $result) {
            if (!$result['is_valid']) {
                $allValid = false;
                $warnings = array_merge($warnings, $result['warnings']);
            }
        }

        // 4. Check frequency for other meals
        $ostaloFrequency = self::checkOstaloFrequency($otherMeals, count($otherMeals));
        foreach ($ostaloFrequency as $group => $result) {
            if (!$result['is_valid']) {
                $allValid = false;
                $warnings = array_merge($warnings, $result['warnings']);
            }
        }

        return [
            'is_valid' => $allValid,
            'warnings' => $warnings,
            'energy_violations' => $energyViolations,
            'kosilo_frequency' => $kosiloFrequency,
            'ostalo_frequency' => $ostaloFrequency,
            'summary_message' => $allValid
                ? 'Jedilnik je skladen s vsemi smernicami'
                : 'Jedilnik ni v celoti skladen s smernicami'
        ];
    }

    /**
     * Get all energy limits as structured data (for UI display)
     *
     * @return array Energy limits per meal
     */
    public static function getEnergyLimits(): array {
        return self::ENERGY_LIMITS_PER_MEAL;
    }

    /**
     * Get all frequency limits for lunches (for UI display)
     *
     * @return array Frequency limits
     */
    public static function getKosiloFrequencyLimits(): array {
        return self::FREQUENCY_LIMITS_KOSILO;
    }

    /**
     * Get all frequency limits for other meals (for UI display)
     *
     * @return array Frequency limits
     */
    public static function getOstaloFrequencyLimits(): array {
        return self::FREQUENCY_LIMITS_OSTALO;
    }

    /**
     * Validate energy for a single day with multiple menus per meal type
     * Handles averaging when multiple menus exist for same meal type
     *
     * @param array $dayMenus All menus for this day with nutrition data
     *                        Structure: [
     *                          ['meal_period' => 'Kosilo', 'energy_kcal' => 600, ...],
     *                          ['meal_period' => 'Kosilo', 'energy_kcal' => 650, ...],
     *                          ['meal_period' => 'Malica', 'energy_kcal' => 350, ...],
     *                        ]
     * @return array Validation results with meal averages and daily total
     */
    public static function validateDailyEnergy(array $dayMenus): array {
        // Group menus by meal type
        $menusByType = [];
        foreach ($dayMenus as $menu) {
            $mealPeriod = $menu['meal_period'] ?? 'Unknown';
            if (!isset($menusByType[$mealPeriod])) {
                $menusByType[$mealPeriod] = [];
            }
            $menusByType[$mealPeriod][] = $menu;
        }

        $mealValidations = [];
        $totalDailyEnergy = 0;
        $expectedDailyMin = 0;
        $expectedDailyMax = 0;
        $hasMealWarnings = false;

        // Validate each meal type (calculate average if multiple menus)
        foreach ($menusByType as $mealType => $menus) {
            // Get limits for this meal type
            $limits = self::ENERGY_LIMITS_PER_MEAL[$mealType] ?? null;

            if (!$limits) {
                // No limits defined for this meal type (e.g., Zajtrk)
                continue;
            }

            // Calculate average energy for this meal type
            $totalEnergy = 0;
            $menuCount = 0;

            foreach ($menus as $menu) {
                $energy = floatval($menu['energy_kcal'] ?? 0);
                if ($energy > 0) {
                    $totalEnergy += $energy;
                    $menuCount++;
                }
            }

            // Validate average against limits
            $isValid = true;
            $warning = null;

            if ($totalEnergy > 0) {
                if ($totalEnergy < $limits['min']) {
                    $isValid = false;
                    $warning = 'below_minimum';
                    $hasMealWarnings = true;
                } elseif ($totalEnergy > $limits['max']) {
                    $isValid = false;
                    $warning = 'above_maximum';
                    $hasMealWarnings = true;
                }
            }

            $mealValidations[$mealType] = [
                'total_energy' => round($totalEnergy, 1),
                'menu_count' => $menuCount,
                'is_valid' => $isValid,
                'warning' => $warning,
                'min' => $limits['min'],
                'max' => $limits['max']
            ];

            // Add to daily totals
            $totalDailyEnergy += $totalEnergy;
            $expectedDailyMin += $limits['min'];
            $expectedDailyMax += $limits['max'];
        }

        // Validate daily total
        $dailyIsValid = true;
        $dailyWarning = null;

        if ($totalDailyEnergy > 0 && $expectedDailyMin > 0) {
            if ($totalDailyEnergy < $expectedDailyMin) {
                $dailyIsValid = false;
                $dailyWarning = 'below_minimum';
            } elseif ($totalDailyEnergy > $expectedDailyMax) {
                $dailyIsValid = false;
                $dailyWarning = 'above_maximum';
            }
        }

        // Determine overall warning state
        $warningState = 'none';
        $warningCount = 0;

        if (!$dailyIsValid && $dailyWarning) {
            $warningState = 'error'; // Red - daily total out of range
            $warningCount++;
        } elseif ($hasMealWarnings) {
            $warningState = 'warning'; // Amber - one or more meals out of range
            foreach ($mealValidations as $validation) {
                if (!$validation['is_valid']) {
                    $warningCount++;
                }
            }
        }

        // Check if day is complete (has all 3 main meal types)
        $expectedMealTypes = ['Malica', 'Kosilo', 'Popoldanska malica'];
        $presentMealTypes = array_keys($mealValidations);
        $missingMealTypes = array_diff($expectedMealTypes, $presentMealTypes);
        $isComplete = empty($missingMealTypes);

        return [
            'is_complete' => $isComplete,
            'missing_meal_types' => array_values($missingMealTypes),
            'meal_validations' => $mealValidations,
            'daily_total' => [
                'total_energy' => round($totalDailyEnergy, 1),
                'is_valid' => $dailyIsValid,
                'warning' => $dailyWarning,
                'expected_min' => $expectedDailyMin,
                'expected_max' => $expectedDailyMax
            ],
            'warning_state' => $warningState, // 'none', 'warning', 'error'
            'warning_count' => $warningCount
        ];
    }

    /**
     * Validate per-day energy for a date range (old method - kept for compatibility)
     *
     * This checks each day individually to see if energy is within limits.
     * Returns per-day violations so we can show which specific days have issues.
     *
     * @param array $dailyEnergyData Data from GuidelinesDB::getDailyEnergyTotals()
     * @return array Per-day validation results
     *
     * Returns structure:
     * [
     *   'has_violations' => bool,
     *   'days' => [
     *     '2026-01-08' => [
     *       'date' => '2026-01-08',
     *       'is_valid' => false,
     *       'total_energy' => 950.5,
     *       'violations' => [
     *         [
     *           'type' => 'energy_min',
     *           'meal_period' => 'Zajtrk',
     *           'message' => 'Zajtrk: Smernice svetujejo vsaj 295 kcal (trenutno: 250 kcal)',
     *           'actual' => 250,
     *           'limit_min' => 295,
     *           'limit_max' => 327
     *         ]
     *       ]
     *     ]
     *   ]
     * ]
     */
    public static function validateDailyEnergyOld(array $dailyEnergyData): array {
        $hasViolations = false;
        $daysData = [];

        foreach ($dailyEnergyData as $date => $dayData) {
            $dayViolations = [];
            $isValid = true;

            // Check each meal period in this day
            foreach ($dayData['meals'] as $mealPeriod => $mealData) {
                $energyKcal = $mealData['energy_kcal'];

                // Get limits for this meal period
                if (!isset(self::ENERGY_LIMITS_PER_MEAL[$mealPeriod])) {
                    continue; // Skip if no limits defined
                }

                $limits = self::ENERGY_LIMITS_PER_MEAL[$mealPeriod];
                $minLimit = $limits['min'];
                $maxLimit = $limits['max'];

                // Check if below minimum
                if ($energyKcal < $minLimit) {
                    $isValid = false;
                    $dayViolations[] = [
                        'type' => 'energy_min',
                        'meal_period' => $mealPeriod,
                        'message' => sprintf(
                            '%s: Smernice svetujejo vsaj %.0f kcal (trenutno: %.0f kcal)',
                            $mealPeriod,
                            $minLimit,
                            $energyKcal
                        ),
                        'actual' => round($energyKcal),
                        'limit_min' => $minLimit,
                        'limit_max' => $maxLimit
                    ];
                }

                // Check if above maximum
                if ($energyKcal > $maxLimit) {
                    $isValid = false;
                    $dayViolations[] = [
                        'type' => 'energy_max',
                        'meal_period' => $mealPeriod,
                        'message' => sprintf(
                            '%s: Smernice svetujejo največ %.0f kcal (trenutno: %.0f kcal)',
                            $mealPeriod,
                            $maxLimit,
                            $energyKcal
                        ),
                        'actual' => round($energyKcal),
                        'limit_min' => $minLimit,
                        'limit_max' => $maxLimit
                    ];
                }
            }

            if (!$isValid) {
                $hasViolations = true;
            }

            $daysData[$date] = [
                'date' => $date,
                'is_valid' => $isValid,
                'total_energy' => round($dayData['total_energy']),
                'meals' => $dayData['meals'],
                'violations' => $dayViolations
            ];
        }

        return [
            'has_violations' => $hasViolations,
            'days' => $daysData
        ];
    }

    /**
     * Validate per-day AND per-menu energy limits
     * Returns hierarchical structure: day > menus breakdown
     *
     * @param array $menusByDate Array grouped by date from getDailyMenusWithNutrition()
     * @return array Hierarchical validation results
     *
     * Returns structure:
     * [
     *   'has_violations' => bool,
     *   'days' => [
     *     '2026-01-05' => [
     *       'date' => '2026-01-05',
     *       'is_valid' => bool,
     *       'day_summary' => [
     *         'total_energy' => float,
     *         'average_energy' => float,
     *         'menu_count' => int,
     *         'within_limits' => bool,
     *         'min_limit' => float,
     *         'max_limit' => float
     *       ],
     *       'menus' => [
     *         [
     *           'menu_id' => int,
     *           'meal_period' => string,
     *           'menu_type' => string,
     *           'cantina_name' => string,
     *           'energy_kcal' => float,
     *           'is_valid' => bool,
     *           'warning' => string|null,
     *           'min_limit' => float,
     *           'max_limit' => float,
     *           'recipes' => string
     *         ]
     *       ],
     *       'violations' => array
     *     ]
     *   ]
     * ]
     */
    public static function validateDailyMenusHierarchical(array $menusByDate): array {
        $hasViolations = false;
        $daysData = [];

        foreach ($menusByDate as $date => $menus) {
            $dayViolations = [];
            $dayIsValid = true;
            $totalDayEnergy = 0;
            $menuCount = 0;
            $validatedMenus = [];

            // Validate each individual menu
            foreach ($menus as $menu) {
                $mealPeriod = $menu['meal_period'];
                $energyKcal = floatval($menu['energy_kcal'] ?? 0);
                $menuId = $menu['menu_id'];
                $menuType = $menu['menu_type'] ?? 'Standard';
                $cantinaName = $menu['cantina_name'] ?? 'Unknown';
                $recipes = $menu['recipe_names'] ?? 'Ni receptov';

                // Get limits for this meal period
                $limits = self::ENERGY_LIMITS_PER_MEAL[$mealPeriod] ?? null;

                $menuIsValid = true;
                $menuWarning = null;

                if ($limits && $energyKcal > 0) {
                    $minLimit = $limits['min'];
                    $maxLimit = $limits['max'];

                    // Check if below minimum
                    if ($energyKcal < $minLimit) {
                        $menuIsValid = false;
                        $menuWarning = 'below_minimum';
                        $dayIsValid = false;
                        $dayViolations[] = [
                            'type' => 'energy_min',
                            'menu_id' => $menuId,
                            'meal_period' => $mealPeriod,
                            'cantina' => $cantinaName,
                            'message' => sprintf(
                                '%s (%s): Smernice svetujejo vsaj %.0f kcal (trenutno: %.0f kcal)',
                                $mealPeriod,
                                $cantinaName,
                                $minLimit,
                                $energyKcal
                            ),
                            'actual' => round($energyKcal),
                            'limit_min' => $minLimit,
                            'limit_max' => $maxLimit
                        ];
                    }

                    // Check if above maximum
                    if ($energyKcal > $maxLimit) {
                        $menuIsValid = false;
                        $menuWarning = 'above_maximum';
                        $dayIsValid = false;
                        $dayViolations[] = [
                            'type' => 'energy_max',
                            'menu_id' => $menuId,
                            'meal_period' => $mealPeriod,
                            'cantina' => $cantinaName,
                            'message' => sprintf(
                                '%s (%s): Smernice svetujejo največ %.0f kcal (trenutno: %.0f kcal)',
                                $mealPeriod,
                                $cantinaName,
                                $maxLimit,
                                $energyKcal
                            ),
                            'actual' => round($energyKcal),
                            'limit_min' => $minLimit,
                            'limit_max' => $maxLimit
                        ];
                    }

                    $validatedMenus[] = [
                        'menu_id' => $menuId,
                        'meal_period' => $mealPeriod,
                        'menu_type' => $menuType,
                        'cantina_name' => $cantinaName,
                        'energy_kcal' => round($energyKcal),
                        'is_valid' => $menuIsValid,
                        'warning' => $menuWarning,
                        'min_limit' => $minLimit,
                        'max_limit' => $maxLimit,
                        'recipes' => $recipes
                    ];

                    $totalDayEnergy += $energyKcal;
                    $menuCount++;
                }
            }

            // For day summary, use the full day limits (all 3 meals combined)
            $dayMinLimit = self::ENERGY_LIMITS_DAILY['min'];
            $dayMaxLimit = self::ENERGY_LIMITS_DAILY['max'];
            $dayWithinLimits = true;

            if ($totalDayEnergy > 0) {
                if ($totalDayEnergy < $dayMinLimit) {
                    $dayWithinLimits = false;
                    $dayIsValid = false;
                } elseif ($totalDayEnergy > $dayMaxLimit) {
                    $dayWithinLimits = false;
                    $dayIsValid = false;
                }
            }

            // Check if day has all required meal types
            $expectedMealTypes = ['Malica', 'Kosilo', 'Popoldanska malica'];
            $presentMealTypes = array_unique(array_column($validatedMenus, 'meal_period'));
            $missingMealTypes = array_diff($expectedMealTypes, $presentMealTypes);
            $isComplete = empty($missingMealTypes);

            // If day has missing meal types, mark as invalid
            if (!$isComplete) {
                $dayIsValid = false;
                $hasViolations = true;

                // Add violation for each missing meal type
                foreach ($missingMealTypes as $missingMeal) {
                    $dayViolations[] = [
                        'type' => 'missing_meal_type',
                        'meal_period' => $missingMeal,
                        'message' => sprintf(
                            '%s manjka za ta dan',
                            $missingMeal
                        )
                    ];
                }
            }

            if (!$dayIsValid) {
                $hasViolations = true;
            }

            $daysData[$date] = [
                'date' => $date,
                'is_valid' => $dayIsValid,
                'is_complete' => $isComplete,
                'missing_meal_types' => array_values($missingMealTypes),
                'day_summary' => [
                    'total_energy' => round($totalDayEnergy, 1),
                    'menu_count' => $menuCount,
                    'within_limits' => $dayWithinLimits,
                    'min_limit' => $dayMinLimit,
                    'max_limit' => $dayMaxLimit
                ],
                'menus' => $validatedMenus,
                'violations' => $dayViolations
            ];
        }

        return [
            'has_violations' => $hasViolations,
            'days' => $daysData
        ];
    }
}
