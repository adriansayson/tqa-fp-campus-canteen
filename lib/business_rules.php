<?php

declare(strict_types=1);

/** Validate public customer registration input. */
function validateRegistrationInput(string $fullName, string $username, string $password, string $role): bool
{
    return trim($fullName) !== ''
        && trim($username) !== ''
        && str_contains($username, '@')
        && strlen($password) >= 6
        && in_array($role, ['student', 'employee', 'faculty'], true);
}

/** Validate food item data before saving it. */
function validateFoodItem(string $name, string $description, float $price, string $image): bool
{
    return trim($name) !== ''
        && trim($description) !== ''
        && $price > 0
        && is_finite($price)
        && trim($image) !== '';
}

/** Calculate an order line total. */
function calculateLineTotal(float $unitPrice, int $quantity): float
{
    if ($unitPrice < 0 || $quantity < 1 || !is_finite($unitPrice)) {
        throw new InvalidArgumentException('Invalid price or quantity.');
    }

    return round($unitPrice * $quantity, 2);
}

/** An order may be completed only after staff has confirmed its payment. */
function canCompleteOrder(string $paymentStatus): bool
{
    return $paymentStatus === 'paid';
}

/** Check whether a food item matches a menu search query. */
function foodMatchesSearch(string $name, string $description, string $query): bool
{
    $needle = function_exists('mb_strtolower') ? mb_strtolower(trim($query)) : strtolower(trim($query));
    if ($needle === '') {
        return true;
    }

    $haystack = function_exists('mb_strtolower') ? mb_strtolower($name . ' ' . $description) : strtolower($name . ' ' . $description);
    return (function_exists('mb_strpos') ? mb_strpos($haystack, $needle) : strpos($haystack, $needle)) !== false;
}
