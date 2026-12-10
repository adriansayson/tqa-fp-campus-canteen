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

/** Keep an edited order quantity inside the allowed range (0 removes the item, 20 is the cart maximum). */
function clampOrderQuantity(int $quantity): int
{
    return max(0, min(20, $quantity));
}

/**
 * Compute the new total of an edited order.
 *
 * @param array<int, array{unit_price: float|int|string, quantity: int}> $lines
 */
function calculateOrderTotal(array $lines): float
{
    $total = 0.0;

    foreach ($lines as $line) {
        $quantity = clampOrderQuantity((int) $line['quantity']);
        if ($quantity > 0) {
            $total += calculateLineTotal((float) $line['unit_price'], $quantity);
        }
    }

    return round($total, 2);
}

/** Validate an administrator edit of a customer account. */
function validateUserUpdate(string $fullName, string $username, string $role): bool
{
    $fullName = trim($fullName);
    $username = trim($username);

    return $fullName !== ''
        && strlen($fullName) <= 120
        && $username !== ''
        && strlen($username) <= 80
        && str_contains($username, '@')
        && in_array($role, ['student', 'employee', 'faculty'], true);
}
