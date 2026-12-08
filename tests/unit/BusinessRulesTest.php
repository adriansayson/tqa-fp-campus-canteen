<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/business_rules.php';

final class BusinessRulesTest extends TestCase
{
    public function testRegistrationAcceptsValidCustomerData(): void
    {
        self::assertTrue(validateRegistrationInput('Juan Dela Cruz', 'juan@example.com', 'secret1', 'student'));
    }

    public function testRegistrationRejectsShortPassword(): void
    {
        self::assertFalse(validateRegistrationInput('Juan Dela Cruz', 'juan@example.com', '12345', 'student'));
    }

    public function testRegistrationRejectsPrivilegedRole(): void
    {
        self::assertFalse(validateRegistrationInput('Juan Dela Cruz', 'juan@example.com', 'secret123', 'admin'));
    }

    public function testFoodValidationRejectsNonPositivePrice(): void
    {
        self::assertFalse(validateFoodItem('Test Meal', 'Description', 0.0, 'meal.jpg'));
    }

    public function testFoodValidationAcceptsValidFood(): void
    {
        self::assertTrue(validateFoodItem('Test Meal', 'Description', 50.0, 'meal.jpg'));
    }

    public function testLineTotalIsComputedToTwoDecimalPlaces(): void
    {
        self::assertSame(150.75, calculateLineTotal(50.25, 3));
    }

    public function testLineTotalRejectsZeroQuantity(): void
    {
        $this->expectException(InvalidArgumentException::class);
        calculateLineTotal(50.00, 0);
    }

    public function testOrderCannotCompleteBeforePaymentIsConfirmed(): void
    {
        self::assertFalse(canCompleteOrder('unpaid'));
        self::assertTrue(canCompleteOrder('paid'));
    }

    public function testMenuSearchMatchesFoodNameAndDescription(): void
    {
        self::assertTrue(foodMatchesSearch('Chicken Adobo', 'soy sauce and garlic', 'garlic'));
        self::assertFalse(foodMatchesSearch('Chicken Adobo', 'soy sauce and garlic', 'sinigang'));
    }
}
