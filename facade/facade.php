<?php

// ==========================================
// 1. THE COMPLEX SUBSYSTEMS
// ==========================================

/**
 * Subsystem 1: Inventory Management
 * Handles stock checking and reservation.
 */
class InventoryService {
    public function checkStock(string $productId): bool {
        echo "Checking stock for Product ID: $productId...\n";
        // Simulate a database check
        return true; 
    }

    public function decrementStock(string $productId, int $quantity): void {
        echo "Decreasing stock for Product ID: $productId by $quantity units.\n";
    }
}

/**
 * Subsystem 2: Payment Gateway
 * Handles credit card validation and charging.
 */
class PaymentGateway {
    public function validateCard(string $cardNumber): bool {
        echo "Validating credit card number ending in " . substr($cardNumber, -4) . "...\n";
        // Simulate validation logic
        return true; 
    }

    public function charge(string $cardNumber, float $amount): bool {
        echo "Charging $$amount to card.\n";
        // Simulate API call to Stripe/PayPal
        return true;
    }
}

/**
 * Subsystem 3: Logistics / Shipping
 * Handles weight calculation and label generation.
 */
class LogisticsService {
    public function calculateShippingCost(float $weight, string $zipCode): float {
        echo "Calculating shipping for weight {$weight}kg to ZIP $zipCode...\n";
        return 15.50; // Flat rate for example
    }

    public function generateShippingLabel(string $orderId, string $address): string {
        echo "Generating shipping label for Order #$orderId to $address.\n";
        return "LABEL-8842-XJ";
    }
}

/**
 * Subsystem 4: Notification System
 * Handles emails and SMS.
 */
class NotificationService {
    public function sendOrderConfirmation(string $email, string $orderId): void {
        echo "Sending email confirmation to $email for Order #$orderId.\n";
    }

    public function alertWarehouse(string $orderId): void {
        echo "Alerting warehouse to pack Order #$orderId.\n";
    }
}

// ==========================================
// 2. THE FACADE
// ==========================================

/**
 * The Facade provides a simple interface to the complex logic of subsystems.
 * Ideally, the client only interacts with this class.
 */
class OrderFacade {
    protected InventoryService $inventory;
    protected PaymentGateway $payment;
    protected LogisticsService $logistics;
    protected NotificationService $notifications;

    public function __construct(
        InventoryService $inventory,
        PaymentGateway $payment,
        LogisticsService $logistics,
        NotificationService $notifications
    ) {
        $this->inventory = $inventory;
        $this->payment = $payment;
        $this->logistics = $logistics;
        $this->notifications = $notifications;
    }

    /**
     * The "Magic Button". The client calls this one simple method,
     * and the Facade coordinates the complexity internally.
     */
    public function placeOrder(string $productId, int $qty, string $userEmail, string $creditCard, string $address): void {
        echo "--- STARTING ORDER PROCESS ---\n";

        // Step 1: Check Inventory
        if (!$this->inventory->checkStock($productId)) {
            throw new Exception("Product is out of stock.");
        }

        // Step 2: Process Payment
        if (!$this->payment->validateCard($creditCard)) {
            throw new Exception("Invalid credit card.");
        }
        
        $shippingCost = $this->logistics->calculateShippingCost(2.5, "10001"); // Fake weight/zip
        $totalAmount = (100 * $qty) + $shippingCost; // Fake product price of $100

        if (!$this->payment->charge($creditCard, $totalAmount)) {
            throw new Exception("Payment failed.");
        }

        // Step 3: Fulfill Order
        $this->inventory->decrementStock($productId, $qty);
        $orderId = "ORD-" . uniqid();
        $trackingNum = $this->logistics->generateShippingLabel($orderId, $address);

        // Step 4: Notify
        $this->notifications->sendOrderConfirmation($userEmail, $orderId);
        $this->notifications->alertWarehouse($orderId);

        echo "--- ORDER COMPLETED SUCCESSFULLY! (Tracking: $trackingNum) ---\n";
    }
}

// ==========================================
// 3. THE CLIENT CODE
// ==========================================

// Setup dependencies (In a real app, a Dependency Injection Container would do this)
$inventory = new InventoryService();
$payment = new PaymentGateway();
$logistics = new LogisticsService();
$notification = new NotificationService();

// Initialize the Facade
$orderFacade = new OrderFacade($inventory, $payment, $logistics, $notification);

// The Client logic is now incredibly clean and simple:
try {
    $orderFacade->placeOrder(
        productId: "PROD-552", 
        qty: 1, 
        userEmail: "customer@example.com", 
        creditCard: "1234-5678-9012-3456", 
        address: "123 PHP Lane, Code City"
    );
} catch (Exception $e) {
    echo "Order failed: " . $e->getMessage();
}