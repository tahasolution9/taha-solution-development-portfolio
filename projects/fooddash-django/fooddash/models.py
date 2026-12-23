"""FoodDash sample models — fictional demo data only."""
from django.conf import settings
from django.db import models


class Restaurant(models.Model):
    name = models.CharField(max_length=120)
    cuisine = models.CharField(max_length=60, db_index=True)
    rating = models.DecimalField(max_digits=2, decimal_places=1, default=0)
    review_count = models.PositiveIntegerField(default=0)
    eta_minutes = models.PositiveIntegerField(default=30)
    delivery_fee = models.PositiveIntegerField(default=99)
    min_order = models.PositiveIntegerField(default=499)
    is_open = models.BooleanField(default=True)

    def __str__(self):
        return self.name


class MenuItem(models.Model):
    restaurant = models.ForeignKey(Restaurant, on_delete=models.CASCADE, related_name="menu_items")
    name = models.CharField(max_length=120)
    description = models.TextField(blank=True)
    price = models.PositiveIntegerField()  # PKR
    is_available = models.BooleanField(default=True)  # admin sold-out toggle

    def __str__(self):
        return f"{self.name} ({self.restaurant})"


class ItemVariant(models.Model):
    item = models.ForeignKey(MenuItem, on_delete=models.CASCADE, related_name="variants")
    name = models.CharField(max_length=40)  # Regular / Large / Family
    price_delta = models.IntegerField(default=0)


class AddOn(models.Model):
    name = models.CharField(max_length=80)
    price = models.PositiveIntegerField()


class Favourite(models.Model):
    user = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.CASCADE)
    restaurant = models.ForeignKey(Restaurant, on_delete=models.CASCADE)

    class Meta:
        unique_together = ("user", "restaurant")


class Address(models.Model):
    user = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.CASCADE, related_name="addresses")
    label = models.CharField(max_length=40)
    street = models.CharField(max_length=200)
    city = models.CharField(max_length=120)
    phone = models.CharField(max_length=20)
    is_default = models.BooleanField(default=False)


class PromoCode(models.Model):
    code = models.CharField(max_length=20, unique=True)  # FOOD20, FREEDEL
    percent_off = models.PositiveIntegerField(default=0)
    max_discount = models.PositiveIntegerField(null=True, blank=True)
    free_delivery = models.BooleanField(default=False)
    is_active = models.BooleanField(default=True)


class Wallet(models.Model):
    user = models.OneToOneField(settings.AUTH_USER_MODEL, on_delete=models.CASCADE)
    balance = models.PositiveIntegerField(default=0)


class WalletTransaction(models.Model):
    wallet = models.ForeignKey(Wallet, on_delete=models.CASCADE, related_name="transactions")
    label = models.CharField(max_length=120)
    amount = models.IntegerField()  # + top-up, - order payment
    created_at = models.DateTimeField(auto_now_add=True)


class Order(models.Model):
    class Status(models.TextChoices):
        PLACED = "placed", "Placed"
        CONFIRMED = "confirmed", "Confirmed"
        PREPARING = "preparing", "Preparing"
        ON_THE_WAY = "on_the_way", "On the way"
        DELIVERED = "delivered", "Delivered"

    class Payment(models.TextChoices):
        COD = "cod", "Cash on delivery"
        CARD = "card", "Card"
        WALLET = "wallet", "FoodDash Wallet"

    customer = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.CASCADE, related_name="orders")
    restaurant = models.ForeignKey(Restaurant, on_delete=models.PROTECT, related_name="orders")
    rider = models.ForeignKey(settings.AUTH_USER_MODEL, null=True, blank=True,
                              on_delete=models.SET_NULL, related_name="deliveries")
    address = models.ForeignKey(Address, on_delete=models.PROTECT)
    promo = models.ForeignKey(PromoCode, null=True, blank=True, on_delete=models.SET_NULL)
    status = models.CharField(max_length=12, choices=Status.choices, default=Status.PLACED)
    payment_method = models.CharField(max_length=10, choices=Payment.choices, default=Payment.COD)
    subtotal = models.PositiveIntegerField()
    discount = models.PositiveIntegerField(default=0)
    delivery_fee = models.PositiveIntegerField(default=0)
    total = models.PositiveIntegerField()
    note = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    def advance(self):
        order = list(self.Status.values)
        i = order.index(self.status)
        if i < len(order) - 1:
            self.status = order[i + 1]
            self.save(update_fields=["status"])
        return self.status


class OrderItem(models.Model):
    order = models.ForeignKey(Order, on_delete=models.CASCADE, related_name="items")
    item = models.ForeignKey(MenuItem, on_delete=models.PROTECT)
    variant = models.ForeignKey(ItemVariant, null=True, blank=True, on_delete=models.SET_NULL)
    addons = models.ManyToManyField(AddOn, blank=True)
    quantity = models.PositiveIntegerField(default=1)
    unit_price = models.PositiveIntegerField()  # snapshot at order time


class Review(models.Model):
    order = models.OneToOneField(Order, on_delete=models.CASCADE, related_name="review")
    rating = models.PositiveSmallIntegerField()  # 1-5
    text = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
