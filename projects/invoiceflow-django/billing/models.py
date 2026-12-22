"""InvoiceFlow data model (sample): clients, invoices, payments, expenses."""
from decimal import Decimal

from django.conf import settings
from django.db import models
from django.db.models import Sum
from django.utils import timezone


class Client(models.Model):
    owner = models.ForeignKey(
        settings.AUTH_USER_MODEL, on_delete=models.CASCADE, related_name="clients")
    name = models.CharField(max_length=160)
    email = models.EmailField()
    company = models.CharField(max_length=160, blank=True)
    phone = models.CharField(max_length=40, blank=True)
    is_active = models.BooleanField(default=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["name"]
        unique_together = [("owner", "email")]

    def __str__(self):
        return self.company or self.name


class Invoice(models.Model):
    class Status(models.TextChoices):
        DRAFT = "draft", "Draft"
        SENT = "sent", "Sent"
        PAID = "paid", "Paid"
        OVERDUE = "overdue", "Overdue"

    client = models.ForeignKey(
        Client, on_delete=models.PROTECT, related_name="invoices")
    number = models.CharField(max_length=20, unique=True)  # e.g. INV-1001
    status = models.CharField(
        max_length=10, choices=Status.choices, default=Status.DRAFT)
    issue_date = models.DateField(default=timezone.localdate)
    due_date = models.DateField()
    tax_rate = models.DecimalField(
        max_digits=5, decimal_places=2, default=Decimal("0"),
        help_text="Tax percentage applied to the subtotal, e.g. 10 for 10%.")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-issue_date", "-id"]

    def __str__(self):
        return f"{self.number} · {self.client}"

    @property
    def subtotal(self):
        return sum((item.amount for item in self.line_items.all()), Decimal("0"))

    @property
    def tax_amount(self):
        return (self.subtotal * self.tax_rate / Decimal("100")).quantize(
            Decimal("0.01"))

    @property
    def total(self):
        return self.subtotal + self.tax_amount

    @property
    def amount_paid(self):
        return self.payments.aggregate(total=Sum("amount"))["total"] or Decimal("0")

    @property
    def balance_due(self):
        return max(Decimal("0"), self.total - self.amount_paid)

    @property
    def is_overdue(self):
        return (self.status == self.Status.SENT
                and self.due_date < timezone.localdate()
                and self.balance_due > 0)

    def refresh_status(self):
        """Derive paid/overdue from payments and the due date."""
        if self.status == self.Status.DRAFT:
            return
        if self.balance_due <= 0:
            self.status = self.Status.PAID
        elif self.is_overdue:
            self.status = self.Status.OVERDUE
        else:
            self.status = self.Status.SENT
        self.save(update_fields=["status", "updated_at"])


class LineItem(models.Model):
    invoice = models.ForeignKey(
        Invoice, on_delete=models.CASCADE, related_name="line_items")
    description = models.CharField(max_length=240)
    quantity = models.DecimalField(
        max_digits=10, decimal_places=2, default=Decimal("1"))
    rate = models.DecimalField(max_digits=12, decimal_places=2)
    position = models.PositiveIntegerField(default=0)

    class Meta:
        ordering = ["position", "id"]

    def __str__(self):
        return f"{self.description} × {self.quantity}"

    @property
    def amount(self):
        return (self.quantity * self.rate).quantize(Decimal("0.01"))


class Payment(models.Model):
    class Method(models.TextChoices):
        BANK = "bank", "Bank transfer"
        CARD = "card", "Card"
        CASH = "cash", "Cash"
        CHEQUE = "cheque", "Cheque"

    invoice = models.ForeignKey(
        Invoice, on_delete=models.CASCADE, related_name="payments")
    amount = models.DecimalField(max_digits=12, decimal_places=2)
    method = models.CharField(
        max_length=10, choices=Method.choices, default=Method.BANK)
    paid_on = models.DateField(default=timezone.localdate)
    note = models.CharField(max_length=240, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-paid_on", "-id"]

    def __str__(self):
        return f"{self.amount} on {self.invoice.number}"


class RecurringInvoice(models.Model):
    class Frequency(models.TextChoices):
        WEEKLY = "weekly", "Weekly"
        MONTHLY = "monthly", "Monthly"
        QUARTERLY = "quarterly", "Quarterly"

    client = models.ForeignKey(
        Client, on_delete=models.CASCADE, related_name="recurring_invoices")
    description = models.CharField(max_length=240)
    amount = models.DecimalField(max_digits=12, decimal_places=2)
    tax_rate = models.DecimalField(
        max_digits=5, decimal_places=2, default=Decimal("0"))
    frequency = models.CharField(
        max_length=10, choices=Frequency.choices, default=Frequency.MONTHLY)
    next_issue_date = models.DateField()
    is_active = models.BooleanField(default=True)

    def __str__(self):
        return f"{self.description} ({self.frequency}) for {self.client}"


class Expense(models.Model):
    class Category(models.TextChoices):
        SOFTWARE = "software", "Software"
        HOSTING = "hosting", "Hosting"
        MARKETING = "marketing", "Marketing"
        OFFICE = "office", "Office"
        TRAVEL = "travel", "Travel"
        OTHER = "other", "Other"

    owner = models.ForeignKey(
        settings.AUTH_USER_MODEL, on_delete=models.CASCADE, related_name="expenses")
    description = models.CharField(max_length=240)
    amount = models.DecimalField(max_digits=12, decimal_places=2)
    category = models.CharField(
        max_length=12, choices=Category.choices, default=Category.OTHER)
    spent_on = models.DateField(default=timezone.localdate)

    class Meta:
        ordering = ["-spent_on", "-id"]

    def __str__(self):
        return f"{self.description} · {self.amount}"


class ReminderLog(models.Model):
    """Audit trail of payment reminders sent for overdue invoices."""
    invoice = models.ForeignKey(
        Invoice, on_delete=models.CASCADE, related_name="reminders")
    sent_at = models.DateTimeField(auto_now_add=True)
    sent_by = models.ForeignKey(
        settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True)

    class Meta:
        ordering = ["-sent_at"]
