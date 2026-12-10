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

    /** @dataProvider quantityBoundaries */
    public function testEditedOrderQuantityIsClampedToAllowedRange(int $input, int $expected): void
    {
        self::assertSame($expected, clampOrderQuantity($input));
    }

    public static function quantityBoundaries(): array
    {
        return [
            'below minimum' => [-1, 0],
            'minimum (removes item)' => [0, 0],
            'just above minimum' => [1, 1],
            'just below maximum' => [19, 19],
            'maximum' => [20, 20],
            'just above maximum' => [21, 20],
        ];
    }

    public function testEditedOrderTotalIsRecomputedFromUnitPrices(): void
    {
        $lines = [
            ['unit_price' => '30.00', 'quantity' => 3],
            ['unit_price' => 50.0, 'quantity' => 1],
            ['unit_price' => 45.0, 'quantity' => 0],
        ];

        self::assertSame(140.0, calculateOrderTotal($lines));
    }

    public function testEditedOrderTotalIgnoresQuantityAboveMaximum(): void
    {
        self::assertSame(600.0, calculateOrderTotal([['unit_price' => 30.0, 'quantity' => 99]]));
    }

    public function testUserUpdateAcceptsValidCustomerData(): void
    {
        self::assertTrue(validateUserUpdate('Maria Santos', 'maria@example.com', 'faculty'));
    }

    public function testUserUpdateRejectsBlankNameBadUsernameAndPrivilegedRole(): void
    {
        self::assertFalse(validateUserUpdate('   ', 'maria@example.com', 'student'));
        self::assertFalse(validateUserUpdate('Maria Santos', 'maria', 'student'));
        self::assertFalse(validateUserUpdate('Maria Santos', 'maria@example.com', 'admin'));
    }
}
